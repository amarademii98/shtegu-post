<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Një pagesë e bërë te korrieri për pakot e dorëzuara. */
class CourierPayout extends Model
{
    use RecordsHistory;

    protected $fillable = ['courier_id', 'paid_by', 'orders_count', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
