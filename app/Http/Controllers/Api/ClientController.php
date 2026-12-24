<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Klientët: llogaria, të dhënat e biznesit dhe shablloni i kostove. */
class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Client::with('user:id,name,email,phone,is_active', 'priceTemplate:id,name')
            ->withCount('orders')->orderBy('business_name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $client = DB::transaction(function () use ($data) {
            $user = User::create([...$data['user'], 'role' => Role::Client]);

            return $user->client()->create($data['client']);
        });

        return response()->json($client, 201);
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $data = $this->validated($request, $client);

        DB::transaction(function () use ($client, $data) {
            $client->user->update($data['user']);
            $client->update($data['client']);
        });

        return response()->json($client);
    }

    private function validated(Request $request, ?Client $client = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($client?->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$client ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['required', 'boolean'],
            'business_name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:200'],
            'price_template_id' => ['required', 'exists:price_templates,id'],
        ]);

        $user = array_intersect_key($data, array_flip(['name', 'email', 'phone', 'password', 'is_active']));
        if (empty($user['password'])) {
            unset($user['password']); // fusha bosh nuk e ndryshon fjalëkalimin
        }

        return ['user' => $user, 'client' => array_intersect_key($data, array_flip(['business_name', 'city', 'address', 'price_template_id']))];
    }
}
