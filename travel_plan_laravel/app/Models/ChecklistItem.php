<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 持ち物チェックリストの 1 件
 */
#[Fillable(['label', 'is_done'])]
class ChecklistItem extends Model
{
    protected function casts(): array
    {
        return ['is_done' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
