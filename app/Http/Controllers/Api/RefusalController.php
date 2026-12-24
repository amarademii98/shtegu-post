<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Refusal;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Menaxheri i refuzimeve vendos: pakoja ridërgohet ose kthehet te klienti. */
class RefusalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['decision' => ['nullable', Rule::in(['pending', 'redelivery', 'return'])]]);

        return response()->json(Refusal::with([
            'order:id,code,client_id,recipient_name,recipient_phone,recipient_city,package_size_id,status,cod_amount,return_cost',
            'order.client:id,business_name', 'order.packageSize:id,code', 'courier:id,name', 'processor:id,name',
        ])->when($data['decision'] ?? null, fn ($q, $decision) => $q->where('decision', $decision))
            ->latest('id')->paginate(15));
    }

    public function decide(Request $request, Refusal $refusal, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['redelivery', 'return'])],
            'decision_note' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($refusal, $data, $request, $orders) {
            $refusal = Refusal::lockForUpdate()->findOrFail($refusal->id);
            abort_if($refusal->decision !== 'pending', 422, 'Ky refuzim është procesuar më parë.');

            if ($data['decision'] === 'redelivery') {
                $orders->moveTo($refusal->order, OrderStatus::InWarehouse, $request->user(), 'Do të ridërgohet', ['courier_id' => null]);
            } else {
                $orders->moveTo($refusal->order, OrderStatus::ReturnReady, $request->user(), 'Do të kthehet te klienti');
            }

            $refusal->update([...$data, 'processed_by' => $request->user()->id, 'processed_at' => now()]);
        });

        return response()->json($refusal->fresh());
    }
}
