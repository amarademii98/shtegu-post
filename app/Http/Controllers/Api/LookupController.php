<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\Refusal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    /** Listat që mbushin menytë zgjedhëse të formularëve. */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'sizes' => PackageSize::orderBy('max_weight')->get(['id', 'code', 'name', 'max_weight']),
            'zones' => Zone::orderBy('id')->get(['id', 'name']),
            'statuses' => collect($request->user()->role === Role::RefusalManager ? Order::REFUSAL_STATUSES : OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
            'cities' => array_keys(config('cities')),
            'reasons' => Refusal::REASONS,
            'categories' => Transaction::CATEGORIES,
        ]);
    }

    public function couriers(): JsonResponse
    {
        return response()->json(User::where('role', Role::Courier)->where('is_active', true)->orderBy('name')->get(['id', 'name']));
    }

    /** Gjurmimi publik: pa emra, telefona apo shuma. */
    public function track(string $code): JsonResponse
    {
        $order = Order::with('events')->where('code', strtoupper($code))->first();
        abort_unless($order, 404, 'Nuk u gjet asnjë dërgesë me këtë kod.');

        return response()->json([
            'code' => $order->code,
            'status' => $order->status->value,
            'status_label' => $order->status_label,
            'city' => $order->recipient_city,
            'events' => $order->events->unique('status')->values()->map(fn ($e) => [
                'label' => $e->status_label, 'date' => $e->created_at->toIso8601String(),
            ]),
        ]);
    }
}
