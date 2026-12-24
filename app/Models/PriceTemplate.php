<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceTemplate extends Model
{
    use RecordsHistory;

    protected $fillable = ['name', 'description', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(PriceTemplateItem::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
