<?php

namespace App\Models\Concerns;

use App\Models\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Ruan automatikisht çdo krijim, ndryshim dhe fshirje në tabelën "audits".
 * Mjafton që modeli ta përdorë këtë trait: `use RecordsHistory;`
 */
trait RecordsHistory
{
    protected static function bootRecordsHistory(): void
    {
        static::created(fn ($model) => $model->recordHistory('created', [], $model->getAttributes()));

        static::updated(function ($model) {
            $new = $model->getChanges();
            $old = array_intersect_key($model->getRawOriginal(), $new);
            $model->recordHistory('updated', $old, $new);
        });

        static::deleted(fn ($model) => $model->recordHistory('deleted', $model->getRawOriginal(), []));
    }

    private function recordHistory(string $action, array $old, array $new): void
    {
        // Fjalëkalimi nuk shkruhet asnjëherë në historik, as si hash
        $hidden = ['password', 'remember_token', 'created_at', 'updated_at'];
        $old = Arr::except($old, $hidden);
        $new = Arr::except($new, $hidden);

        if ($action === 'updated' && $new === []) {
            return;
        }

        Audit::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity' => class_basename($this),
            'entity_id' => $this->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip' => request()->ip(),
        ]);
    }
}
