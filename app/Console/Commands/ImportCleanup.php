<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportCleanup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:cleanup {--hours=1 : Hours after which temp import files are considered expired}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired temporary CSV import files';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $directory = storage_path('app/temp/imports');

        if (! File::isDirectory($directory)) {
            $this->info('Import temp directory does not exist. Nothing to clean.');

            return 0;
        }

        $cutoff = now()->subHours($hours);
        $deleted = 0;
        $errors = 0;

        foreach (File::files($directory) as $file) {
            try {
                $fileTime = File::lastModified($file->getRealPath());

                if ($fileTime < $cutoff) {
                    File::delete($file->getRealPath());
                    $deleted++;
                    $this->info("Deleted expired file: {$file->getFilename()}");
                }
            } catch (\Exception $e) {
                $errors++;
                $this->error("Failed to delete {$file->getFilename()}: {$e->getMessage()}");
            }
        }

        $this->info("Cleanup complete: {$deleted} file(s) deleted, {$errors} error(s).");

        return 0;
    }
}
