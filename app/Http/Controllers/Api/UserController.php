<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stafi i kompanisë. Përdoruesit çaktivizohen, nuk fshihen, që historiku të mbetet i plotë. */
class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::where('role', '!=', Role::Client)->orderBy('name')->get()
            ->map(fn (User $user) => [...$user->toArray(), 'role_label' => $user->role->label()]));
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(User::create($this->validated($request)), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_if($user->isClient(), 404);
        $data = $this->validated($request, $user);

        abort_if($user->is($request->user()) && (! $data['is_active'] || $data['role'] !== $user->role->value), 422,
            'Nuk mund ta çaktivizosh llogarinë tënde ose t\'ia ndryshosh rolin.');

        $user->update($data);

        return response()->json($user);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return response()->json(['message' => 'Fjalëkalimi u ndryshua.']);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::enum(Role::class)->except(Role::Client)],
            'is_active' => ['required', 'boolean'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
