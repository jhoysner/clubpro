<?php

namespace App\Console\Commands;

use App\Services\BcvRateService;
use Illuminate\Console\Command;

class SyncBcvRateCommand extends Command
{
    protected $signature = 'clubpro:sync-bcv';

    protected $description = 'Sincroniza la tasa oficial BCV para todos los clubes activos.';

    public function handle(BcvRateService $bcv): int
    {
        try {
            $result = $bcv->syncAllActiveTenants();
            $this->info("Tasa BCV actualizada a Bs. {$result['exchange_rate']} ({$result['source']}) en {$result['tenants_updated']} club(es).");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
