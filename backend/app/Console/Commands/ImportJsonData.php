<?php

namespace App\Console\Commands;

use App\Services\JsonStorageService;
use Illuminate\Console\Command;
use Throwable;

class ImportJsonData extends Command
{
    protected $signature = 'piketyuk:import-json {--source= : Direktori empat file JSON aktif} {--photo-root= : Direktori private yang berisi bukti-piket}';

    protected $description = 'Impor data JSON aktif ke PostgreSQL yang masih kosong';

    public function handle(JsonStorageService $storage): int
    {
        $source = $this->option('source');
        if (! is_string($source) || ! is_dir($source)) {
            $this->error('Berikan --source yang mengarah ke direktori JSON aktif.');

            return self::FAILURE;
        }

        try {
            $storage->importFromDirectory($source, $this->option('photo-root'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Empat dokumen JSON dan foto yang dirujuk berhasil diimpor.');

        return self::SUCCESS;
    }
}
