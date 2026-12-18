<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('import:cleanup {--hours=1 : Hours after which temp import files are considered expired}', function () {
    $hours = (int) $this->option('hours');
    $directory = storage_path('app/temp/imports');

    if (! is_dir($directory)) {
        $this->info('Import temp directory does not exist. Nothing to clean.');

        return 0;
    }

    $cutoff = now()->subHours($hours);
    $deleted = 0;
    $errors = 0;

    foreach (scandir($directory) as $filename) {
        if (in_array($filename, ['.', '..'], true)) {
            continue;
        }

        $filePath = $directory.'/'.$filename;

        if (! is_file($filePath)) {
            continue;
        }

        try {
            if (filemtime($filePath) < $cutoff->timestamp) {
                unlink($filePath);
                $deleted++;
                $this->info('Deleted: '.$filename);
            }
        } catch (Exception $e) {
            $errors++;
            $this->error('Failed: '.$filename.': '.$e->getMessage());
        }
    }

    $this->info('Cleanup complete: '.$deleted.' deleted, '.$errors.' errors.');

    return 0;
})->purpose('Clean up expired temporary CSV import files');
