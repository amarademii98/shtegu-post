<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Refusal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Raportet e ballinës: dorëzime kundrejt refuzimeve dhe shpërndarja sipas qyteteve. */
class OverviewService
{
    private const REFUSED = [OrderStatus::Refused, OrderStatus::ReturnReady, OrderStatus::Returned];

    public function build(User $user, Carbon $from, Carbon $to): array
    {
        // Klienti merr vetëm porositë e veta, përmes të njëjtit filtër si në listë
        $orders = fn () => Order::visibleTo($user)
            ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $delivered = $orders()->where('status', OrderStatus::Delivered)->count();
        $refused = $orders()->whereIn('status', self::REFUSED)->count();
        $total = $orders()->where('status', '!=', OrderStatus::Cancelled)->count();

        return [
            'total' => $total,
            'delivered' => $delivered,
            'refused' => $refused,
            'in_progress' => $total - $delivered - $refused,
            'delivery_rate' => $this->percent($delivered, $delivered + $refused),
            'reasons' => $this->reasons($orders()),
            'cities' => $this->cities($orders()),
            'clients' => $user->hasRole(Role::Admin, Role::Manager) ? $this->clients($orders()) : null,
        ];
    }

    /** Përqindja llogaritet vetëm nga pakot që kanë përfunduar: të dorëzuara ose të refuzuara. */
    private function percent(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }

    private function reasons(Builder $orders): array
    {
        return Refusal::whereIn('order_id', $orders->select('orders.id'))
            ->groupBy('reason')->selectRaw('reason, COUNT(*) AS total')->orderByDesc('total')
            ->toBase()->get()
            ->map(fn ($row) => ['label' => Refusal::REASONS[$row->reason] ?? $row->reason, 'total' => (int) $row->total])->all();
    }

    private function clients(Builder $orders): array
    {
        $refused = "'".implode("','", array_map(fn ($status) => $status->value, self::REFUSED))."'";

        return $orders->join('clients', 'clients.id', '=', 'orders.client_id')
            ->groupBy('clients.id', 'clients.business_name')
            ->selectRaw("clients.id, clients.business_name, COUNT(*) AS total,
                SUM(CASE WHEN orders.status = 'delivered' THEN 1 ELSE 0 END) AS delivered,
                SUM(CASE WHEN orders.status IN ({$refused}) THEN 1 ELSE 0 END) AS refused")
            ->orderByDesc('total')->toBase()->get()
            ->map(fn ($row) => [
                'name' => $row->business_name, 'total' => (int) $row->total,
                'delivered' => (int) $row->delivered, 'refused' => (int) $row->refused,
                'rate' => $this->percent((int) $row->delivered, (int) $row->delivered + (int) $row->refused),
            ])->all();
    }

    /** Qytetet e njohura marrin vendin në hartë; të tjerat mblidhen në një rresht. */
    private function cities(Builder $orders): array
    {
        $known = [];
        foreach (config('cities') as $name => [$lon, $lat, $aliases]) {
            foreach ([$name, ...$aliases] as $alias) {
                $known[$this->key($alias)] = $name;
            }
        }

        $counts = [];
        $other = 0;
        $rows = $orders->where('status', '!=', OrderStatus::Cancelled)
            ->groupBy('recipient_city')->selectRaw('recipient_city, COUNT(*) AS total')->toBase()->get();

        foreach ($rows as $row) {
            $name = $known[$this->key($row->recipient_city)] ?? null;
            $name ? $counts[$name] = ($counts[$name] ?? 0) + (int) $row->total : $other += (int) $row->total;
        }
        arsort($counts);

        return [
            'list' => collect($counts)->map(fn ($total, $name) => [
                'name' => $name, 'total' => $total,
                'lon' => config("cities.{$name}")[0], 'lat' => config("cities.{$name}")[1],
            ])->values()->all(),
            'other' => $other,
        ];
    }

    private function key(string $city): string
    {
        return Str::lower(Str::ascii(trim($city)));
    }
}
