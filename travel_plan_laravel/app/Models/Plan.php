<?php

namespace App\Models;

use App\Services\Geocoder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 旅行プラン
 */
#[Fillable([
    'title', 'destination', 'dest_lat', 'dest_lng', 'dest_country',
    'start_date', 'end_date', 'budget', 'memo', 'cover_image',
])]
class Plan extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'budget'     => 'integer',
            'dest_lat'   => 'float',
            'dest_lng'   => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 日程（日 → その日の中の順番 の順）
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->orderBy('day')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * 持ち物（チェック済みは下へ）
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('is_done')->orderBy('id');
    }

    /**
     * タイトル・行き先・メモのキーワード検索（GET の ?q= で使う）
     */
    public function scopeSearch(Builder $query, string $keyword): void
    {
        if ($keyword === '') {
            return;
        }
        $query->where(function (Builder $q) use ($keyword) {
            $like = '%' . $keyword . '%';
            $q->where('title', 'like', $like)
                ->orWhere('destination', 'like', $like)
                ->orWhere('memo', 'like', $like);
        });
    }

    /**
     * 何泊か
     */
    public function nights(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date);
    }

    /**
     * 何日目 => 日付 の対応表 [1 => Carbon, 2 => Carbon, ...]
     */
    public function dayDates(): array
    {
        $days = [];
        for ($d = 1; $d <= $this->nights() + 1; $d++) {
            $days[$d] = $this->start_date->copy()->addDays($d - 1);
        }
        return $days;
    }

    /**
     * 「2泊3日」の形式
     */
    public function lengthLabel(): string
    {
        $nights = $this->nights();
        return $nights === 0 ? '日帰り' : "{$nights}泊" . ($nights + 1) . '日';
    }

    /**
     * 旅行の状態 ['class' => CSS 用, 'label' => 表示文字列]
     */
    public function status(): array
    {
        $today = Carbon::today();
        if ($today->lt($this->start_date)) {
            $days = (int) $today->diffInDays($this->start_date);
            return ['class' => 'upcoming', 'label' => $days === 1 ? '明日出発！' : "出発まであと {$days} 日"];
        }
        if ($today->lte($this->end_date)) {
            return ['class' => 'ongoing', 'label' => '旅行中'];
        }
        return ['class' => 'done', 'label' => '思い出 (' . $this->end_date->locale('ja')->diffForHumans() . ')'];
    }

    /**
     * 表紙画像の URL（無ければ null）
     */
    public function coverUrl(): ?string
    {
        // asset() を使うと、MAMP でサブフォルダに置いた場合も正しい URL になる
        return $this->cover_image ? asset('uploads/' . $this->cover_image) : null;
    }

    /**
     * 行き先の座標 ['lat', 'lng', 'country']（見つからなければ null）
     * 座標が未保存なら地名から調べて保存する
     */
    public function location(): ?array
    {
        if ($this->dest_lat === null) {
            $geo = app(Geocoder::class)->locate($this->destination);
            if ($geo === null) {
                return null;
            }
            $this->update(['dest_lat' => $geo['lat'], 'dest_lng' => $geo['lng'], 'dest_country' => $geo['country']]);
        }
        return ['lat' => $this->dest_lat, 'lng' => $this->dest_lng, 'country' => $this->dest_country];
    }
}
