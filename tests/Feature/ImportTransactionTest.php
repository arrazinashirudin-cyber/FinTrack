<?php

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

function makeCsv(array $rows, string $delimiter = ','): string
{
    $lines = [];
    foreach ($rows as $row) {
        $lines[] = implode($delimiter, array_map(fn ($v) => str_replace($delimiter, '\\'.$delimiter, (string) $v), $row));
    }

    return implode("\n", $lines);
}

function uploadCsv(string $content, string $filename = 'test.csv', string $mime = 'text/csv'): Symfony\Component\HttpFoundation\File\UploadedFile
{
    $file = UploadedFile::fake()->create($filename, strlen($content), $mime);
    file_put_contents($file->getRealPath(), $content);

    return $file;
}

function getBatchToken(): ?string
{
    $data = session('fintrack_import_data');

    return $data['batch_token'] ?? null;
}

function confirmCsvImport(LaravelTestCase $test, array $payload): TestResponse
{
    $response = $test->post(route('transactions.import.confirm'), $payload);

    if ($response->headers->get('Location') === route('transactions.import.result')) {
        return $test->get(route('transactions.import.result'));
    }

    return $response;
}

test('guests cannot access CSV import upload', function () {
    $response = $this->post(route('transactions.import'), [
        'csv_file' => uploadCsv('date,amount,type,title,account,category'),
    ]);

    $response->assertRedirect(route('login'));
});

test('guests cannot access the CSV import page', function () {
    $this->get(route('transactions.import.form'))
        ->assertRedirect(route('login'));
});

test('authenticated users can open CSV import and return to the owned preview', function () {
    $user = User::factory()->create();
    $csv = makeCsv([
        ['date', 'amount', 'type', 'title', 'account', 'category'],
        ['2026-12-01', '100000', 'expense', 'Makan Siang', $user->accounts()->first()->name, $user->categories()->where('type', 'expense')->where('is_active', true)->first()->name],
    ]);

    $this->actingAs($user)->get(route('transactions.import.form'))
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee(route('transactions.import'), false);

    $this->post(route('transactions.import'), ['csv_file' => uploadCsv($csv)])
        ->assertOk()
        ->assertSee('Makan Siang');

    $this->get(route('transactions.import.form'))
        ->assertOk()
        ->assertSee('Makan Siang')
        ->assertSee(route('transactions.import.confirm'));
});

test('guests cannot access CSV import confirm', function () {
    $response = confirmCsvImport($this, [
        'confirm' => '1',
        'mapping' => [],
        'import_batch_token' => 'fake-token',
    ]);

    $response->assertRedirect(route('login'));
});

test('import session cannot be confirmed by another user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $account = $owner->accounts()->first();
    $category = $owner->categories()->where('type', 'expense')->where('is_active', true)->first();
    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Private import,".$account->name.','.$category->name."\n";

    $this->actingAs($owner)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ])->assertOk();

    $token = getBatchToken();

    $this->actingAs($otherUser)->post(route('transactions.import.confirm'), [
        'confirm' => '0',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ])->assertRedirect(route('transactions.index'))
        ->assertSessionHas('error', __('transactions.import_unauthorized'));

    $this->assertDatabaseCount('transactions', 0);
});

test('can upload a valid CSV file and see preview', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = makeCsv([
        ['date', 'amount', 'type', 'title', 'account', 'category'],
        ['2026-12-01', '100000', 'expense', 'Makan Siang', $account->name, $category->name],
        ['2026-12-02', '50000', 'expense', 'Transportasi', $account->name, $category->name],
    ]);

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('test.csv');
    $response->assertSee('Makan Siang');
    $response->assertSee('Transportasi');
    $response->assertSee('2 baris');
});

test('mapping and confirmation persist selected transactions into the database', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    $csv = "date,amount,type,title,account,category\n2026-12-01,123456,expense,Impor tersimpan,Account CSV,Category CSV\n";

    $preview = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);
    $preview->assertOk();
    $preview->assertSee('name="confirm" value="0"', false)
        ->assertSee('name="import_batch_token"', false);

    $batchToken = session('fintrack_import_data.batch_token');
    expect($batchToken)->not->toBeNull();

    $mapping = [
        'transaction_date' => '0',
        'amount' => '1',
        'type' => '2',
        'title' => '3',
        'description' => '',
        'account' => '4',
        'category' => '5',
    ];

    $review = confirmCsvImport($this, [
        'confirm' => '0',
        'import_batch_token' => $batchToken,
        'mapping' => $mapping,
        'target_account_id' => $account->id,
        'target_category_id' => $category->id,
    ]);

    $review->assertOk()
        ->assertSee('id="csv-import-confirm"', false)
        ->assertSee('x-bind:disabled="submitting"', false)
        ->assertSee(__('transactions.import_processing'))
        ->assertSee('name="mapping[transaction_date]" value="0"', false)
        ->assertSee('name="mapping[account]" value="4"', false)
        ->assertSee('name="target_account_id" value="'.$account->id.'"', false)
        ->assertSee('name="target_category_id" value="'.$category->id.'"', false);

    $this->assertDatabaseCount('transactions', 0);

    $result = $this->post(route('transactions.import.confirm'), [
        'confirm' => '1',
        'import_batch_token' => $batchToken,
        'mapping' => $mapping,
        'target_account_id' => $account->id,
        'target_category_id' => $category->id,
    ]);

    $result->assertRedirect(route('transactions.import.result'));
    $result = $this->get(route('transactions.import.result'));

    $result->assertOk()
        ->assertSee('Impor CSV Berhasil!')
        ->assertSee('1 berhasil, 0 gagal, dan 0 duplikat dilewati.');

    $this->assertDatabaseCount('transactions', 1);
    $this->assertDatabaseHas('transactions', [
        'user_id' => $user->id,
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '123456.00',
        'title' => 'Impor tersimpan',
    ]);
});

