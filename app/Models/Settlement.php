<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use RecordsHistory;

    protected $fillable = [
        'client_id', 'status', 'delivered_count', 'returned_count', 'cod_total',
        'delivery_total', 'return_total', 'net_amount', 'client_note', 'payment_method',
        'staff_note', 'requested_by', 'processed_by', 'processed_at',
    ];

    protected $attributes = ['status' => 'pending'];

    protected $casts = [
        'cod_total' => 'decimal:2', 'delivery_total' => 'decimal:2',
        'return_total' => 'decimal:2', 'net_amount' => 'decimal:2', 'processed_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
