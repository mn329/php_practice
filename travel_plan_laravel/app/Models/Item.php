<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 日程の 1 件（何日目の何時にどこへ行くか）
 */
#[Fillable(['day', 'time', 'place', 'memo', 'cost', 'sort_order', 'lat', 'lng'])]
class Item extends Model
{
    protected function casts(): array
    {
        return [
            'day'        => 'integer',
            'cost'       => 'integer',
            'sort_order' => 'integer',
            'lat'        => 'float',
            'lng'        => 'float',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * 地図にピンを立てられるか
     */
    public function hasPoint(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }
}
