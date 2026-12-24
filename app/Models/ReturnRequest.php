<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRequest extends Model
{
    use RecordsHistory;

    protected $fillable = [
        'client_id', 'status', 'orders_count', 'return_total', 'client_note',
        'staff_note', 'requested_by', 'processed_by', 'processed_at',
    ];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['return_total' => 'decimal:2', 'processed_at' => 'datetime'];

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
