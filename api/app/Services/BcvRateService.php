<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BcvRateService
{
    /**
     * Consulta la tasa oficial BCV (DolarApi como primario y bcv.org.ve como respaldo).
     *
     * @return array{rate: string, source: string}
     */
    public function fetchOfficialRate(): array
    {
        // 1. Primario: DolarApi Venezuela
        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get('https://ve.dolarapi.com/v1/dolares/oficial');

            if ($response->successful()) {
                $promedio = $response->json('promedio');
                if (is_numeric($promedio) && (float) $promedio > 0) {
                    return [
                        'rate' => number_format((float) $promedio, 4, '.', ''),
                        'source' => 'dolarapi',
                    ];
                }
            }
        } catch (\Throwable) {
            // Fallback to bcv.org.ve
        }

        // 2. Respaldo: bcv.org.ve
        try {
            $response = Http::timeout(10)
                ->withoutVerifying()
                ->get('https://www.bcv.org.ve/');

            if ($response->successful()) {
                $html = $response->body();
                if (preg_match('/id=["\']dolar["\'].*?<strong>\s*([0-9.,]+)\s*<\/strong>/s', $html, $matches)) {
                    $normalized = str_replace(',', '.', str_replace('.', '', trim($matches[1])));
                    if (is_numeric($normalized) && (float) $normalized > 0) {
                        return [
                            'rate' => number_format((float) $normalized, 4, '.', ''),
                            'source' => 'bcv.org.ve',
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        throw new RuntimeException('No se pudo obtener la tasa oficial BCV en este momento.');
    }

    public function syncTenant(Tenant $tenant): array
    {
        $fetched = $this->fetchOfficialRate();

        $tenant->update([
            'exchange_rate' => $fetched['rate'],
            'exchange_rate_updated_at' => now(),
        ]);

        return [
            'exchange_rate' => $fetched['rate'],
            'source' => $fetched['source'],
            'updated_at' => $tenant->fresh()->exchange_rate_updated_at?->toIso8601String(),
        ];
    }

    public function syncAllActiveTenants(): array
    {
        $fetched = $this->fetchOfficialRate();

        $updated = Tenant::query()
            ->where('status', Tenant::STATUS_ACTIVE)
            ->update([
                'exchange_rate' => $fetched['rate'],
                'exchange_rate_updated_at' => now(),
            ]);

        return [
            'exchange_rate' => $fetched['rate'],
            'source' => $fetched['source'],
            'tenants_updated' => $updated,
        ];
    }
}
