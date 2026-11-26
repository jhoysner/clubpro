<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\CourtSport;
use App\Models\Sport;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function publicGrid(Tenant $tenant, Sport $sport, string $dateString): array
    {
        $date = CarbonImmutable::parse($dateString)->startOfDay();
        $exchangeRate = (string) $tenant->exchange_rate;

        $courtSports = CourtSport::query()
            ->where('sport_id', $sport->id)
            ->where('is_active', true)
            ->whereHas('court', fn ($q) => $q->where('is_active', true))
            ->with(['court'])
            ->get()
            ->sortBy(fn (CourtSport $cs) => [$cs->court->sort, $cs->court->id])
            ->values();

        $courtIds = $courtSports->pluck('court_id')->all();

        $bookingsByCourt = $this->loadOccupyingBookings($courtIds, $date);
        $blocksByCourt = $this->loadApplicableBlocks($courtIds, $date);

        $courts = $courtSports->map(function (CourtSport $cs) use ($date, $exchangeRate, $bookingsByCourt, $blocksByCourt) {
            $court = $cs->court;
            $slots = $this->buildSlotsForCourt(
                $court,
                $cs,
                $date,
                $exchangeRate,
                $bookingsByCourt->get($court->id, collect()),
                $blocksByCourt->get($court->id, collect()),
                false
            );

            return [
                'id' => $court->id,
                'name' => $court->name,
                'slug' => $court->slug,
                'surface_type' => $court->surface_type,
                'is_indoor' => $court->is_indoor,
                'has_lighting' => $court->has_lighting,
                'slot_minutes' => $court->slot_minutes,
                'price_usd' => (string) $cs->price_usd,
                'night_start_time' => $cs->night_start_time ? substr($cs->night_start_time, 0, 5) : null,
                'night_price_usd' => $cs->night_price_usd !== null ? (string) $cs->night_price_usd : null,
                'weekend_price_usd' => $cs->weekend_price_usd !== null ? (string) $cs->weekend_price_usd : null,
                'slots' => $slots,
            ];
        })->values();

        return [
            'date' => $date->format('Y-m-d'),
            'sport' => [
                'id' => $sport->id,
                'name' => $sport->name,
                'slug' => $sport->slug,
                'color' => $sport->color,
                'default_slot_minutes' => $sport->default_slot_minutes,
            ],
            'exchange_rate' => $exchangeRate,
            'courts' => $courts,
        ];
    }

    public function panelAgenda(Tenant $tenant, string $dateString, ?int $sportId = null): array
    {
        $date = CarbonImmutable::parse($dateString)->startOfDay();
        $exchangeRate = (string) $tenant->exchange_rate;

        $courtsQuery = Court::query()
            ->where('is_active', true)
            ->with(['courtSports' => fn ($q) => $q->where('is_active', true)->with('sport')])
            ->orderBy('sort')
            ->orderBy('id');

        if ($sportId) {
            $courtsQuery->whereHas('courtSports', fn ($q) => $q->where('sport_id', $sportId)->where('is_active', true));
        }

        $courts = $courtsQuery->get();
        $courtIds = $courts->pluck('id')->all();

        $bookingsByCourt = $this->loadOccupyingBookings($courtIds, $date, true);
        $blocksByCourt = $this->loadApplicableBlocks($courtIds, $date);

        $agendaCourts = $courts->map(function (Court $court) use ($date, $exchangeRate, $bookingsByCourt, $blocksByCourt, $sportId) {
            $defaultCs = $sportId
                ? $court->courtSports->firstWhere('sport_id', $sportId)
                : $court->courtSports->first();

            $slots = $this->buildSlotsForCourt(
                $court,
                $defaultCs,
                $date,
                $exchangeRate,
                $bookingsByCourt->get($court->id, collect()),
                $blocksByCourt->get($court->id, collect()),
                true
            );

            return [
                'id' => $court->id,
                'name' => $court->name,
                'surface_type' => $court->surface_type,
                'is_indoor' => $court->is_indoor,
                'has_lighting' => $court->has_lighting,
                'open_time' => substr($court->open_time, 0, 5),
                'close_time' => substr($court->close_time, 0, 5),
                'slot_minutes' => $court->slot_minutes,
                'sports' => $court->courtSports->map(fn (CourtSport $cs) => [
                    'id' => $cs->sport_id,
                    'name' => $cs->sport?->name,
                    'color' => $cs->sport?->color,
                    'price_usd' => (string) $cs->price_usd,
                    'night_start_time' => $cs->night_start_time ? substr($cs->night_start_time, 0, 5) : null,
                    'night_price_usd' => $cs->night_price_usd !== null ? (string) $cs->night_price_usd : null,
                    'weekend_price_usd' => $cs->weekend_price_usd !== null ? (string) $cs->weekend_price_usd : null,
                ])->values(),
                'slots' => $slots,
            ];
        })->values();

        $allBookings = Booking::query()
            ->whereDate('date', $date->format('Y-m-d'))
            ->with(['court:id,name', 'sport:id,name,color', 'extras'])
            ->orderBy('starts_at')
            ->get();

        return [
            'date' => $date->format('Y-m-d'),
            'exchange_rate' => $exchangeRate,
            'courts' => $agendaCourts,
            'bookings' => $allBookings,
            'share_text' => $this->buildFreeSlotsShareText($tenant, $date, $agendaCourts),
        ];
    }

    public function resolveSlotPriceUsd(?CourtSport $courtSport, CarbonImmutable $slotStart, int $slotMinutes = 60): string
    {
        if (! $courtSport) {
            return '0.00';
        }

        $hourlyPrice = (string) $courtSport->price_usd;

        if ($slotStart->isWeekend() && $courtSport->weekend_price_usd !== null) {
            $hourlyPrice = (string) $courtSport->weekend_price_usd;
        }

        if ($courtSport->night_start_time !== null && $courtSport->night_price_usd !== null) {
            $slotTime = $slotStart->format('H:i:s');
            if ($slotTime >= $courtSport->night_start_time) {
                $hourlyPrice = (string) $courtSport->night_price_usd;
            }
        }

        $proportional = (float) $hourlyPrice * (max(1, $slotMinutes) / 60);

        return number_format($proportional, 2, '.', '');
    }

    public function buildFreeSlotsShareText(Tenant $tenant, CarbonImmutable $date, Collection $agendaCourts): string
    {
        $dayLabel = $date->locale('es')->isoFormat('dddd D [de] MMMM');
        $lines = [
            "🎾 *HORARIOS LIBRES — {$tenant->name}*",
            "📅 {$dayLabel}",
            '',
        ];

        $anyAvailable = false;

        foreach ($agendaCourts as $court) {
            $freeLabels = collect($court['slots'])
                ->where('status', 'available')
                ->map(fn ($s) => $this->format12h($s['starts_time']))
                ->values()
                ->all();

            if (empty($freeLabels)) {
                continue;
            }

            $anyAvailable = true;
            $sportNames = collect($court['sports'])->pluck('name')->filter()->implode(' / ');
            $header = $sportNames ? "🏟️ *{$court['name']}* ({$sportNames})" : "🏟️ *{$court['name']}*";
            $lines[] = $header;
            $lines[] = '   ✅ '.implode(' · ', $freeLabels);
            $lines[] = '';
        }

        if (! $anyAvailable) {
            $lines[] = '⚠️ Todas las canchas se encuentran reservadas para esta fecha.';
            $lines[] = '';
        }

        $baseDomain = config('clubpro.base_domain', 'localhost');
        $url = $tenant->custom_domain
            ? "https://{$tenant->custom_domain}/reservar"
            : "https://{$tenant->subdomain}.{$baseDomain}/reservar";

        $lines[] = "📲 Reserva directo aquí: {$url}";

        return implode("\n", $lines);
    }

    private function loadOccupyingBookings(array $courtIds, CarbonImmutable $date, bool $withRelations = false): Collection
    {
        if (empty($courtIds)) {
            return collect();
        }

        $query = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->whereDate('date', $date->format('Y-m-d'))
            ->occupying();

        if ($withRelations) {
            $query->with(['sport:id,name,color', 'extras']);
        }

        return $query->get()->groupBy('court_id');
    }

    private function loadApplicableBlocks(array $courtIds, CarbonImmutable $date): Collection
    {
        if (empty($courtIds)) {
            return collect();
        }

        return CourtBlock::query()
            ->whereIn('court_id', $courtIds)
            ->where('is_active', true)
            ->get()
            ->filter(fn (CourtBlock $block) => $block->appliesToDate($date))
            ->groupBy('court_id');
    }

    private function buildSlotsForCourt(
        Court $court,
        ?CourtSport $courtSport,
        CarbonImmutable $date,
        string $exchangeRate,
        Collection $bookings,
        Collection $blocks,
        bool $includePrivateDetails
    ): array {
        $slotMinutes = max(30, (int) $court->slot_minutes);
        $cursor = CarbonImmutable::parse($date->format('Y-m-d').' '.$court->open_time);
        $close = CarbonImmutable::parse($date->format('Y-m-d').' '.$court->close_time);

        if ($close->lte($cursor)) {
            return [];
        }

        $slots = [];

        while ($cursor->addMinutes($slotMinutes)->lte($close)) {
            $slotEnd = $cursor->addMinutes($slotMinutes);
            $startsTime = $cursor->format('H:i');
            $endsTime = $slotEnd->format('H:i');

            $booking = $bookings->first(function (Booking $b) use ($cursor, $slotEnd) {
                return $b->starts_at->lt($slotEnd) && $b->ends_at->gt($cursor);
            });

            $block = null;
            if (! $booking) {
                $block = $blocks->first(function (CourtBlock $bl) use ($date, $cursor, $slotEnd) {
                    $blockStart = CarbonImmutable::parse($date->format('Y-m-d').' '.$bl->starts_time);
                    $blockEnd = CarbonImmutable::parse($date->format('Y-m-d').' '.$bl->ends_time);

                    return $blockStart->lt($slotEnd) && $blockEnd->gt($cursor);
                });
            }

            $status = 'available';
            if ($booking) {
                $status = 'booked';
            } elseif ($block) {
                $status = 'blocked';
            }

            $priceUsd = $this->resolveSlotPriceUsd($courtSport, $cursor, $slotMinutes);
            $priceBs = number_format((float) $priceUsd * (float) $exchangeRate, 2, '.', '');
            $isNight = $courtSport && $courtSport->night_start_time !== null
                && $cursor->format('H:i:s') >= $courtSport->night_start_time;

            $slot = [
                'starts_time' => $startsTime,
                'ends_time' => $endsTime,
                'label' => $this->format12h($startsTime).' – '.$this->format12h($endsTime),
                'status' => $status,
                'price_usd' => $priceUsd,
                'price_bs' => $priceBs,
                'is_night' => $isNight,
            ];

            if ($block) {
                $slot['block'] = [
                    'id' => $block->id,
                    'title' => $block->title,
                    'block_type' => $block->block_type,
                ];
            }

            if ($booking && $includePrivateDetails) {
                $slot['booking'] = [
                    'id' => $booking->id,
                    'code' => $booking->code,
                    'player_name' => $booking->player_name,
                    'player_phone' => $booking->player_phone,
                    'players_count' => $booking->players_count,
                    'sport_id' => $booking->sport_id,
                    'sport_name' => $booking->sport?->name,
                    'sport_color' => $booking->sport?->color,
                    'status' => $booking->status,
                    'payment_status' => $booking->payment_status,
                    'total_usd' => (string) $booking->total_usd,
                    'paid_usd' => (string) $booking->paid_usd,
                    'starts_time' => $booking->starts_at->format('H:i'),
                    'ends_time' => $booking->ends_at->format('H:i'),
                    'hold_expires_at' => $booking->hold_expires_at?->toIso8601String(),
                ];
            }

            $slots[] = $slot;
            $cursor = $slotEnd;
        }

        return $slots;
    }

    private function format12h(string $hhmm): string
    {
        return CarbonImmutable::createFromFormat('H:i', $hhmm)->format('g:i a');
    }
}