test('empty CSV file is rejected', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv(''),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors();
});

test('CSV with only header row is rejected', function () {
    $user = User::factory()->create();

    $csv = makeCsv([['date', 'amount', 'type', 'title', 'account', 'category']]);

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors();
});

test('CSV with comma delimiter is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,income,Gaji,".$account->name.','.$category->name."\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Gaji');
});

test('CSV with semicolon delimiter is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date;amount;type;title;account;category\n2026-12-01;100000;expense;Makan;".$account->name.';'.$category->name."\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Makan');
});

test('CSV with tab delimiter is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date\tamount\ttype\ttitle\taccount\tcategory\n2026-12-01\t100000\texpense\tMakan\t".$account->name."\t".$category->name."\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv, 'test.csv', 'text/csv'),
    ]);

    $response->assertOk();
    $response->assertSee('Makan');
});

test('CSV with UTF-8 BOM is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "\xEF\xBB\xBFdate,amount,type,title,account,category\n2026-12-01,100000,income,Gaji,".$account->name.','.$category->name."\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Gaji');
});

test('empty rows in CSV are skipped', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = makeCsv([
        ['date', 'amount', 'type', 'title', 'account', 'category'],
        ['', '', '', '', '', ''],
        ['2026-12-01', '100000', 'expense', 'Makan', $account->name, $category->name],
        ['', '', '', '', '', ''],
    ]);

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Makan');
    $response->assertSee('1 baris');
});

test('CSV with inconsistent column count is handled', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$category->name.",extra_column\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Makan');
});

test('non-CSV file is rejected', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => UploadedFile::fake()->image('photo.jpg'),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors();
});

test('file larger than 2MB is rejected', function () {
    $user = User::factory()->create();

    $content = str_repeat('a', 2 * 1024 * 1024 + 1);
    $file = UploadedFile::fake()->create('large.csv', strlen($content), 'text/csv');
    file_put_contents($file->getRealPath(), $content);

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => $file,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors();
});

test('CSV with more than 5000 rows is rejected', function () {
    $user = User::factory()->create();

    $rows = [['date', 'amount', 'type', 'title', 'account', 'category']];
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    for ($i = 0; $i < 5001; $i++) {
        $rows[] = ['2026-12-01', '10000', 'expense', 'Item '.$i, $account->name, $category->name];
    }

    $csv = makeCsv($rows);

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors();
});

test('column mapping is applied correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "tanggal,nominal,jenis,judul,akun,kategori\n2026-12-01,100000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $response = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $response->assertOk();
    $response->assertSee('Makan Siang');
});

test('missing required mapping shows error', function () {
    $user = User::factory()->create();
    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,CSV Account,CSV Category\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '0',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '',
            'category' => '',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertRedirect();
    $this->get(route('transactions.import.form'))
        ->assertOk()
        ->assertSee('Pemetaan berikut wajib diisi: Akun, Kategori.');
    $this->assertDatabaseCount('transactions', 0);
});

test('valid date formats are accepted', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$category->name."\n";

    $uploadResponse = $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $uploadResponse->assertOk();

    $token = session('fintrack_import_data.batch_token');
    expect($token)->not->toBeNull();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('transactions', [
        'title' => 'Makan',
        'amount' => '100000.00',
        'transaction_date' => '2026-12-01',
    ]);
});

test('invalid date is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\ninvalid-date,100000,expense,Makan,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
    $response->assertSee(__('transactions.import_all_failed', ['count' => 1]));
    $this->assertDatabaseCount('transactions', 0);
});

test('Indonesian amount format is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,1.000.000,expense,Makan Mahal,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('transactions', [
        'title' => 'Makan Mahal',
        'amount' => '1000000.00',
    ]);
});

test('international amount format is parsed correctly', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,1500.00,income,Bonus,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('transactions', [
        'title' => 'Bonus',
        'amount' => '1500.00',
    ]);
});

