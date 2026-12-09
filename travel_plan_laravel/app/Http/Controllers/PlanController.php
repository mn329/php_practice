<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\Geocoder;
use App\Services\NearbySpots;
use App\Services\PackingAdvisor;
use App\Services\RouteOptimizer;
use App\Services\Weather;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function create()
    {
        return view('plans.form', ['plan' => new Plan([
            'start_date' => today()->addDays(7),
            'end_date'   => today()->addDays(8),
        ])]);
    }

    /**
     * 作成（POST）→ 詳細ページへリダイレクト（PRG）
     */
    public function store(Request $request)
    {
        $plan = $request->user()->plans()->make();
        $this->save($request, $plan);

        return redirect()->route('plans.show', $plan)->with('success', 'プランを作成しました！日程を追加しましょう。');
    }

    public function edit(Plan $plan)
    {
        return view('plans.form', compact('plan'));
    }

    /**
     * 更新（PUT）→ 詳細ページへリダイレクト
     */
    public function update(Request $request, Plan $plan)
    {
        $this->save($request, $plan);

        return redirect()->route('plans.show', $plan)->with('success', 'プランを更新しました。');
    }

    /**
     * 削除（DELETE）。日程・持ち物は外部キーの cascadeOnDelete で一緒に消える
     */
    public function destroy(Plan $plan)
    {
        $plan->delete();
        if ($plan->cover_image) {
            Storage::disk('uploads')->delete($plan->cover_image);
        }

        return redirect()->route('home')->with('success', "「{$plan->title}」を削除しました。");
    }

    /**
     * プランの詳細（日程・地図・予算・天気・持ち物）
     */
    public function show(Plan $plan, Weather $weatherApi, PackingAdvisor $advisor)
    {
        $itemsByDay = $plan->items->groupBy('day');
        $checklist  = $plan->checklistItems;
        $location   = $plan->location(); // 天気・地図・おすすめスポットの基準
        $weather    = $location
            ? $weatherApi->forecast($location['lat'], $location['lng'])
            : ['error' => "「{$plan->destination}」の場所が見つかりませんでした。編集画面の地図で位置を指定すると、天気と地図が表示されます。"];

        // 予算
        $totalCost = $plan->items->sum('cost');
        $budget    = $plan->budget;
        $remaining = $budget - $totalCost;
        $usedRate  = $budget > 0 ? min(100, (int) round($totalCost / $budget * 100)) : 0;

        // 1 日ごとの移動距離（直線）と、地図のピンを立てられる予定の数
        $dayDistance = [];
        $dayPoints = [];
        foreach ($itemsByDay as $day => $items) {
            $dayDistance[$day] = RouteOptimizer::totalDistance($items->all());
            $dayPoints[$day] = $items->filter->hasPoint()->count();
        }

        // 持ち物のおすすめ
        $packing = $advisor->suggest(
            ['start_date' => $plan->start_date->toDateString(), 'end_date' => $plan->end_date->toDateString()],
            $weather['days'] ?? [],
            $location['country'] ?? '',
            $itemsByDay->map->all()->all(),
            $checklist->toArray(),
        );

        // 日程とピンに同じ番号を付ける
        $numbers = [];
        $pins = [];
        foreach ($plan->items as $i => $item) {
            $numbers[$item->id] = $i + 1;
            if ($item->hasPoint()) {
                $pins[] = [
                    'no'    => $i + 1,
                    'day'   => $item->day,
                    'lat'   => $item->lat,
                    'lng'   => $item->lng,
                    'label' => "{$item->day}日目 " . ($item->time !== '' ? $item->time . ' ' : '') . $item->place,
                ];
            }
        }

        return view('plans.show', [
            'plan'        => $plan,
            'days'        => $plan->dayDates(),
            'itemsByDay'  => $itemsByDay,
            'checklist'   => $checklist,
            'doneCount'   => $checklist->where('is_done', true)->count(),
            'location'    => $location,
            'weather'     => $weather,
            'status'      => $plan->status(),
            'totalCost'   => $totalCost,
            'budget'      => $budget,
            'remaining'   => $remaining,
            'usedRate'    => $usedRate,
            'dayDistance' => $dayDistance,
            'dayPoints'   => $dayPoints,
            'packing'     => $packing,
            'numbers'     => $numbers,
            'pins'        => $pins,
            'categories'  => NearbySpots::CATEGORIES,
        ]);
    }

    /**
     * 作成・更新の共通処理（バリデーション → 画像 → 座標 → 保存）
     */
    private function save(Request $request, Plan $plan): void
    {
        // エラーがあれば自動で元の画面へ戻り、入力値（old）とエラー（$errors）が表示される
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:50'],
            'destination' => ['required', 'string', 'max:30'],
            'start_date'  => ['required', 'date_format:Y-m-d'],
            'end_date'    => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'budget'      => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'memo'        => ['nullable', 'string', 'max:1000'],
            // 拡張子（mimes）・中身が画像か（image）・サイズ（max: KB 単位）をチェック
            'cover'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'lng'         => ['nullable', 'numeric', 'between:-180,180'],
            'country'     => ['nullable', 'regex:/^[A-Z]{2}$/'],
        ]);

        if (Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) > 30) {
            throw ValidationException::withMessages(['end_date' => '旅行期間は 31 日以内にしてください。']);
        }

        $old = $plan->exists ? $plan->only(['destination', 'dest_lat', 'dest_lng', 'dest_country']) : null;

        $plan->fill([
            'title'       => $data['title'],
            'destination' => $data['destination'],
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'budget'      => (int) ($data['budget'] ?? 0),
            'memo'        => $data['memo'] ?? '',
        ]);

        // 表紙画像：差し替え（推測されにくいランダムなファイル名で保存）・削除
        if ($request->hasFile('cover')) {
            $this->deleteCover($plan);
            $plan->cover_image = $request->file('cover')->store('', 'uploads');
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($plan);
            $plan->cover_image = null;
        }

        // 行き先の座標：候補や地図で選んだ位置 > 行き先が変わっていなければ今の位置 > 地名から調べる
        if (isset($data['lat'], $data['lng'])) {
            $plan->fill(['dest_lat' => $data['lat'], 'dest_lng' => $data['lng'], 'dest_country' => $data['country'] ?? '']);
        } elseif ($old && $old['destination'] === $plan->destination && $old['dest_lat'] !== null) {
            // そのまま
        } else {
            $geo = app(Geocoder::class)->locate($plan->destination);
            $plan->fill(['dest_lat' => $geo['lat'] ?? null, 'dest_lng' => $geo['lng'] ?? null, 'dest_country' => $geo['country'] ?? '']);
            if ($geo === null) {
                session()->flash('error', '行き先の場所が見つかりませんでした。編集画面の地図をクリックすると位置を指定できます。');
            }
        }

        $plan->save();
    }

    private function deleteCover(Plan $plan): void
    {
        if ($plan->cover_image) {
            Storage::disk('uploads')->delete($plan->cover_image);
        }
    }
}
