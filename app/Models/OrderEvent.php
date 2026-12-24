<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderEvent extends Model
{
    protected $fillable = ['order_id', 'user_id', 'status', 'note'];

    protected $casts = ['status' => OrderStatus::class];

    protected $appends = ['status_label'];

    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
