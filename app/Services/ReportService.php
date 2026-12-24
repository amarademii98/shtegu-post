<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

/**
 * Fitimi i kompanisë. Shuma e arkëtuar nga marrësi i takon klientit,
 * prandaj e hyrë është vetëm kosto e transportit dhe e kthimit.
 * Prej saj zbriten fitimi i korrierëve dhe daljet e tjera.
 */
class ReportService
{
    public function profit(Carbon $from, Carbon $to): array
    {
        $period = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $delivery = (float) Order::where('status', OrderStatus::Delivered)->whereBetween('delivered_at', $period)->sum('delivery_cost');
        $returns = (float) Order::where('status', OrderStatus::Returned)->whereBetween('returned_at', $period)->sum('return_cost');
        $couriers = (float) Order::where('status', OrderStatus::Delivered)->whereBetween('delivered_at', $period)->sum('courier_fee');
        $income = $this->transactions('income', $from, $to);
        $expense = $this->transactions('expense', $from, $to);

        return [
            'delivery_income' => round($delivery, 2),
            'return_income' => round($returns, 2),
            'other_income' => round($income, 2),
            'total_income' => round($delivery + $returns + $income, 2),
            'courier_cost' => round($couriers, 2),
            'expenses' => round($expense, 2),
            'total_expenses' => round($couriers + $expense, 2),
            'profit' => round($delivery + $returns + $income - $couriers - $expense, 2),
        ];
    }

    /** Fitimi për secilin nga muajt e fundit, për grafikun. */
    public function monthly(int $months = 6): array
    {
        return collect(range($months - 1, 0))->map(function (int $back) {
            $month = now()->startOfMonth()->subMonths($back);

            return ['month' => $month->format('Y-m')] + $this->profit($month, $month->copy()->endOfMonth());
        })->all();
    }

    public function byClient(Carbon $from, Carbon $to): array
    {
        $period = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        return Order::query()
            ->join('clients', 'clients.id', '=', 'orders.client_id')
            ->where(fn ($q) => $q
                ->where(fn ($d) => $d->where('orders.status', 'delivered')->whereBetween('orders.delivered_at', $period))
                ->orWhere(fn ($r) => $r->where('orders.status', 'returned')->whereBetween('orders.returned_at', $period)))
            ->groupBy('clients.id', 'clients.business_name')
            ->selectRaw("clients.id, clients.business_name,
                SUM(CASE WHEN orders.status = 'delivered' THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN orders.status = 'returned' THEN 1 ELSE 0 END) AS returned,
                SUM(CASE WHEN orders.status = 'delivered' THEN orders.delivery_cost ELSE orders.return_cost END) AS income")
            ->orderByDesc('income')
            ->toBase()->get()->all();
    }

    public function byCategory(Carbon $from, Carbon $to): array
    {
        return Transaction::whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->groupBy('type', 'category')
            ->selectRaw('type, category, SUM(amount) AS total')
            ->orderByDesc('total')
            ->toBase()->get()->all();
    }

    private function transactions(string $type, Carbon $from, Carbon $to): float
    {
        return (float) Transaction::where('type', $type)
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('amount');
    }
}
