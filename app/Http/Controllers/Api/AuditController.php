<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Historiku është vetëm për lexim: nuk ka endpoint që e ndryshon ose e fshin. */
class AuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'entity' => ['nullable', 'string', 'max:60'],
            'entity_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
        ]);

        return response()->json(Audit::with('user:id,name')
            ->when($data['entity'] ?? null, fn ($q, $v) => $q->where('entity', $v))
            ->when($data['entity_id'] ?? null, fn ($q, $v) => $q->where('entity_id', $v))
            ->when($data['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->latest('id')->paginate(20));
    }
}
