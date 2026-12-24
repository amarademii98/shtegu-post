<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use RecordsHistory;

    protected $fillable = ['user_id', 'price_template_id', 'business_name', 'city', 'address'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function priceTemplate(): BelongsTo
    {
        return $this->belongsTo(PriceTemplate::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
