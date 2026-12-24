<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\CourierPayout;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\User;
use App\Services\CourierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Fitimi i korrierëve: çka sheh korrieri dhe çka cakton e paguan kompania. */
class CourierController extends Controller
{
    public function __construct(private CourierService $couriers) {}

    /** Korrieri sheh vetëm shitjen dhe fitimin e vet. */
    public function mine(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $courier = $request->user();

        return response()->json([
            'today' => $this->couriers->totals($courier, today(), today()),
            'period' => $this->couriers->totals($courier, Carbon::parse($data['from']), Carbon::parse($data['to'])),
            'days' => $this->couriers->daily($courier, Carbon::parse($data['from']), Carbon::parse($data['to'])),
            'unpaid' => (float) Order::where('courier_id', $courier->id)->courierUnpaid()->sum('courier_fee'),
            'fees' => PackageSize::orderBy('max_weight')->get(['id', 'code', 'name', 'max_weight', 'courier_fee']),
            'payouts' => CourierPayout::where('courier_id', $courier->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'fees' => PackageSize::orderBy('max_weight')->get(['id', 'code', 'name', 'max_weight', 'courier_fee']),
            'couriers' => User::where('role', Role::Courier)->orderBy('name')
                ->withCount(['deliveries as unpaid_count' => fn ($q) => $q->courierUnpaid()])
                ->withSum(['deliveries as unpaid_amount' => fn ($q) => $q->courierUnpaid()], 'courier_fee')
                ->get(['id', 'name'])
                ->map(fn (User $courier) => [
                    ...$courier->only('id', 'name', 'unpaid_count', 'unpaid_amount'),
                    'today' => $this->couriers->totals($courier, today(), today()),
                    'month' => $this->couriers->totals($courier, today()->startOfMonth(), today()),
                ]),
            'payouts' => CourierPayout::with('courier:id,name', 'payer:id,name')->latest('id')->limit(15)->get(),
        ]);
    }

    /** Tarifat e reja vlejnë për pakot që dorëzohen nga ky moment. */
    public function updateFees(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fees' => ['required', 'array', 'min:1'],
            'fees.*.id' => ['required', 'integer', 'distinct', 'exists:package_sizes,id'],
            'fees.*.courier_fee' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['fees'] as $fee) {
                PackageSize::findOrFail($fee['id'])->update(['courier_fee' => $fee['courier_fee']]);
            }
        });

        return response()->json(['message' => 'Tarifat e reja u ruajtën.']);
    }

    public function pay(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courier_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Courier->value)],
        ]);

        return response()->json($this->couriers->pay(User::findOrFail($data['courier_id']), $request->user()), 201);
    }
}
