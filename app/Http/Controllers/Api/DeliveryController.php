<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Refusal;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Puna e postierit: dorëzimi ose refuzimi i pakove që i janë caktuar. */
class DeliveryController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $mine = fn () => Order::where('courier_id', $request->user()->id);

        return response()->json([
            'orders' => $mine()->where('status', OrderStatus::OutForDelivery)
                ->with('client:id,business_name', 'packageSize:id,code')->orderBy('recipient_city')->get(),
            'cash' => (float) $mine()->cashWithCourier()->sum('cod_amount'),
            'delivered_today' => $mine()->where('status', OrderStatus::Delivered)->whereDate('delivered_at', today())->count(),
        ]);
    }

    public function deliver(Request $request, int $id): JsonResponse
    {
        $order = Order::visibleTo($request->user())->findOrFail($id);

        return response()->json($this->orders->moveTo($order, OrderStatus::Delivered, $request->user(),
            'Iu dorëzua marrësit', ['delivered_at' => now()]));
    }

    public function refuse(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(Refusal::REASONS))],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $order = Order::visibleTo($request->user())->findOrFail($id);

        return response()->json($this->orders->refuse($order, $request->user(), $data['reason'], $data['note'] ?? null));
    }
}
