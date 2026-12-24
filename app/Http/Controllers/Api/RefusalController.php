<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Refusal;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pakoja e refuzuar kalon tri faza: te korrieri, në depo pa vendim, gati për kthim. */
class RefusalController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(Refusal::STAGES)],
            'courier_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'counts' => collect(Refusal::STAGES)->mapWithKeys(fn ($stage) => [$stage => Refusal::inStage($stage)->count()]),
            'page' => Refusal::inStage($data['stage'])
                ->with([
                    'order:id,code,client_id,recipient_name,recipient_phone,recipient_city,package_size_id,status,cod_amount,return_cost,return_request_id',
                    'order.client:id,business_name', 'order.packageSize:id,code', 'courier:id,name',
                ])
                ->when($data['courier_id'] ?? null, fn ($q, $id) => $q->where('courier_id', $id))
                ->oldest('id')->paginate(20),
        ]);
    }

    /** Menaxheri e merr pakon fizikisht; nga ky moment korrieri nuk e ka më në ngarkim. */
    public function receive(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required_without:refusal_ids', 'string', 'exists:orders,code'],
            'refusal_ids' => ['required_without:code', 'array', 'min:1'],
            'refusal_ids.*' => ['integer', 'distinct', 'exists:refusals,id'],
        ]);

        $refusals = Refusal::inStage('courier')
            ->when($data['code'] ?? null, fn ($q, $code) => $q->whereHas('order', fn ($o) => $o->where('code', $code)))
            ->when($data['refusal_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->get();
        abort_if($refusals->isEmpty(), 422, 'Kjo pako nuk pret dorëzim nga korrieri.');

        $this->orders->receiveRefusals($refusals, $request->user());

        return response()->json(['message' => $refusals->count() === 1
            ? "Pakoja {$refusals->first()->order->code} u pranua në depo."
            : "{$refusals->count()} pako u pranuan në depo."]);
    }

    public function decide(Request $request, Refusal $refusal): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['redelivery', 'return'])],
            'decision_note' => ['nullable', 'string', 'max:200'],
        ]);

        return response()->json($this->orders->decideRefusal($refusal, $request->user(), $data['decision'], $data['decision_note'] ?? null));
    }
}
