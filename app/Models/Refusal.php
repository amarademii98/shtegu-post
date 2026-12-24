<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refusal extends Model
{
    use RecordsHistory;

    public const REASONS = [
        'refused' => 'Marrësi e refuzoi',
        'no_answer' => 'Nuk përgjigjet në telefon',
        'wrong_address' => 'Adresa e gabuar',
        'wrong_size' => 'Madhësia ose artikulli i gabuar',
        'damaged' => 'Pako e dëmtuar',
        'no_money' => 'Marrësi nuk kishte para',
    ];

    /** Fazat: te korrieri, në depo pa vendim, gati për kthim te klienti. */
    public const STAGES = ['courier', 'depot', 'return'];

    protected $fillable = [
        'order_id', 'courier_id', 'reason', 'note',
        'decision', 'decision_note', 'processed_by', 'processed_at',
        'received_by', 'received_at',
    ];

    protected $attributes = ['decision' => 'pending'];

    protected $casts = ['processed_at' => 'datetime', 'received_at' => 'datetime'];

    protected $appends = ['reason_label'];

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    public function scopeInStage(Builder $query, string $stage): Builder
    {
        return match ($stage) {
            'courier' => $query->where('decision', 'pending')->whereNull('received_at'),
            'depot' => $query->where('decision', 'pending')->whereNotNull('received_at'),
            'return' => $query->where('decision', 'return')
                ->whereHas('order', fn ($order) => $order->where('status', OrderStatus::ReturnReady)),
        };
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
