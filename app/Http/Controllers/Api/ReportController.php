<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Refusal;
use App\Models\ReturnRequest;
use App\Models\Settlement;
use App\Models\Ticket;
use App\Services\OverviewService;
use App\Services\ReportService;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function profit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $from = Carbon::parse($data['from']);
        $to = Carbon::parse($data['to']);

        return response()->json([
            'summary' => $this->reports->profit($from, $to),
            'monthly' => $this->reports->monthly(),
            'clients' => $this->reports->byClient($from, $to),
            'categories' => $this->reports->byCategory($from, $to),
        ]);
    }

    /** Raportet e ballinës; klienti sheh vetëm të dhënat e veta. */
    public function overview(Request $request, OverviewService $overview): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        return response()->json($overview->build($request->user(), Carbon::parse($data['from']), Carbon::parse($data['to'])));
    }

    /** Numrat e panelit fillestar, sipas rolit. */
    public function dashboard(Request $request, SettlementService $settlements): JsonResponse
    {
        $user = $request->user();
        $counts = Order::visibleTo($user)->groupBy('status')->selectRaw('status, COUNT(*) AS total')->toBase()->pluck('total', 'status');

        $data = [
            'statuses' => collect($user->role === Role::RefusalManager ? Order::REFUSAL_STATUSES : OrderStatus::cases())->map(fn ($s) => [
                'status' => $s->value, 'label' => $s->label(), 'total' => (int) ($counts[$s->value] ?? 0),
            ]),
        ];

        if ($user->isClient()) {
            $data['balance'] = $settlements->preview($user->client);
        }

        if ($user->hasRole(Role::Admin, Role::Manager, Role::Financier)) {
            $data['profit'] = $this->reports->profit(now()->startOfMonth(), now());
            $data['cash_with_couriers'] = (float) Order::cashWithCourier()->sum('cod_amount');
        }

        if (! $user->hasRole(Role::Client, Role::Courier)) {
            $data['pending'] = [
                'settlements' => Settlement::where('status', 'pending')->count(),
                'returns' => ReturnRequest::where('status', 'pending')->count(),
                'refusals_courier' => Refusal::inStage('courier')->count(),
                'refusals_depot' => Refusal::inStage('depot')->count(),
                'tickets' => Ticket::where('status', 'open')->count(),
            ];
        }

        return response()->json($data);
    }
}
