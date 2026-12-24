<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use RecordsHistory;

    protected $fillable = ['name'];
}
