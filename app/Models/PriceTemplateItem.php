<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;

class PriceTemplateItem extends Model
{
    use RecordsHistory;

    protected $fillable = ['price_template_id', 'package_size_id', 'zone_id', 'delivery_price', 'return_price'];

    protected $casts = ['delivery_price' => 'decimal:2', 'return_price' => 'decimal:2'];
}
