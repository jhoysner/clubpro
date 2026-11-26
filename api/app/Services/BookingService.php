<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingExtra;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\CourtSport;
use App\Models\Sport;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
    ) {}

    /**
     * Crea una reserva (o arma payload whatsapp_only si viene de la web pública y el club usa ese modo).
     */
    public function create(Tenant $tenant, array $data, string $source = 'web', ?int $userId = null): array
    {
        $date = CarbonImmutable::parse($data['date'])->startOfDay();
        $startsAt = CarbonImmutable::parse($date->format('Y-m-d').' '.$data['starts_time']);
        $endsAt = CarbonImmutable::parse($date->format('Y-m-d').' '.$data['ends_time']);

        if ($endsAt->lte($startsAt)) {
            throw ValidationException::withMessages([
                'ends_time' => ['La hora de finalización debe ser posterior a la hora de inicio.'],
            ]);
        }

        $extrasInput = $data['extras'] ?? [];

        // Modo solo WhatsApp en web pública: no crea fila en BD, solo valida disponibilidad y arma mensaje
        if ($source === 'web' && $tenant->booking_mode === Tenant::BOOKING_MODE_WHATSAPP_ONLY) {
            $court = Court::query()->where('is_active', true)->findOrFail($data['court_id']);
            $sport = Sport::query()->where('is_active', true)->findOrFail($data['sport_id']);
            $courtSport = $this->resolveActiveCourtSport($court->id, $sport->id);

            $this->assertNoConflicts($court, $date, $startsAt, $endsAt);

            $courtPriceUsd = $this->calculateCourtPrice($court, $courtSport, $startsAt, $endsAt);
            $extrasTotalUsd = $this->calculateExtrasTotal($extrasInput);
            $totalUsd = number_format((float) $courtPriceUsd + (float) $extrasTotalUsd, 2, '.', '');
            $totalBs = number_format((float) $totalUsd * (float) $tenant->exchange_rate, 2, '.', '');

            $summaryText = $this->buildWhatsappMessage(
                $tenant,
                null,
                $court->name,
                $sport->name,
                $date,
                $startsAt,
                $endsAt,
                $data['player_name'],
                (int) ($data['players_count'] ?? 4),
                $totalUsd,
                $totalBs,
                $extrasInput,
                null
            );

            return [
                'mode' => Tenant::BOOKING_MODE_WHATSAPP_ONLY,
                'booking' => null,
                'pricing' => [
                    'court_price_usd' => $courtPriceUsd,
                    'extras_usd' => $extrasTotalUsd,
                    'total_usd' => $totalUsd,
                    'total_bs' => $totalBs,
                    'exchange_rate' => (string) $tenant->exchange_rate,
                ],
                'whatsapp_text' => $summaryText,
                'whatsapp_url' => $this->buildWhatsappUrl($tenant->whatsapp, $summaryText),
            ];
        }

        // Regla de oro anti-doble-reserva: DB::transaction + lockForUpdate() sobre courts
        $booking = DB::transaction(function () use ($tenant, $data, $source, $userId, $date, $startsAt, $endsAt, $extrasInput) {
            /** @var Court $court */
            $court = Court::query()
                ->where('is_active', true)
                ->whereKey($data['court_id'])
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Sport $sport */
            $sport = Sport::query()
                ->where('is_active', true)
                ->findOrFail($data['sport_id']);

            $courtSport = $this->resolveActiveCourtSport($court->id, $sport->id);

            $this->assertNoConflicts($court, $date, $startsAt, $endsAt);

            $courtPriceUsd = isset($data['court_price_usd']) && $source === 'panel'
                ? number_format((float) $data['court_price_usd'], 2, '.', '')
                : $this->calculateCourtPrice($court, $courtSport, $startsAt, $endsAt);

            $extrasTotalUsd = $this->calculateExtrasTotal($extrasInput);
            $totalUsd = number_format((float) $courtPriceUsd + (float) $extrasTotalUsd, 2, '.', '');

            $status = $source === 'panel'
                ? ($data['status'] ?? Booking::STATUS_CONFIRMED)
                : ($tenant->booking_mode === Tenant::BOOKING_MODE_INSTANT
                    ? Booking::STATUS_CONFIRMED
                    : Booking::STATUS_PENDING_PAYMENT);

            $holdExpiresAt = $status === Booking::STATUS_PENDING_PAYMENT
                ? now()->addMinutes(max(5, (int) $tenant->hold_minutes))
                : null;

            $paidUsd = $source === 'panel' && isset($data['paid_usd'])
                ? number_format((float) $data['paid_usd'], 2, '.', '')
                : '0.00';

            $paymentStatus = $this->resolvePaymentStatus((float) $paidUsd, (float) $totalUsd);

            $booking = Booking::create([
                'tenant_id' => $tenant->id,
                'court_id' => $court->id,
                'sport_id' => $sport->id,
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $userId,
                'code' => $this->nextCode($tenant->id),
                'date' => $date->format('Y-m-d'),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'duration_minutes' => (int) $startsAt->diffInMinutes($endsAt),
                'player_name' => $data['player_name'],
                'player_phone' => $data['player_phone'] ?? null,
                'players_count' => (int) ($data['players_count'] ?? 4),
                'status' => $status,
                'source' => $source,
                'court_price_usd' => $courtPriceUsd,
                'extras_usd' => $extrasTotalUsd,
                'total_usd' => $totalUsd,
                'paid_usd' => $paidUsd,
                'payment_status' => $paymentStatus,
                'exchange_rate' => $tenant->exchange_rate,
                'hold_expires_at' => $holdExpiresAt,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($extrasInput as $extra) {
                $qty = max(1, (int) ($extra['quantity'] ?? 1));
                $unit = number_format((float) ($extra['unit_price_usd'] ?? 0), 2, '.', '');
                $sub = number_format((float) $unit * $qty, 2, '.', '');

                BookingExtra::create([
                    'tenant_id' => $tenant->id,
                    'booking_id' => $booking->id,
                    'menu_item_id' => $extra['menu_item_id'] ?? null,
                    'name' => $extra['name'],
                    'quantity' => $qty,
                    'unit_price_usd' => $unit,
                    'subtotal_usd' => $sub,
                ]);
            }

            return $booking->load(['court:id,name', 'sport:id,name,color', 'extras']);
        });

        $totalBs = number_format((float) $booking->total_usd * (float) $tenant->exchange_rate, 2, '.', '');
        $summaryText = $this->buildWhatsappMessage(
            $tenant,
            $booking->code,
            $booking->court->name,
            $booking->sport->name,
            $date,
            $startsAt,
            $endsAt,
            $booking->player_name,
            $booking->players_count,
            (string) $booking->total_usd,
            $totalBs,
            $extrasInput,
            $booking->hold_expires_at?->format('g:i a')
        );

        return [
            'mode' => $tenant->booking_mode,
            'booking' => $booking,
            'pricing' => [
                'court_price_usd' => (string) $booking->court_price_usd,
                'extras_usd' => (string) $booking->extras_usd,
                'total_usd' => (string) $booking->total_usd,
                'total_bs' => $totalBs,
                'exchange_rate' => (string) $tenant->exchange_rate,
            ],
            'whatsapp_text' => $summaryText,
            'whatsapp_url' => $this->buildWhatsappUrl($tenant->whatsapp, $summaryText),
        ];
    }

    public function update(Tenant $tenant, Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            $targetCourtId = $data['court_id'] ?? $booking->court_id;
            $targetSportId = $data['sport_id'] ?? $booking->sport_id;
            $date = isset($data['date'])
                ? CarbonImmutable::parse($data['date'])->startOfDay()
                : CarbonImmutable::parse($booking->date->format('Y-m-d'))->startOfDay();

            $startsAt = isset($data['starts_time'])
                ? CarbonImmutable::parse($date->format('Y-m-d').' '.$data['starts_time'])
                : CarbonImmutable::parse($booking->starts_at);
            $endsAt = isset($data['ends_time'])
                ? CarbonImmutable::parse($date->format('Y-m-d').' '.$data['ends_time'])
                : CarbonImmutable::parse($booking->ends_at);

            if ($endsAt->lte($startsAt)) {
                throw ValidationException::withMessages([
                    'ends_time' => ['La hora de finalización debe ser posterior a la hora de inicio.'],
                ]);
            }

            $rescheduling = $targetCourtId !== $booking->court_id
                || $date->format('Y-m-d') !== $booking->date->format('Y-m-d')
                || ! $startsAt->equalTo($booking->starts_at)
                || ! $endsAt->equalTo($booking->ends_at);

            $nextStatus = $data['status'] ?? $booking->status;
            $activatingFromCancelled = in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_NO_SHOW], true)
                && ! in_array($nextStatus, [Booking::STATUS_CANCELLED, Booking::STATUS_NO_SHOW], true);

            /** @var Court $court */
            $court = Court::query()->whereKey($targetCourtId)->lockForUpdate()->firstOrFail();

            if ($rescheduling || $activatingFromCancelled) {
                $this->assertNoConflicts($court, $date, $startsAt, $endsAt, $booking->id);
            }

            $updates = [
                'court_id' => $targetCourtId,
                'sport_id' => $targetSportId,
                'date' => $date->format('Y-m-d'),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'duration_minutes' => (int) $startsAt->diffInMinutes($endsAt),
                'status' => $nextStatus,
            ];

            if ($nextStatus === Booking::STATUS_CONFIRMED) {
                $updates['hold_expires_at'] = null;
            }

            foreach (['player_name', 'player_phone', 'players_count', 'notes', 'cancelled_reason'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $data[$field];
                }
            }

            if (array_key_exists('paid_usd', $data)) {
                $paidUsd = number_format((float) $data['paid_usd'], 2, '.', '');
                $updates['paid_usd'] = $paidUsd;
                $updates['payment_status'] = $this->resolvePaymentStatus((float) $paidUsd, (float) $booking->total_usd);
            }

            $booking->update($updates);

            return $booking->fresh(['court:id,name', 'sport:id,name,color', 'extras']);
        });
    }

    private function resolveActiveCourtSport(int $courtId, int $sportId): CourtSport
    {
        $courtSport = CourtSport::query()
            ->where('court_id', $courtId)
            ->where('sport_id', $sportId)
            ->where('is_active', true)
            ->first();

        if (! $courtSport) {
            throw ValidationException::withMessages([
                'sport_id' => ['Esta cancha no está habilitada para el deporte seleccionado.'],
            ]);
        }

        return $courtSport;
    }

    private function assertNoConflicts(
        Court $court,
        CarbonImmutable $date,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        ?int $ignoreBookingId = null
    ): void {
        $bookingConflict = Booking::query()
            ->where('court_id', $court->id)
            ->whereDate('date', $date->format('Y-m-d'))
            ->occupying()
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        if ($bookingConflict) {
            throw ValidationException::withMessages([
                'starts_time' => ['Ese horario ya está ocupado en esta cancha física.'],
            ]);
        }

        $blocks = CourtBlock::query()
            ->where('court_id', $court->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (CourtBlock $b) => $b->appliesToDate($date));

        foreach ($blocks as $block) {
            $blockStart = CarbonImmutable::parse($date->format('Y-m-d').' '.$block->starts_time);
            $blockEnd = CarbonImmutable::parse($date->format('Y-m-d').' '.$block->ends_time);
            if ($blockStart->lt($endsAt) && $blockEnd->gt($startsAt)) {
                throw ValidationException::withMessages([
                    'starts_time' => ["La cancha está bloqueada en ese horario ({$block->title})."],
                ]);
            }
        }
    }

    private function calculateCourtPrice(
        Court $court,
        CourtSport $courtSport,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt
    ): string {
        $slotMinutes = max(30, (int) $court->slot_minutes);
        $total = 0.0;
        $cursor = $startsAt;

        while ($cursor->lt($endsAt)) {
            $next = $cursor->addMinutes($slotMinutes);
            $segmentMinutes = $next->lte($endsAt) ? $slotMinutes : $cursor->diffInMinutes($endsAt);
            $slotPrice = (float) $this->availability->resolveSlotPriceUsd($courtSport, $cursor, $slotMinutes);
            $total += $slotPrice * ($segmentMinutes / $slotMinutes);
            $cursor = $next;
        }

        return number_format($total, 2, '.', '');
    }

    private function calculateExtrasTotal(array $extras): string
    {
        $sum = 0.0;
        foreach ($extras as $extra) {
            $qty = max(1, (int) ($extra['quantity'] ?? 1));
            $unit = (float) ($extra['unit_price_usd'] ?? 0);
            $sum += $unit * $qty;
        }

        return number_format($sum, 2, '.', '');
    }

    private function resolvePaymentStatus(float $paidUsd, float $totalUsd): string
    {
        if ($paidUsd <= 0) {
            return 'unpaid';
        }

        if ($paidUsd + 0.009 >= $totalUsd) {
            return 'paid';
        }

        return 'partial';
    }

    private function nextCode(int $tenantId): string
    {
        $lastId = (int) Booking::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->count();

        do {
            $lastId++;
            $code = 'RES-'.str_pad((string) $lastId, 6, '0', STR_PAD_LEFT);
            $exists = Booking::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('code', $code)
                ->exists();
        } while ($exists);

        return $code;
    }

    private function buildWhatsappMessage(
        Tenant $tenant,
        ?string $code,
        string $courtName,
        string $sportName,
        CarbonImmutable $date,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        string $playerName,
        int $playersCount,
        string $totalUsd,
        string $totalBs,
        array $extras,
        ?string $holdExpiresTime
    ): string {
        $lines = [
            "🎾 *Nueva reserva — {$tenant->name}*",
        ];

        if ($code) {
            $lines[] = "🔖 Código: *{$code}*";
        }

        $lines[] = "🏆 Deporte: *{$sportName}*";
        $lines[] = "🏟️ Cancha: *{$courtName}*";
        $lines[] = '📅 Fecha: *'.$date->format('d/m/Y').'*';
        $lines[] = '⏰ Horario: *'.$startsAt->format('g:i a').' – '.$endsAt->format('g:i a').'*';
        $lines[] = "👤 Jugador: {$playerName} ({$playersCount} jugadores)";

        if (! empty($extras)) {
            $extraList = collect($extras)
                ->map(fn ($e) => ($e['quantity'] ?? 1).'x '.$e['name'])
                ->implode(', ');
            $lines[] = "🎒 Extras: {$extraList}";
        }

        $priceLine = "💵 Total: *\${$totalUsd} USD*";
        if ((float) $tenant->exchange_rate > 0) {
            $priceLine .= " (Bs. {$totalBs} a tasa BCV)";
        }
        $lines[] = $priceLine;

        if ($holdExpiresTime) {
            $lines[] = "⏳ Pre-reserva reservada hasta las {$holdExpiresTime}. Envío comprobante para confirmar.";
        }

        return implode("\n", $lines);
    }

    private function buildWhatsappUrl(?string $whatsapp, string $text): ?string
    {
        if (! $whatsapp) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $whatsapp);
        if (! $digits) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
