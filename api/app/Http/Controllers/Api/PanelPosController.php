<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Tenant;
use App\Services\PosOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelPosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()
            ->with(['items', 'payments', 'booking:id,code,player_name', 'user:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($date = $request->query('date')) {
            $query->whereDate('date', $date);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('date', '<=', $to);
        }

        if ($itemType = $request->query('item_type')) {
            $query->whereHas('items', fn ($q) => $q->where('item_type', $itemType));
        }

        if ($method = $request->query('payment_method')) {
            $query->whereHas('payments', fn ($q) => $q->where('method', $method));
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('table_or_court_label', 'ilike', "%{$search}%")
                    ->orWhereHas('booking', fn ($b) => $b->where('player_name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"));
                if (ctype_digit($search)) {
                    $q->orWhere('number', (int) $search);
                }
            });
        }

        $orders = $query->limit(250)->get();

        $completed = $orders->where('status', Order::STATUS_COMPLETED);
        $byType = [
            'court' => 0.0,
            'bar' => 0.0,
            'pro_shop' => 0.0,
            'rental' => 0.0,
            'other' => 0.0,
        ];

        foreach ($completed as $ord) {
            foreach ($ord->items as $it) {
                $t = array_key_exists($it->item_type, $byType) ? $it->item_type : 'other';
                $byType[$t] += (float) $it->subtotal_usd;
            }
        }

        $fmt = fn (float $v): string => number_format($v, 2, '.', '');

        return response()->json([
            'orders' => $orders,
            'summary' => [
                'count' => $completed->count(),
                'total_usd' => $fmt((float) $completed->sum(fn ($o) => (float) $o->total_usd)),
                'total_bs' => $fmt((float) $completed->sum(fn ($o) => (float) $o->total_bs)),
                'by_type' => array_map($fmt, $byType),
            ],
        ]);
    }

    public function show(Request $request, Order $order, PosOrderService $pos): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');
        $order->load(['items', 'payments', 'booking:id,code,player_name', 'user:id,name']);

        return response()->json([
            'order' => $order,
            'ticket_text' => $pos->buildTicketText($tenant, $order),
        ]);
    }

    public function store(Request $request, PosOrderService $pos): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'booking_id' => ['nullable', 'integer'],
            'include_booking_charges' => ['nullable', 'boolean'],
            'table_or_court_label' => ['nullable', 'string', 'max:100'],
            'discount_usd' => ['nullable', 'numeric', 'min:0'],
            'split_players' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.menu_item_id' => ['nullable', 'integer'],
            'items.*.item_name' => ['required_without:items.*.menu_item_id', 'string', 'max:140'],
            'items.*.item_type' => ['nullable', Rule::in(OrderItem::TYPES)],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'items.*.unit_price_usd' => ['required_without:items.*.menu_item_id', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', Rule::in(OrderPayment::METHODS)],
            'payments.*.currency' => ['required_with:payments', Rule::in(OrderPayment::CURRENCIES)],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string', 'max:120'],
        ]);

        $order = $pos->create($tenant, $request->user(), $data);

        return response()->json([
            'order' => $order,
            'ticket_text' => $pos->buildTicketText($tenant, $order),
        ], 201);
    }

    public function addItems(Request $request, Order $order, PosOrderService $pos): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'table_or_court_label' => ['nullable', 'string', 'max:100'],
            'discount_usd' => ['nullable', 'numeric', 'min:0'],
            'split_players' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.menu_item_id' => ['nullable', 'integer'],
            'items.*.item_name' => ['required_without:items.*.menu_item_id', 'string', 'max:140'],
            'items.*.item_type' => ['nullable', Rule::in(OrderItem::TYPES)],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'items.*.unit_price_usd' => ['required_without:items.*.menu_item_id', 'numeric', 'min:0'],
        ]);

        $updated = $pos->addItems($tenant, $order, $data);

        return response()->json([
            'order' => $updated,
            'ticket_text' => $pos->buildTicketText($tenant, $updated),
        ]);
    }

    public function pay(Request $request, Order $order, PosOrderService $pos): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('tenant');

        $data = $request->validate([
            'discount_usd' => ['nullable', 'numeric', 'min:0'],
            'split_players' => ['nullable', 'integer', 'min:1', 'max:30'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', Rule::in(OrderPayment::METHODS)],
            'payments.*.currency' => ['required', Rule::in(OrderPayment::CURRENCIES)],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string', 'max:120'],
        ]);

        $completed = $pos->pay($tenant, $order, $data);

        return response()->json([
            'order' => $completed,
            'ticket_text' => $pos->buildTicketText($tenant, $completed),
        ]);
    }

    public function cancel(Request $request, Order $order, PosOrderService $pos): JsonResponse
    {
        $data = $request->validate([
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $cancelled = $pos->cancel($order, $data['cancelled_reason'] ?? null);

        return response()->json(['order' => $cancelled]);
    }
}