test('zero amount is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,0,expense,Gratis,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('negative amount is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,-100,expense,Refund,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('amount with more than 2 decimals is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100.999,expense,Precision,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('invalid transaction type is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,transfer,Induk,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('title longer than 120 characters is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $longTitle = str_repeat('A', 121);
    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,".$longTitle.','.$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('account not owned by user is rejected', function () {
    $user = User::factory()->create();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,NonExistentAccount,".$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = session('fintrack_import_data.batch_token');

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('archived account is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $account->update(['archived_at' => now()]);
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('category not owned by user is rejected', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $otherCategory = $other->categories()->where('type', 'expense')->where('is_active', true)->first();
    $account = $user->accounts()->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.",NonExistentCategory\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('inactive category is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    $category->update(['is_active' => false]);

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('category type mismatch is rejected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $incomeCategory = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$incomeCategory->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Tidak Valid');
});

test('duplicate transaction is detected', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '100000.00',
        'title' => 'Makan Siang',
        'transaction_date' => '2026-12-01',
    ]);

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertOk();
    $response->assertSee('Duplikat');
});

test('duplicate transaction can be skipped', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '100000.00',
        'title' => 'Makan Siang',
        'transaction_date' => '2026-12-01',
    ]);

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('transactions', 1);
});

test('duplicate transaction can be imported when user chooses', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    Transaction::factory()->for($user)->create([
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '100000.00',
        'title' => 'Makan Siang',
        'transaction_date' => '2026-12-01',
    ]);

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $mapping = [
        'transaction_date' => '0',
        'amount' => '1',
        'type' => '2',
        'title' => '3',
        'account' => '4',
        'category' => '5',
    ];

    $review = confirmCsvImport($this->actingAs($user), [
        'confirm' => '0',
        'mapping' => $mapping,
        'import_batch_token' => $token,
    ]);
    $review->assertOk()
        ->assertSee('name="duplicate_choices[dup_2]"', false)
        ->assertSee('form="csv-import-confirm"', false);

    $response = confirmCsvImport($this, [
        'confirm' => '1',
        'mapping' => $mapping,
        'import_batch_token' => $token,
        'duplicate_choices' => ['dup_2' => 'import'],
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('transactions', 2);
});

test('two valid transactions with same amount and date but different titles can both be imported', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan Siang,".$account->name.','.$category->name."\n2026-12-01,100000,expense,Makan Malam,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('transactions', 2);
});

test('double submission does not create duplicate transactions', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-01,100000,expense,Makan,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $this->assertDatabaseCount('transactions', 1);

    $response = confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => 'old-token',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseCount('transactions', 1);
});

test('imported transactions appear in dashboard', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $account->update(['opening_balance_date' => '2026-01-01']);
    $category = $user->categories()->where('type', 'income')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-15,150000,income,Gaji,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('150.000');
    $response->assertSee('Gaji');
});

test('imported expense transaction appears in dashboard', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $account->update(['opening_balance_date' => '2026-01-01']);
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-15,75000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('75.000');
    $response->assertSee('Makan Siang');
});

test('CSV imported expense updates its matching budget', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $account->update(['opening_balance_date' => '2026-12-10']);
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();
    $budget = Budget::factory()->for($user)->create([
        'category_id' => $category->id,
        'year' => 2026,
        'month' => 12,
        'amount' => '50000.00',
    ]);

    $csv = "date,amount,type,title,account,category\n2026-12-10,12345.67,expense,Impor anggaran,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ])->assertOk();

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ])->assertOk();

    $response = $this->actingAs($user)->get(route('budgets.show', $budget));

    $response->assertOk();
    $response->assertViewHas('usage', fn (array $usage): bool => $usage['spent'] === '12345.67');
    $response->assertSee('Impor anggaran', false);
    $this->assertDatabaseHas('transactions', [
        'user_id' => $user->id,
        'account_id' => $account->id,
        'category_id' => $category->id,
        'amount' => '12345.67',
        'transaction_date' => '2026-12-10',
    ]);
});

test('imported transactions appear in analytics', function () {
    $user = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-15,50000,expense,Makan,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $response = $this->actingAs($user)->get(route('analytics.index'));

    $response->assertOk();
    $response->assertSee('Makan');
});

test('imported transactions belong to correct user and account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category\n2026-12-15,100000,expense,Makan Siang,".$account->name.','.$category->name."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $transaction = Transaction::where('user_id', $user->id)->first();
    expect($transaction)->not->toBeNull();
    expect($transaction->account_id)->toBe($account->id);
    expect($transaction->user_id)->toBe($user->id);

    $this->actingAs($other)->get(route('transactions.index'))
        ->assertDontSee('Makan Siang');
});

test('transaction cannot manipulate user_id through import', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $account = $user->accounts()->first();
    $category = $user->categories()->where('type', 'expense')->where('is_active', true)->first();

    $csv = "date,amount,type,title,account,category,user_id\n2026-12-15,100000,expense,Makan,".$account->name.','.$category->name.','.$other->id."\n";

    $this->actingAs($user)->post(route('transactions.import'), [
        'csv_file' => uploadCsv($csv),
    ]);

    $token = getBatchToken();

    confirmCsvImport($this->actingAs($user), [
        'confirm' => '1',
        'mapping' => [
            'transaction_date' => '0',
            'amount' => '1',
            'type' => '2',
            'title' => '3',
            'account' => '4',
            'category' => '5',
        ],
        'import_batch_token' => $token,
    ]);

    $transaction = Transaction::where('title', 'Makan')->first();
    expect($transaction->user_id)->toBe($user->id);
    expect($transaction->user_id)->not->toBe($other->id);
});
