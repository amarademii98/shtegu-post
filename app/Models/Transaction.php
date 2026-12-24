<?php

namespace App\Models;

use App\Models\Concerns\RecordsHistory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use RecordsHistory, SoftDeletes;

    public const CATEGORIES = [
        'income' => ['Shërbim shtesë', 'Paketim', 'Kontratë biznesi', 'Tjetër hyrje'],
        'expense' => ['Paga', 'Karburant', 'Qira', 'Mirëmbajtje veturash', 'Material paketimi', 'Internet dhe telefon', 'Dëmshpërblim', 'Tjetër dalje'],
    ];

    protected $fillable = ['type', 'category', 'amount', 'date', 'description', 'user_id'];

    protected $casts = ['amount' => 'decimal:2', 'date' => 'date:Y-m-d'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
