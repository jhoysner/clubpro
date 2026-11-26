<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'clubpro:backup
        {--disk= : Disco de destino (por defecto r2 si está configurado, o local)}
        {--keep-days=30 : Días de retención antes de purgar respaldos antiguos}';

    protected $description = 'Genera respaldo comprimido (.sql.gz) de la base de datos PostgreSQL de ClubPro hacia R2 o disco local';

    public function handle(): int
    {
        $r2Configured = filled(config('filesystems.disks.r2.bucket')) && filled(config('filesystems.disks.r2.key'));
        $diskName = (string) ($this->option('disk') ?: env('CLUBPRO_BACKUP_DISK', $r2Configured ? 'r2' : 'local'));
        $keepDays = max(1, (int) $this->option('keep-days'));

        $connection = (string) config('database.default', 'pgsql');
        $cfg = config("database.connections.{$connection}", []);
        $dbName = (string) ($cfg['database'] ?? 'clubpro');
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (string) ($cfg['port'] ?? '5432');
        $user = (string) ($cfg['username'] ?? 'postgres');
        $pass = (string) ($cfg['password'] ?? '');

        $pgDump = $this->resolvePgDumpBinary();
        $timestamp = now('America/Caracas')->format('Y-m-d_His');
        $disk = Storage::disk($diskName);

        $this->info("Iniciando respaldo de '{$dbName}' en disco '{$diskName}' ({$timestamp})...");

        $process = new Process([
            $pgDump,
            '--no-owner',
            '--no-acl',
            '--clean',
            '--if-exists',
            '-h', $host,
            '-p', $port,
            '-U', $user,
            $dbName,
        ]);
        $process->setTimeout(300);
        $process->setEnv(array_merge($_ENV, ['PGPASSWORD' => $pass]));
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error("  [ERROR] pg_dump falló para '{$dbName}': " . trim($process->getErrorOutput()));

            return self::FAILURE;
        }

        $gzipped = gzencode($process->getOutput(), 6);
        if ($gzipped === false) {
            $this->error('  [ERROR] No se pudo comprimir el volcado SQL.');

            return self::FAILURE;
        }

        $remotePath = "backups/clubpro/{$dbName}_{$timestamp}.sql.gz";
        $disk->put($remotePath, $gzipped);

        $sizeKb = number_format(strlen($gzipped) / 1024, 1);
        $this->line("  [OK] {$remotePath} ({$sizeKb} KB)");

        $purged = $this->pruneOldBackups($disk, $keepDays);
        $this->info("Respaldo finalizado. {$purged} archivos antiguos eliminados (>{$keepDays} días).");

        return self::SUCCESS;
    }

    private function resolvePgDumpBinary(): string
    {
        $configured = env('PG_DUMP_BINARY');
        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $patterns = [
                'C:\\laragon\\bin\\postgresql\\*\\bin\\pg_dump.exe',
                'C:\\Program Files\\PostgreSQL\\*\\bin\\pg_dump.exe',
            ];
            foreach ($patterns as $pattern) {
                $candidates = glob($pattern) ?: [];
                if ($candidates !== []) {
                    rsort($candidates);

                    return $candidates[0];
                }
            }
        }

        return 'pg_dump';
    }

    private function pruneOldBackups($disk, int $keepDays): int
    {
        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $deleted = 0;

        try {
            foreach ($disk->allFiles('backups/clubpro') as $file) {
                if (! str_ends_with($file, '.sql.gz')) {
                    continue;
                }
                if ($disk->lastModified($file) < $cutoff) {
                    $disk->delete($file);
                    $deleted++;
                }
            }
        } catch (\Throwable) {
            // Si el disco no soporta listado recursivo, no aborta el respaldo
        }

        return $deleted;
    }
}
