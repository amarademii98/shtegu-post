<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Refusal;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Puna e depoistit: pranimi i pakos dhe caktimi te korrieri. */
class WarehouseController extends Controller
{
    public function __construct(private OrderService $orders) {}

    /** Pranimi me kodin e etiketës (shkruhet ose lexohet me skaner). */
    public function receive(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'exists:orders,code']]);
        $order = Order::where('code', $data['code'])->firstOrFail();

        // Pakoja e refuzuar ka procesin e vet te menaxheri i refuzimeve
        abort_if($order->status !== OrderStatus::Registered, 422,
            "Porosia {$order->code} është \"{$order->status->label()}\" dhe nuk pranohet në depo.");

        return response()->json($this->orders->moveTo($order, OrderStatus::InWarehouse, $request->user(), 'U pranua në depo'));
    }

    public function dispatchToCourier(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courier_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Courier->value)->where('is_active', true)],
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer', 'distinct', 'exists:orders,id'],
        ]);
        $courier = User::findOrFail($data['courier_id']);

        // Obligimi i korrierit: refuzimet e ditëve të kaluara dorëzohen para ngarkesës së re
        $overdue = Refusal::inStage('courier')->where('courier_id', $courier->id)->where('created_at', '<', today())->count();
        abort_if($overdue > 0, 422,
            "{$courier->name} ka {$overdue} pako të refuzuara pa dorëzuar. Duhet t'ia dorëzojë menaxherit të refuzimeve para se të marrë pako të reja.");

        // Ose nisen të gjitha pakot, ose asnjëra
        DB::transaction(function () use ($data, $courier, $request) {
            foreach (Order::findMany($data['order_ids']) as $order) {
                $this->orders->moveTo($order, OrderStatus::OutForDelivery, $request->user(),
                    "U ngarkua te korrieri {$courier->name}", ['courier_id' => $courier->id]);
            }
        });

        return response()->json(['message' => count($data['order_ids'])." pako u ngarkuan te {$courier->name}."]);
    }
}
