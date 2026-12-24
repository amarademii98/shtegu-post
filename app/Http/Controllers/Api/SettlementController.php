<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Settlement;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Barazimi financiar: klienti kërkon paratë, financieri i paguan. */
class SettlementController extends Controller
{
    public function __construct(private SettlementService $settlements) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(Settlement::with('client:id,business_name', 'processor:id,name')
            ->when($user->isClient(), fn ($q) => $q->where('client_id', $user->client->id))
            ->latest('id')->paginate(15));
    }

    public function show(Request $request, Settlement $settlement): JsonResponse
    {
        $user = $request->user();
        abort_if($user->isClient() && $settlement->client_id !== $user->client->id, 404);

        return response()->json($settlement->load('client:id,business_name', 'processor:id,name', 'orders'));
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json($this->settlements->preview($this->client($request)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['client_note' => ['nullable', 'string', 'max:200']]);

        return response()->json($this->settlements->request($this->client($request), $request->user(), $data['client_note'] ?? null), 201);
    }

    public function process(Request $request, Settlement $settlement): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['paid', 'rejected'])],
            'payment_method' => ['nullable', 'required_if:status,paid', Rule::in(['cash', 'bank'])],
            'staff_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:200'],
        ]);

        return response()->json($this->settlements->process($settlement, $request->user(), $data));
    }

    private function client(Request $request): Client
    {
        return $request->user()->isClient()
            ? $request->user()->client
            : Client::findOrFail($request->validate(['client_id' => ['required', 'integer']])['client_id']);
    }
}
