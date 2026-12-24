<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Models\PackageSize;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'client_id' => ['nullable', 'integer'],
            'settlement' => ['nullable', Rule::in(['unsettled', 'pending', 'settled'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = Order::visibleTo($request->user())
            ->with(['client:id,business_name', 'packageSize:id,code', 'zone:id,name', 'courier:id,name', 'settlement:id,status'])
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(fn ($w) => $w
                ->where('code', 'like', "%{$q}%")
                ->orWhere('recipient_name', 'like', "%{$q}%")
                ->orWhere('recipient_phone', 'like', "%{$q}%")))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['client_id'] ?? null, fn ($query, $id) => $query->where('client_id', $id))
            ->when($filters['settlement'] ?? null, fn ($query, $state) => $query->settlementState($state))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(15);

        return response()->json($orders);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        // Porosia e huaj kthen 404, që të mos zbulohet as ekzistenca e saj
        $order = Order::visibleTo($request->user())
            ->with(['client:id,business_name,city,address,user_id', 'client.user:id,phone', 'packageSize', 'zone', 'courier:id,name,phone',
                'settlement:id,status', 'events.user:id,name', 'refusals.processor:id,name'])
            ->findOrFail($id);

        return response()->json($order);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'client_id' => [$user->isClient() ? 'exclude' : 'required', 'exists:clients,id'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^\+?[0-9 \/-]{8,20}$/'],
            'recipient_city' => ['required', 'string', 'max:80'],
            'recipient_address' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:200'],
            'package_size_id' => ['required', 'exists:package_sizes,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'cod_amount' => ['required', 'numeric', 'min:0', 'max:10000', 'decimal:0,2'],
        ]);

        $client = $user->isClient() ? $user->client : Client::findOrFail($data['client_id']);
        unset($data['client_id']);

        return response()->json($this->orders->create($client, $data, $user), 201);
    }

    /** Korrigjimi i të dhënave të marrësit nga support-i. */
    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^\+?[0-9 \/-]{8,20}$/'],
            'recipient_city' => ['required', 'string', 'max:80'],
            'recipient_address' => ['required', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        abort_if($order->status->next() === [], 422, 'Porosia ka përfunduar dhe nuk ndryshohet më.');

        $order->update($data);
        if ($order->wasChanged()) {
            $this->orders->addEvent($order, $request->user(), 'Të dhënat e marrësit u korrigjuan');
        }

        return response()->json($order);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = Order::visibleTo($request->user())->findOrFail($id);

        return response()->json($this->orders->moveTo($order, OrderStatus::Cancelled, $request->user(), 'Porosia u anulua'));
    }

    /** Ndryshimi i çmimit; arsyeja dhe vlerat e vjetra ruhen te rrugëtimi dhe historiku. */
    public function changePrice(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'cod_amount' => ['required', 'numeric', 'min:0', 'max:10000', 'decimal:0,2'],
            'delivery_cost' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:150'],
        ]);

        return response()->json($this->orders->changePrice($order, $request->user(), $data));
    }

    public function changeSize(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'package_size_id' => ['required', 'exists:package_sizes,id'],
            'reason' => ['required', 'string', 'max:150'],
        ]);

        $order = Order::visibleTo($request->user())->findOrFail($order->id);
        $size = PackageSize::findOrFail($data['package_size_id']);

        return response()->json($this->orders->changeSize($order, $size, $request->user(), $data['reason']));
    }

    /** Kosto e transportit para se të regjistrohet porosia. */
    public function quote(Request $request, PricingService $pricing): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'client_id' => [$user->isClient() ? 'exclude' : 'required', 'exists:clients,id'],
            'package_size_id' => ['required', 'integer'],
            'zone_id' => ['required', 'integer'],
        ]);
        $client = $user->isClient() ? $user->client : Client::findOrFail($data['client_id']);

        return response()->json($pricing->quote($client, $data['package_size_id'], $data['zone_id']));
    }
}
