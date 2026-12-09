<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Plan;
use App\Services\PlaceLocator;
use App\Services\RouteOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
{
    /**
     * 予定を追加（POST）→ プランの画面へリダイレクト
     * 時刻があれば、その日の予定の中で時刻順になる位置に差し込む
     */
    public function store(Request $request, Plan $plan, PlaceLocator $locator)
    {
        $data = $request->validate([
            'day'   => ['required', 'integer', 'between:1,' . ($plan->nights() + 1)],
            'time'  => ['nullable', 'date_format:H:i'],
            'place' => ['required', 'string', 'max:50'],
            'memo'  => ['nullable', 'string', 'max:200'],
            'cost'  => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'lat'   => ['nullable', 'numeric', 'between:-90,90'],
            'lng'   => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $data['time'] ??= '';
        $data['memo'] ??= '';
        $data['cost'] = (int) ($data['cost'] ?? 0);

        // 地図のおすすめスポットから追加した場合は地図の位置へ戻る
        $back = route('plans.show', $plan) . ($request->input('return') === 'map' ? '#map' : '');

        // 地図用の緯度・経度：入力候補やおすすめスポットから選んだ座標 > 地名から調べる
        if (!isset($data['lat'], $data['lng'])) {
            $location = $locator->locate($data['place'], $plan->destination, $plan->location());
            $data['lat'] = $location['lat'] ?? null;
            $data['lng'] = $location['lng'] ?? null;
        }

        $created = DB::transaction(function () use ($plan, $data) {
            // 同じ予定が連続で送信された場合（Enter の連打など）は 1 件だけ登録する
            // トランザクション内で確認するので、同時に届いても 2 件目は 1 件目の登録後に確認される
            $duplicate = $plan->items()
                ->where(['day' => $data['day'], 'time' => $data['time'], 'place' => $data['place']])
                ->where('created_at', '>=', now()->subSeconds(10))
                ->exists();
            if ($duplicate) {
                return false;
            }

            $ids = $plan->items()->where('day', $data['day'])->pluck('time', 'id');
            $position = $ids->count();
            if ($data['time'] !== '') {
                // 自分より遅い時刻の最初の予定の位置
                $later = $ids->values()->search(fn ($t) => $t !== '' && $t > $data['time']);
                $position = $later === false ? $position : $later;
            }
            // 差し込む位置より後ろの予定を 1 つずつ後ろへずらす
            $order = $ids->keys()->all();
            array_splice($order, $position, 0, [0]); // 0 = これから追加する予定の場所
            $this->saveOrder($plan, $data['day'], array_filter($order)); // キー（並び順）は残したまま 0 を除く

            $plan->items()->create($data + ['sort_order' => $position]);
            return true;
        });
        if (!$created) {
            return redirect($back);
        }

        $message = "「{$data['place']}」を追加しました。" . ($data['lat'] === null ? '（地図上の場所は見つかりませんでした）' : '');
        return redirect($back)->with('success', $message);
    }

    /**
     * 予定を削除（DELETE）
     */
    public function destroy(Plan $plan, Item $item)
    {
        $item->delete();

        return redirect()->route('plans.show', $plan)->with('success', '予定を削除しました。');
    }

    /**
     * ドラッグ＆ドロップの並び替えを保存（JavaScript の fetch から POST され、JSON を返す）
     * days[日] = [予定 ID, ...] の形で受け取る
     */
    public function reorder(Request $request, Plan $plan)
    {
        $request->validate([
            'days'     => ['required', 'array'],
            'days.*'   => ['array'],
            'days.*.*' => ['integer'],
        ]);
        $days = $request->input('days');
        foreach (array_keys($days) as $day) {
            if ($day < 1 || $day > $plan->nights() + 1) {
                return response()->json(['ok' => false], 422);
            }
        }

        DB::transaction(function () use ($plan, $days) {
            foreach ($days as $day => $ids) {
                $this->saveOrder($plan, (int) $day, array_values($ids));
            }
        });

        return response()->json(['ok' => true]);
    }

    /**
     * 1 日の予定を移動距離が短い順に並び替える（POST）
     */
    public function optimize(Request $request, Plan $plan)
    {
        $day = $request->integer('day');
        $items  = $plan->items()->where('day', $day)->get()->all();
        $before = RouteOptimizer::totalDistance($items);

        $sorted = RouteOptimizer::optimize($items);
        $after  = RouteOptimizer::totalDistance($sorted);
        $this->saveOrder($plan, $day, array_map(fn (Item $item) => $item->id, $sorted));

        $message = $after + 0.05 < $before
            ? sprintf('%d日目を最短ルート順に並び替えました（約 %.1f km → %.1f km）。時刻は必要に応じて修正してください。', $day, $before, $after)
            : "{$day}日目はすでに効率のよい順番です。";
        return redirect()->route('plans.show', $plan)->with('success', $message);
    }

    /**
     * 並び順を保存する（$ids のキーが sort_order になる）
     * 他のプランの予定 ID が混ざっていても、plan_id で絞り込むので変更されない
     */
    private function saveOrder(Plan $plan, int $day, array $ids): void
    {
        foreach ($ids as $order => $id) {
            Item::where('plan_id', $plan->id)->whereKey($id)->update(['day' => $day, 'sort_order' => $order]);
        }
    }
}
