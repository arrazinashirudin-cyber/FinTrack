<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportTransactionRequest;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\CsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class TransactionImportController extends Controller
{
    private const SESSION_KEY = 'fintrack_import_data';

    private const TEMP_TTL = 3600; // 1 hour

    private const MAX_ROWS = 5000;

    private array $mappingFields = [
        'transaction_date' => 'Tanggal Transaksi',
        'amount' => 'Nominal',
        'type' => 'Jenis Transaksi',
        'title' => 'Judul',
        'description' => 'Deskripsi',
        'account' => 'Akun',
        'category' => 'Kategori',
    ];

    private array $mappingDefaults = [
        'transaction_date' => null,
        'amount' => null,
        'type' => null,
        'title' => null,
        'description' => null,
        'account' => null,
        'category' => null,
    ];

    public function __construct(private CsvImportService $csvService) {}

    public function showImportForm(Request $request): View
    {
        Gate::authorize('create', Transaction::class);

        $importData = session(self::SESSION_KEY);

        if (
            ! $importData
            || ($importData['user_id'] ?? null) !== $request->user()->id
            || ! isset($importData['temp_path'], $importData['created_at'])
            || now()->timestamp - $importData['created_at'] > self::TEMP_TTL
            || ! Storage::disk('local')->exists($importData['temp_path'])
        ) {
            return view('transactions.import');
        }

        $accounts = $request->user()->accounts()
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);
        $categories = $request->user()->categories()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('transactions.import-preview', [
            'filename' => $importData['filename'],
            'headers' => $importData['headers'],
            'rows' => array_slice($importData['rows'], 0, 10),
            'total_rows' => $importData['total_rows'],
            'delimiter' => $importData['delimiter'],
            'mappingFields' => $this->mappingFields,
            'mapping' => $importData['mapping'],
            'targetAccountId' => $importData['target_account_id'] ?? null,
            'targetCategoryId' => $importData['target_category_id'] ?? null,
            'accounts' => $accounts,
            'categories' => $categories,
            'categoryByType' => $categories->groupBy('type'),
            'batchToken' => $importData['batch_token'],
        ]);
    }

    public function importResult(Request $request): View|RedirectResponse
    {
        $result = session('fintrack_import_result');

        if (! $result || ($result['user_id'] ?? null) !== $request->user()->id) {
            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_result_expired'));
        }

        unset($result['user_id']);

        return view('transactions.import-result', [
            ...$result,
            'preOpeningCount' => $result['pre_opening_count'] ?? 0,
            'preOpeningAccounts' => $result['pre_opening_accounts'] ?? '',
        ]);
    }

    /**
     * Step 1: Upload CSV file, parse, show preview and mapping.
     */
    public function importUpload(ImportTransactionRequest $request): View|RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $user = $request->user();
        $file = $request->file('csv_file');

        // Store temp file securely
        $tempName = Str::uuid().'_'.basename($file->getClientOriginalName());
        $tempPath = 'temp/imports/'.$tempName;
        Storage::disk('local')->put($tempPath, file_get_contents($file->getRealPath()));
        $fullPath = Storage::disk('local')->path($tempPath);

        // Parse CSV
        $parsed = $this->csvService->parse(new UploadedFile(
            $fullPath,
            $file->getClientOriginalName(),
            $file->getMimeType(),
            $file->getError(),
            true
        ));

        if (! empty($parsed['errors'])) {
            @unlink($fullPath);

            return back()->withErrors($parsed['errors'])->withInput();
        }

        if ($parsed['total_rows'] === 0) {
            @unlink($fullPath);

            return back()->withErrors([__('transactions.import_empty_file')])->withInput();
        }

        // Get user's accounts and categories for mapping
        $accounts = $user->accounts()
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $categories = $user->categories()
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        // Auto-suggest mapping based on header names
        $suggestedMapping = $this->suggestMapping($parsed['headers']);

        // Generate import batch token for double-submission protection
        $batchToken = Str::random(32);

        // Store import data in session with explicit user ownership
        session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'batch_token' => $batchToken,
            'temp_path' => $tempPath,
            'filename' => $file->getClientOriginalName(),
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
            'total_rows' => $parsed['total_rows'],
            'delimiter' => $parsed['delimiter'],
            'mapping' => $suggestedMapping,
            'target_account_id' => null,
            'target_category_id' => null,
            'created_at' => now()->timestamp,
        ]);

        return view('transactions.import-preview', [
            'filename' => $file->getClientOriginalName(),
            'headers' => $parsed['headers'],
            'rows' => array_slice($parsed['rows'], 0, 10),
            'total_rows' => $parsed['total_rows'],
            'mappingFields' => $this->mappingFields,
            'mapping' => $suggestedMapping,
            'targetAccountId' => null,
            'targetCategoryId' => null,
            'accounts' => $accounts,
            'categories' => $categories,
            'categoryByType' => $categories->groupBy('type'),
            'batchToken' => $batchToken,
        ]);
    }

    /**
     * Step 2: Confirm mapping, validate rows, check duplicates, save.
     */
    public function importConfirm(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Transaction::class);

        $user = $request->user();

        // Validate request
        $request->validate([
            'mapping' => 'required|array',
            'mapping.*' => 'nullable|string',
            'target_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->whereNull('archived_at')),
            ],
            'target_category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->where('is_active', true)),
            ],
            'confirm' => 'required|boolean',
            'import_batch_token' => 'required|string',
        ]);

        $importData = session(self::SESSION_KEY);

        // Verify session data exists and belongs to this user
        if (! $importData || ! isset($importData['temp_path'])) {
            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_session_expired'));
        }

        // Verify user ownership of import session
        if ($importData['user_id'] !== $user->id) {
            session()->forget(self::SESSION_KEY);

            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_unauthorized'));
        }

        // Verify batch token matches (double-submission protection)
        if ($importData['batch_token'] !== $request->input('import_batch_token')) {
            session()->forget(self::SESSION_KEY);

            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_invalid_token'));
        }

        $tempPath = Storage::disk('local')->path($importData['temp_path']);

        // Check TTL
        if (now()->timestamp - $importData['created_at'] > self::TEMP_TTL) {
            @unlink($tempPath);
            session()->forget(self::SESSION_KEY);

            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_session_expired'));
        }

        // Verify temp file exists
        if (! file_exists($tempPath)) {
            session()->forget(self::SESSION_KEY);

            return redirect()->route('transactions.index')
                ->with('error', __('transactions.import_file_missing'));
        }

        // Re-parse CSV to get all rows
        $file = new UploadedFile(
            $tempPath,
            $importData['filename'],
            'text/csv',
            0,
            true
        );
        $parsed = $this->csvService->parse($file);

        $mapping = $request->input('mapping', []);
        $mapping = array_merge($this->mappingDefaults, $mapping);
        $targetAccountId = $request->input('target_account_id', $importData['target_account_id'] ?? null);
        $targetCategoryId = $request->input('target_category_id', $importData['target_category_id'] ?? null);
        $importData['mapping'] = $mapping;
        $importData['target_account_id'] = $targetAccountId;
        $importData['target_category_id'] = $targetCategoryId;
        session()->put(self::SESSION_KEY, $importData);

        // Validate required mappings
        $requiredFields = ['transaction_date', 'amount', 'type'];

        if (! $targetAccountId && ($mapping['account'] === null || $mapping['account'] === '')) {
            $requiredFields[] = 'account';
        }

        if (! $targetCategoryId && ($mapping['category'] === null || $mapping['category'] === '')) {
            $requiredFields[] = 'category';
        }
        $missingFields = [];
        foreach ($requiredFields as $field) {
            if ($mapping[$field] === null || $mapping[$field] === '') {
                $missingFields[] = $this->mappingFields[$field] ?? $field;
            }
        }

        if (! empty($missingFields)) {
            return redirect()->back()
                ->withErrors([__('transactions.import_mapping_required', ['fields' => implode(', ', $missingFields)])])
                ->withInput();
        }

        // Validate and process rows
        $validRows = [];
        $invalidRows = [];
        $duplicateRows = [];
        $duplicateChoices = []; // Rows where user must choose skip or import

        // Get user's accounts and categories for validation
        $accounts = $user->accounts()
            ->whereNull('archived_at')
            ->get()
            ->keyBy('name');
        $targetAccount = $targetAccountId ? $accounts->firstWhere('id', (int) $targetAccountId) : null;
        $categories = $user->categories()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn ($c) => $c->name.'|'.$c->type);
        $targetCategory = $targetCategoryId
            ? $categories->first(fn ($category) => (int) $category->id === (int) $targetCategoryId)
            : null;

        // Build duplicate fingerprint from existing transactions
        $allUserTransactions = Transaction::where('user_id', $user->id)->get();
        $existingFingerprints = $allUserTransactions->map(fn ($t) => $this->fingerprint($t))->toArray();

        $importBatchToken = $importData['batch_token'];

        foreach ($parsed['rows'] as $index => $row) {
            $rowNumber = $index + 2; // +1 for header, +1 for 0-index
            $errors = [];

            // Get mapped values
            $getValue = fn (string $field) => isset($mapping[$field])
                ? trim((string) ($row[$mapping[$field]] ?? ''))
                : '';
            $dateStr = $getValue('transaction_date');
            $amountStr = $getValue('amount');
            $typeStr = strtolower(trim((string) ($row[$mapping['type']] ?? '')));
            $title = $getValue('title');
            $description = $getValue('description');
            $accountName = $targetAccount?->name ?? $getValue('account');
            $categoryName = $targetCategory?->name ?? $getValue('category');

            // Validate date
            $date = null;
            try {
                $date = Carbon::createFromFormat('Y-m-d', $dateStr, 'Asia/Jakarta');
            } catch (\Exception $e) {
                try {
                    $date = Carbon::createFromFormat('d/m/Y', $dateStr, 'Asia/Jakarta');
                } catch (\Exception $e2) {
                    $date = null;
                }
            }
            if (! $date || $date->lt(Carbon::parse('2000-01-01'))) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'transaction_date', 'message' => __('transactions.import_invalid_date')]
                );
            }

            // Validate amount
            $amount = $this->parseAmount($amountStr);
            if ($amount === null || $amount <= 0) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'amount', 'message' => __('transactions.import_invalid_amount')]
                );
            }

            // Validate type
            if (! in_array($typeStr, ['income', 'expense'], true)) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'type', 'message' => __('transactions.import_invalid_type')]
                );
            }

            // Validate title length
            if (strlen($title) > 120) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'title', 'message' => __('transactions.import_title_too_long')]
                );
            }

            // Validate description length
            if (strlen($description) > 1000) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'description', 'message' => __('transactions.import_description_too_long')]
                );
            }

            // Validate account
            $account = $targetAccount ?? $accounts->get($accountName);
            if (! $account) {
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'account', 'message' => __('transactions.import_account_not_found')]
                );
            }

            // Validate category
            if ($targetCategory && $targetCategory->type !== $typeStr) {
                $category = null;
                $errors[] = __(
                    'transactions.import_row_error',
                    ['row' => $rowNumber, 'field' => 'category', 'message' => __('transactions.import_category_not_found')]
                );
            } elseif ($targetCategory) {
                $category = $targetCategory;
            } elseif ($account && $typeStr) {
                $categoryKey = $categoryName.'|'.$typeStr;
                $category = $categories->get($categoryKey);
                if (! $category) {
                    $errors[] = __(
                        'transactions.import_row_error',
                        ['row' => $rowNumber, 'field' => 'category', 'message' => __('transactions.import_category_not_found')]
                    );
                }
            } else {
                $category = null;
            }

            // Check duplicate
            if (empty($errors) && $account && $category) {
                $fingerprint = $this->fingerprintArray(
                    $user->id,
                    $account->id,
                    $category->id,
                    $amount,
                    $date ? $date->toDateString() : '',
                    $title
                );
                if (in_array($fingerprint, $existingFingerprints, true)) {
                    $duplicateRows[] = [
                        'row' => $rowNumber,
                        'data' => [
                            'date' => $date->toDateString(),
                            'amount' => $amount,
                            'type' => $typeStr,
                            'title' => $title,
                            'account' => $accountName,
                            'category' => $categoryName,
                        ],
                        'fingerprint' => $fingerprint,
                    ];
                    $duplicateChoices[$rowNumber] = 'skip'; // Default: skip duplicates

                    continue;
                }

                $existingFingerprints[] = $fingerprint;
            }

            if (! empty($errors)) {
                $invalidRows[] = [
                    'row' => $rowNumber,
                    'errors' => $errors,
                    'data' => [
                        'date' => $dateStr,
                        'amount' => $amountStr,
                        'type' => $typeStr,
                        'title' => $title,
                        'description' => $description,
                        'account' => $accountName,
                        'category' => $categoryName,
                    ],
                ];

                continue;
            }

            $validRows[] = [
                'user_id' => $user->id,
                'account_id' => $account->id,
                'category_id' => $category->id,
                'amount' => $amount,
                'title' => $title ?: null,
                'description' => $description ?: null,
                'transaction_date' => $date->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($request->boolean('confirm')) {
            // Read duplicate choices from request (user decided skip or import)
            $userDuplicateChoices = $request->input('duplicate_choices', []);

            // Re-process duplicates based on user choices
            foreach ($duplicateRows as $dupIndex => $dup) {
                $rowNumber = $dup['row'];
                $choiceKey = 'dup_'.$rowNumber;
                $userChoice = $userDuplicateChoices[$choiceKey] ?? 'skip';

                if ($userChoice === 'import') {
                    // Move duplicate to valid rows
                    $account = $accounts->get($dup['data']['account']);
                    $categoryKey = $dup['data']['category'].'|'.$dup['data']['type'];
                    $category = $categories->get($categoryKey);

                    if ($account && $category) {
                        $validRows[] = [
                            'user_id' => $user->id,
                            'account_id' => $account->id,
                            'category_id' => $category->id,
                            'amount' => $dup['data']['amount'],
                            'title' => $dup['data']['title'],
                            'description' => null,
                            'transaction_date' => $dup['data']['date'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        unset($duplicateRows[$dupIndex]);
                    }
                }
            }

            // Save to database
            try {
                DB::transaction(function () use ($validRows) {
                    if (! empty($validRows)) {
                        foreach (array_chunk($validRows, 500) as $chunk) {
                            Transaction::insert($chunk);
                        }
                    }
                });

                // Cleanup temp file and session
                @unlink($tempPath);
                session()->forget(self::SESSION_KEY);

                // Calculate totals using category type lookup
                $categoryTypes = $categories->mapWithKeys(fn ($c) => [$c->id => $c->type])->toArray();
                $incomeRows = array_filter($validRows, fn ($r) => ($categoryTypes[$r['category_id']] ?? '') === 'income'
                );
                $expenseRows = array_filter($validRows, fn ($r) => ($categoryTypes[$r['category_id']] ?? '') === 'expense'
                );
                $incomeTotal = array_sum(array_column($incomeRows, 'amount'));
                $expenseTotal = array_sum(array_column($expenseRows, 'amount'));
                $preOpening = $this->preOpeningSummary($validRows, $accounts);

                session()->flash('fintrack_import_result', [
                    'user_id' => $user->id,
                    'filename' => $importData['filename'],
                    'total_rows' => $parsed['total_rows'],
                    'imported_count' => count($validRows),
                    'duplicate_count' => count($duplicateRows),
                    'invalid_count' => count($invalidRows),
                    'invalid_rows' => array_slice($invalidRows, 0, 10),
                    'duplicate_rows' => array_values(array_slice($duplicateRows, 0, 10)),
                    'income_total' => $incomeTotal,
                    'expense_total' => $expenseTotal,
                    'pre_opening_count' => $preOpening['count'],
                    'pre_opening_accounts' => $preOpening['accounts'],
                ]);

                return redirect()->route('transactions.import.result');
            } catch (\Exception $e) {
                Log::error('Import save error: '.$e->getMessage().' at '.$e->getFile().':'.$e->getLine());

                return redirect()->route('transactions.import.form')
                    ->with('error', __('transactions.import_save_failed'));
            }
        }

        // Show confirmation page
        $categoryTypes = $categories->mapWithKeys(fn ($c) => [$c->id => $c->type])->toArray();
        $incomeRows = array_filter($validRows, fn ($r) => ($categoryTypes[$r['category_id']] ?? '') === 'income'
        );
        $expenseRows = array_filter($validRows, fn ($r) => ($categoryTypes[$r['category_id']] ?? '') === 'expense'
        );
        $incomeTotal = array_sum(array_column($incomeRows, 'amount'));
        $expenseTotal = array_sum(array_column($expenseRows, 'amount'));
        $preOpening = $this->preOpeningSummary($validRows, $accounts);

        return view('transactions.import-confirm', [
            'filename' => $importData['filename'],
            'total_rows' => $parsed['total_rows'],
            'valid_count' => count($validRows),
            'duplicate_count' => count($duplicateRows),
            'invalid_count' => count($invalidRows),
            'invalid_rows' => array_slice($invalidRows, 0, 10),
            'duplicate_rows' => array_slice($duplicateRows, 0, 10),
            'income_total' => $incomeTotal,
            'expense_total' => $expenseTotal,
            'preOpeningCount' => $preOpening['count'],
            'preOpeningAccounts' => $preOpening['accounts'],
            'mapping' => $mapping,
            'targetAccountId' => $targetAccountId,
            'targetCategoryId' => $targetCategoryId,
            'targetAccountName' => $targetAccount?->name,
            'targetCategoryName' => $targetCategory?->name,
            'importBatchToken' => $importBatchToken,
            'duplicate_choices' => $duplicateChoices,
        ]);
    }

    /**
     * Count imported rows dated before their account opening balance date.
     * Those rows are stored but excluded from balances and summaries by rule.
     *
     * @param  list<array{account_id: int, transaction_date: string}>  $validRows
     * @param  Collection<string, Account>  $accounts
     * @return array{count: int, accounts: string}
     */
    private function preOpeningSummary(array $validRows, Collection $accounts): array
    {
        $count = 0;
        $affected = [];

        foreach ($validRows as $row) {
            $account = $accounts->first(fn (Account $account) => $account->id === (int) $row['account_id']);

            if (! $account instanceof Account) {
                continue;
            }

            if ($row['transaction_date'] < $account->opening_balance_date->toDateString()) {
                $count++;
                $affected[$account->name] = $account->name.' ('.__('accounts.opening_balance_date_short', [
                    'date' => $account->opening_balance_date->isoFormat('D MMM Y'),
                ]).')';
            }
        }

        return [
            'count' => $count,
            'accounts' => implode(', ', array_values($affected)),
        ];
    }

    /**
     * Auto-suggest column mapping based on header names.
     */
    private function suggestMapping(array $headers): array
    {
        $mapping = $this->mappingDefaults;

        $headerLower = array_map('strtolower', array_map('trim', $headers));

        foreach ($headerLower as $index => $header) {
            $header = str_replace(['_', '-', ' '], '', $header);

            if (Str::contains($header, ['tanggal', 'date', 'waktu'])) {
                $mapping['transaction_date'] = (string) $index;
            } elseif (Str::contains($header, ['jumlah', 'amount', 'nominal', 'nilai', 'total'])) {
                $mapping['amount'] = (string) $index;
            } elseif (Str::contains($header, ['jenis', 'type', 'tipe', 'kategori_transaksi'])) {
                $mapping['type'] = (string) $index;
            } elseif (Str::contains($header, ['judul', 'title', 'keterangan', 'uraian', 'deskripsi_singkat'])) {
                if (empty($mapping['title'])) {
                    $mapping['title'] = (string) $index;
                }
            } elseif (Str::contains($header, ['deskripsi', 'description', 'keterangan', 'note', 'memo'])) {
                if (empty($mapping['description'])) {
                    $mapping['description'] = (string) $index;
                }
            } elseif (Str::contains($header, ['akun', 'account', 'rekening', 'bank', 'dompet'])) {
                $mapping['account'] = (string) $index;
            } elseif (Str::contains($header, ['kategori', 'category', 'kategori_transaksi'])) {
                $mapping['category'] = (string) $index;
            }
        }

        return $mapping;
    }

    /**
     * Parse amount string handling Indonesian and international formats.
     */
    private function parseAmount(string $amount): ?float
    {
        $cleaned = trim($amount);
        if ($cleaned === '') {
            return null;
        }

        // Remove currency symbols and spaces
        $cleaned = preg_replace('/[Rp\s]/', '', $cleaned);

        // Reject amounts with more than 2 decimal places (e.g. 100.999)
        // unless it's an Indonesian format with multiple thousand separators (e.g. 1.000.000)
        if (preg_match('/^\d+\.\d{3,}$/', $cleaned)) {
            return null;
        }

        // Detect Indonesian format with decimals: 1.000.000,00
        if (preg_match('/^\d{1,3}(\.\d{3})*,\d{2}$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);

            return (float) $cleaned;
        }

        // Detect Indonesian format without decimals: 1.000.000
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);

            return (float) $cleaned;
        }

        // Detect international format with decimals: 1,000,000.00
        if (preg_match('/^\d{1,3}(,\d{3})*\.\d{2}$/', $cleaned)) {
            $cleaned = str_replace(',', '', $cleaned);

            return (float) $cleaned;
        }

        // Detect international format without decimals: 1,000,000
        if (preg_match('/^\d{1,3}(,\d{3})+$/', $cleaned)) {
            $cleaned = str_replace(',', '', $cleaned);

            return (float) $cleaned;
        }

        // Simple number with optional decimal (1-2 digits)
        if (preg_match('/^\d+(\.\d{1,2})?$/', $cleaned)) {
            return (float) $cleaned;
        }

        // Simple number with comma decimal (1-2 digits)
        if (preg_match('/^\d+,\d{1,2}$/', $cleaned)) {
            return (float) str_replace(',', '.', $cleaned);
        }

        return null;
    }

    /**
     * Get unique dates from rows for efficient duplicate checking.
     */
    private function getUniqueDates(array $rows, array $mapping): array
    {
        $dates = [];
        $dateIndex = $mapping['transaction_date'] ?? null;

        if ($dateIndex === null) {
            return [];
        }

        foreach ($rows as $row) {
            $dateStr = trim((string) ($row[$dateIndex] ?? ''));
            if ($dateStr !== '') {
                $dates[] = $dateStr;
            }
        }

        return array_unique($dates);
    }

    /**
     * Generate fingerprint for duplicate detection.
     */
    private function fingerprint(Transaction $transaction): string
    {
        return md5(implode('|', [
            $transaction->user_id,
            $transaction->account_id,
            $transaction->category_id,
            number_format($transaction->amount, 2, '.', ''),
            $transaction->transaction_date->toDateString(),
            $transaction->title ?? '',
        ]));
    }

    private function fingerprintArray(
        int $userId,
        int $accountId,
        int $categoryId,
        float $amount,
        string $date,
        string $title
    ): string {
        return md5(implode('|', [
            $userId,
            $accountId,
            $categoryId,
            number_format($amount, 2, '.', ''),
            $date,
            $title,
        ]));
    }
}
