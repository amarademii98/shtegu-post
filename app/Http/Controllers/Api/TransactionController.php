<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Të hyrat dhe daljet (CRUD i plotë). */
class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(['income', 'expense'])]]);

        return response()->json(Transaction::with('user:id,name')
            ->when($data['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->orderByDesc('date')->orderByDesc('id')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $transaction = Transaction::create([...$this->validated($request), 'user_id' => $request->user()->id]);

        return response()->json($transaction, 201);
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $transaction->update($this->validated($request));

        return response()->json($transaction);
    }

    /** Fshirje e butë: rreshti mbetet në databazë dhe në historik. */
    public function destroy(Transaction $transaction): Response
    {
        $transaction->delete();

        return response()->noContent();
    }

    private function validated(Request $request): array
    {
        $request->validate(['type' => ['required', Rule::in(['income', 'expense'])]]);

        return $request->validate([
            'type' => ['required'],
            'category' => ['required', Rule::in(Transaction::CATEGORIES[$request->input('type')])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000', 'decimal:0,2'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);
    }
}
