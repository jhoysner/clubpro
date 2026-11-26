<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosOrderService
{
    public function create(Tenant $tenant, User $user, array $data): Order
    {
        return DB::transaction(function () use ($tenant, $user, $data) {
            $exchangeRate = isset($data['exchange_rate']) && (float) $data['exchange_rate'] > 0
                ? number_format((float) $data['exchange_rate'], 4, '.', '')
                : (string) $tenant->exchange_rate;

            $booking = null;
            if (! empty($data['booking_id'])) {
                $booking = Booking::query()->with(['court:id,name', 'sport:id,name', 'extras'])->findOrFail($data['booking_id']);
            }

            $label = $data['table_or_court_label'] ?? null;
            if (! $label && $booking) {
                $label = $booking->court?->name.' · '.$booking->player_name;
            }

            $order = Order::create([
                'tenant_id' => $tenant->id,
                'booking_id' => $booking?->id,
                'customer_id' => $data['customer_id'] ?? $booking?->customer_id,
                'user_id' => $user->id,
                'number' => $this->nextOrderNumber($tenant->id),
                'table_or_court_label' => $label,
                'date' => now(),
                'status' => Order::STATUS_OPEN,
                'discount_usd' => number_format((float) ($data['discount_usd'] ?? 0), 2, '.', ''),
                'exchange_rate' => $exchangeRate,
                'split_players' => max(1, (int) ($data['split_players'] ?? $booking?->players_count ?? 1)),
                'notes' => $data['notes'] ?? null,
            ]);

            $itemsInput = $data['items'] ?? [];

            // Si viene desde una reserva y pide precargar la cancha (por defecto true)
            if ($booking && ($data['include_booking_charges'] ?? true)) {
                $remainingCourt = max(0, (float) $booking->court_price_usd - (float) $booking->paid_usd);
                if ($remainingCourt > 0) {
                    OrderItem::create([
                        'tenant_id' => $tenant->id,
                        'order_id' => $order->id,
                        'menu_item_id' => null,
                        'item_name' => "Cancha {$booking->court?->name} ({$booking->sport?->name})",
                        'item_type' => 'court',
                        'quantity' => 1,
                        'unit_price_usd' => number_format($remainingCourt, 2, '.', ''),
                        'unit_cost_usd' => null,
                        'subtotal_usd' => number_format($remainingCourt, 2, '.', ''),
                    ]);
                }

                foreach ($booking->extras as $extra) {
                    OrderItem::create([
                        'tenant_id' => $tenant->id,
                        'order_id' => $order->id,
                        'menu_item_id' => $extra->menu_item_id,
                        'item_name' => $extra->name,
                        'item_type' => 'rental',
                        'quantity' => $extra->quantity,
                        'unit_price_usd' => $extra->unit_price_usd,
                        'unit_cost_usd' => null,
                        'subtotal_usd' => $extra->subtotal_usd,
                    ]);
                }
            }

            $this->appendItems($tenant, $order, $itemsInput);
            $this->recalculate($order);

            if (! empty($data['payments'])) {
                $this->settlePayments($tenant, $order, $data['payments']);
            }

            return $order->fresh(['items', 'payments', 'booking:id,code,player_name,status,payment_status', 'user:id,name']);
        });
    }

    public function addItems(Tenant $tenant, Order $order, array $data): Order
    {
        if ($order->status !== Order::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'order' => ['Solo se pueden modificar cuentas que estén abiertas.'],
            ]);
        }

        return DB::transaction(function () use ($tenant, $order, $data) {
            if (! empty($data['items'])) {
                $this->appendItems($tenant, $order, $data['items']);
            }

            $updates = [];
            if (array_key_exists('discount_usd', $data)) {
                $updates['discount_usd'] = number_format((float) $data['discount_usd'], 2, '.', '');
            }
            if (array_key_exists('split_players', $data)) {
                $updates['split_players'] = max(1, (int) $data['split_players']);
            }
            if (array_key_exists('table_or_court_label', $data)) {
                $updates['table_or_court_label'] = $data['table_or_court_label'];
            }
            if (array_key_exists('notes', $data)) {
                $updates['notes'] = $data['notes'];
            }

            if (! empty($updates)) {
                $order->update($updates);
            }

            $this->recalculate($order);

            return $order->fresh(['items', 'payments', 'booking:id,code,player_name,status,payment_status', 'user:id,name']);
        });
    }

    public function pay(Tenant $tenant, Order $order, array $data): Order
    {
        if ($order->status !== Order::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'order' => ['Esta cuenta ya fue cerrada o anulada.'],
            ]);
        }

        return DB::transaction(function () use ($tenant, $order, $data) {
            if (array_key_exists('discount_usd', $data)) {
                $order->discount_usd = number_format((float) $data['discount_usd'], 2, '.', '');
            }
            if (array_key_exists('split_players', $data)) {
                $order->split_players = max(1, (int) $data['split_players']);
            }
            $order->save();

            $this->recalculate($order);
            $this->settlePayments($tenant, $order, $data['payments']);

            return $order->fresh(['items', 'payments', 'booking:id,code,player_name,status,payment_status', 'user:id,name']);
        });
    }

    public function cancel(Order $order, ?string $reason = null): Order
    {
        if ($order->status === Order::STATUS_CANCELLED) {
            return $order;
        }

        return DB::transaction(function () use ($order, $reason) {
            $wasCompleted = $order->status === Order::STATUS_COMPLETED;

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_reason' => $reason,
            ]);

            if ($wasCompleted) {
                $order->load('items');
                foreach ($order->items as $item) {
                    if ($item->menu_item_id) {
                        $menuItem = MenuItem::query()->lockForUpdate()->find($item->menu_item_id);
                        if ($menuItem && $menuItem->track_stock) {
                            $menuItem->increment('stock', $item->quantity);
                        }
                    }
                }
            }

            return $order->fresh(['items', 'payments', 'user:id,name']);
        });
    }

    public function buildTicketText(Tenant $tenant, Order $order): string
    {
        $order->loadMissing(['items', 'payments']);

        $lines = [
            "🧾 *{$tenant->name}* — Cuenta #{$order->number}",
            '📅 '.$order->date->format('d/m/Y g:i a'),
        ];

        if ($order->table_or_court_label) {
            $lines[] = "🏟️ {$order->table_or_court_label}";
        }

        $lines[] = '--------------------';
        foreach ($order->items as $item) {
            $lines[] = "{$item->quantity}x {$item->item_name} — \${$item->subtotal_usd}";
        }
        $lines[] = '--------------------';

        if ((float) $order->discount_usd > 0) {
            $lines[] = "Descuento: -\${$order->discount_usd}";
        }

        $lines[] = "💵 *TOTAL: \${$order->total_usd} USD*";
        if ((float) $order->exchange_rate > 0) {
            $lines[] = "🇻🇪 *Bs. {$order->total_bs}* (Tasa BCV: {$order->exchange_rate})";
        }

        if ($order->split_players > 1) {
            $perPlayerUsd = number_format((float) $order->total_usd / $order->split_players, 2, '.', '');
            $perPlayerBs = number_format((float) $order->total_bs / $order->split_players, 2, '.', '');
            $lines[] = "👥 Dividido entre {$order->split_players}: *\${$perPlayerUsd} USD* (Bs. {$perPlayerBs}) c/u";
        }

        if ($order->payments->isNotEmpty()) {
            $methodLabels = [
                'cash_usd' => 'Efectivo USD',
                'cash_bs' => 'Efectivo Bs',
                'pago_movil' => 'Pago Móvil',
                'transfer' => 'Transferencia',
                'pos' => 'Punto de Venta',
                'zelle' => 'Zelle',
                'other' => 'Otro',
            ];
            $lines[] = '';
            $lines[] = '*Pagos:*';
            foreach ($order->payments as $p) {
                $label = $methodLabels[$p->method] ?? $p->method;
                $amountText = $p->currency === 'VES' ? "Bs. {$p->amount} (\${$p->amount_usd})" : "\${$p->amount}";
                $ref = $p->reference ? " Ref: {$p->reference}" : '';
                $lines[] = "• {$label}: {$amountText}{$ref}";
            }
        }

        $lines[] = '';
        $lines[] = '¡Gracias por visitarnos!';

        return implode("\n", $lines);
    }

    private function appendItems(Tenant $tenant, Order $order, array $itemsInput): void
    {
        foreach ($itemsInput as $raw) {
            $qty = max(1, (int) ($raw['quantity'] ?? 1));
            $menuItem = null;

            if (! empty($raw['menu_item_id'])) {
                $menuItem = MenuItem::query()->with('category:id,section')->findOrFail($raw['menu_item_id']);
                $name = $raw['item_name'] ?? $menuItem->name;
                $unitPrice = isset($raw['unit_price_usd']) ? (float) $raw['unit_price_usd'] : (float) $menuItem->price_usd;
                $unitCost = $menuItem->cost_usd !== null ? (float) $menuItem->cost_usd : null;
                $section = $menuItem->category?->section;
                $type = $raw['item_type'] ?? ($menuItem->is_rental ? 'rental' : ($section === 'pro_shop' ? 'pro_shop' : 'bar'));
            } else {
                $name = $raw['item_name'];
                $unitPrice = (float) $raw['unit_price_usd'];
                $unitCost = isset($raw['unit_cost_usd']) ? (float) $raw['unit_cost_usd'] : null;
                $type = $raw['item_type'] ?? 'other';
            }

            $subtotal = $unitPrice * $qty;

            OrderItem::create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'menu_item_id' => $menuItem?->id,
                'item_name' => $name,
                'item_type' => $type,
                'quantity' => $qty,
                'unit_price_usd' => number_format($unitPrice, 2, '.', ''),
                'unit_cost_usd' => $unitCost !== null ? number_format($unitCost, 2, '.', '') : null,
                'subtotal_usd' => number_format($subtotal, 2, '.', ''),
            ]);
        }
    }

    private function recalculate(Order $order): void
    {
        $subtotal = (float) $order->items()->sum('subtotal_usd');
        $discount = min($subtotal, max(0, (float) $order->discount_usd));
        $totalUsd = max(0, $subtotal - $discount);
        $rate = (float) $order->exchange_rate;
        $totalBs = $totalUsd * $rate;

        $order->update([
            'subtotal_usd' => number_format($subtotal, 2, '.', ''),
            'discount_usd' => number_format($discount, 2, '.', ''),
            'total_usd' => number_format($totalUsd, 2, '.', ''),
            'total_bs' => number_format($totalBs, 2, '.', ''),
        ]);
    }

    private function settlePayments(Tenant $tenant, Order $order, array $paymentsInput): void
    {
        $order->load('items');

        if ($order->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => ['No puedes cobrar una cuenta vacía.'],
            ]);
        }

        $rate = (float) $order->exchange_rate;
        $totalPaidUsd = 0.0;
        $prepared = [];

        foreach ($paymentsInput as $p) {
            $currency = strtoupper($p['currency'] ?? 'USD');
            $amount = (float) $p['amount'];
            if ($amount <= 0) {
                continue;
            }

            if ($currency === 'VES') {
                if ($rate <= 0) {
                    throw ValidationException::withMessages([
                        'payments' => ['Configura una tasa BCV mayor a 0 para recibir pagos en bolívares.'],
                    ]);
                }
                $amountUsd = $amount / $rate;
            } else {
                $amountUsd = $amount;
            }

            $totalPaidUsd += $amountUsd;
            $prepared[] = [
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'method' => $p['method'],
                'amount' => number_format($amount, 2, '.', ''),
                'currency' => $currency,
                'amount_usd' => number_format($amountUsd, 2, '.', ''),
                'reference' => $p['reference'] ?? null,
                'created_at' => now(),
            ];
        }

        if ($totalPaidUsd + 0.01 < (float) $order->total_usd) {
            throw ValidationException::withMessages([
                'payments' => ['El monto pagado ($'.number_format($totalPaidUsd, 2).') es menor al total de la cuenta ($'.$order->total_usd.').'],
            ]);
        }

        foreach ($prepared as $row) {
            OrderPayment::create($row);
        }

        // Descontar inventario en ítems con track_stock
        foreach ($order->items as $item) {
            if ($item->menu_item_id) {
                $menuItem = MenuItem::query()->lockForUpdate()->find($item->menu_item_id);
                if ($menuItem && $menuItem->track_stock) {
                    $menuItem->update([
                        'stock' => max(0, $menuItem->stock - $item->quantity),
                    ]);
                }
            }
        }

        $order->update(['status' => Order::STATUS_COMPLETED]);

        // Si está vinculada a una reserva, marcar la reserva como pagada y confirmada
        if ($order->booking_id) {
            $booking = Booking::query()->find($order->booking_id);
            if ($booking) {
                $updates = [
                    'paid_usd' => $booking->total_usd,
                    'payment_status' => 'paid',
                ];
                if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
                    $updates['status'] = Booking::STATUS_CONFIRMED;
                    $updates['hold_expires_at'] = null;
                }
                $booking->update($updates);
            }
        }
    }

    private function nextOrderNumber(int $tenantId): int
    {
        $max = (int) Order::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->max('number');

        return $max + 1;
    }
}
