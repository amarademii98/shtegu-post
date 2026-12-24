<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ReturnRequest;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Barazimi i refuzimeve: klienti kërkon pakot e refuzuara, menaxheri ia kthen. */
class ReturnRequestController extends Controller
{
    public function __construct(private SettlementService $settlements) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(ReturnRequest::with('client:id,business_name', 'processor:id,name')
            ->when($user->isClient(), fn ($q) => $q->where('client_id', $user->client->id))
            ->latest('id')->paginate(15));
    }

    public function show(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isClient() && $returnRequest->client_id !== $user->client->id, 404);

        return response()->json($returnRequest->load('client:id,business_name', 'processor:id,name', 'orders.packageSize:id,code'));
    }

    /** Pakot që mund të kërkohen tani. */
    public function preview(Request $request): JsonResponse
    {
        $orders = $this->client($request)->orders()->where('status', OrderStatus::ReturnReady)->whereNull('return_request_id')->get();

        return response()->json(['orders_count' => $orders->count(), 'return_total' => round((float) $orders->sum('return_cost'), 2)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['client_note' => ['nullable', 'string', 'max:200']]);

        return response()->json($this->settlements->requestReturn($this->client($request), $request->user(), $data['client_note'] ?? null), 201);
    }

    public function process(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'rejected'])],
            'staff_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:200'],
        ]);

        return response()->json($this->settlements->processReturn($returnRequest, $request->user(), $data));
    }

    private function client(Request $request): Client
    {
        return $request->user()->isClient()
            ? $request->user()->client
            : Client::findOrFail($request->validate(['client_id' => ['required', 'integer']])['client_id']);
    }
}
