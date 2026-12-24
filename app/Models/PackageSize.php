<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;

class PackageSize extends Model
{
    use RecordsHistory;

    protected $fillable = ['code', 'name', 'max_weight'];
}
