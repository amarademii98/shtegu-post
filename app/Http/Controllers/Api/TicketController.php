<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Kërkesat e klientëve te support-i. */
class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(Ticket::with('client:id,business_name', 'order:id,code')->withCount('messages')
            ->when($user->isClient(), fn ($q) => $q->where('client_id', $user->client->id))
            ->latest('updated_at')->paginate(15));
    }

    public function show(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);

        return response()->json($ticket->load('client:id,business_name', 'order:id,code', 'messages.user:id,name,role'));
    }

    public function store(Request $request): JsonResponse
    {
        $client = $request->user()->client;
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'order_code' => ['nullable', 'string'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $order = null;
        if (! empty($data['order_code'])) {
            $order = $client->orders()->where('code', $data['order_code'])->first()
                ?? throw ValidationException::withMessages(['order_code' => 'Nuk ke porosi me këtë kod.']);
        }

        $ticket = DB::transaction(function () use ($client, $order, $data, $request) {
            $ticket = Ticket::create(['client_id' => $client->id, 'order_id' => $order?->id, 'subject' => $data['subject']]);
            $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

            return $ticket;
        });

        return response()->json($ticket, 201);
    }

    public function reply(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicket($request, $ticket);
        abort_if($ticket->status === 'closed', 422, 'Kërkesa është mbyllur. Hap një të re.');
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $ticket->update(['status' => $request->user()->isClient() ? 'open' : 'answered']);

        return response()->json($message, 201);
    }

    public function close(Ticket $ticket): JsonResponse
    {
        $ticket->update(['status' => 'closed']);

        return response()->json($ticket);
    }

    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        $user = $request->user();
        abort_if($user->isClient() && $ticket->client_id !== $user->client->id, 404);
    }
}
