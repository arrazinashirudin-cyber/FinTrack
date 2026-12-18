<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class CsvImportService
{
    private const MAX_ROWS = 5000;

    private const PREVIEW_ROWS = 10;

    private array $headers = [];

    private array $rows = [];

    private int $totalRows = 0;

    private array $errors = [];

    private string $delimiter = ',';

    /**
     * Parse the uploaded CSV file and return structured data.
     *
     * @return array{
     *     headers: list<string>,
     *     rows: list<array<int, string>>,
     *     total_rows: int,
     *     delimiter: string,
     *     errors: list<string>,
     *     preview_rows: list<array<int, string>>
     * }
     */
    public function parse(UploadedFile $file): array
    {
        $this->reset();

        $path = $file->getRealPath();
        $handle = fopen($path, 'r');

        if (! $handle) {
            return [
                'headers' => [],
                'rows' => [],
                'total_rows' => 0,
                'delimiter' => ',',
                'errors' => [__('transactions.import_cannot_read')],
                'preview_rows' => [],
            ];
        }

        // Read first chunk to detect delimiter and BOM
        $firstBytes = fread($handle, 8192);
        rewind($handle);

        // Strip UTF-8 BOM if present
        if (str_starts_with($firstBytes, "\xEF\xBB\xBF")) {
            $firstBytes = substr($firstBytes, 3);
            fseek($handle, 3);
        }

        $this->detectDelimiter($firstBytes);

        // Read header row
        $header = fgetcsv($handle, 0, $this->delimiter);
        if (! is_array($header)) {
            fclose($handle);

            return [
                'headers' => [],
                'rows' => [],
                'total_rows' => 0,
                'delimiter' => $this->delimiter,
                'errors' => [__('transactions.import_empty_file')],
                'preview_rows' => [],
            ];
        }

        $this->headers = array_map(fn ($h) => trim((string) $h), $header);

        // Read data rows
        $rowNumber = 1;
        while (($row = fgetcsv($handle, 0, $this->delimiter)) !== false) {
            $rowNumber++;

            if ($this->totalRows >= self::MAX_ROWS) {
                $this->errors[] = __(
                    'transactions.import_max_rows_exceeded',
                    ['count' => self::MAX_ROWS]
                );
                break;
            }

            // Skip completely empty rows (all cells empty or whitespace)
            $hasContent = false;
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasContent = true;
                    break;
                }
            }
            if (! $hasContent) {
                continue;
            }

            // Pad row to match header count
            $row = array_pad($row, count($this->headers), '');
            $this->rows[] = array_values($row);
            $this->totalRows++;
        }

        fclose($handle);

        $previewRows = array_slice($this->rows, 0, self::PREVIEW_ROWS);

        return [
            'headers' => $this->headers,
            'rows' => $this->rows,
            'total_rows' => $this->totalRows,
            'delimiter' => $this->delimiter,
            'errors' => $this->errors,
            'preview_rows' => $previewRows,
        ];
    }

    /**
     * Detect the most likely delimiter from the first bytes of the file.
     */
    private function detectDelimiter(string $content): void
    {
        $delimiters = [',', ';', "\t", '|'];
        $counts = [];

        foreach ($delimiters as $d) {
            $counts[$d] = substr_count($content, $d);
        }

        arsort($counts);

        $topDelimiter = key($counts);
        $topCount = $counts[$topDelimiter];

        // Only use detected delimiter if it appears at least once
        // Default to comma if no delimiter found
        $this->delimiter = $topCount > 0 ? $topDelimiter : ',';
    }

    private function reset(): void
    {
        $this->headers = [];
        $this->rows = [];
        $this->totalRows = 0;
        $this->errors = [];
        $this->delimiter = ',';
    }
}
