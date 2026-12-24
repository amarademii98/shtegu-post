<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\CashHandover;
use App\Models\Order;
use App\Models\User;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Arka: financieri pranon paratë që postierët i kanë arkëtuar. */
class CashController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'couriers' => User::where('role', Role::Courier)
                ->withCount(['deliveries as orders_count' => fn ($q) => $q->cashWithCourier()])
                ->withSum(['deliveries as amount' => fn ($q) => $q->cashWithCourier()], 'cod_amount')
                ->orderBy('name')->get(['id', 'name', 'phone']),
            'handovers' => CashHandover::with('courier:id,name', 'receiver:id,name')->latest('id')->limit(15)->get(),
            'total_with_couriers' => (float) Order::cashWithCourier()->sum('cod_amount'),
        ]);
    }

    public function store(Request $request, SettlementService $settlements): JsonResponse
    {
        $data = $request->validate([
            'courier_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Courier->value)],
        ]);

        return response()->json($settlements->receiveCash(User::findOrFail($data['courier_id']), $request->user()), 201);
    }
}
