<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashHandover extends Model
{
    use RecordsHistory;

    protected $fillable = ['courier_id', 'received_by', 'orders_count', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
