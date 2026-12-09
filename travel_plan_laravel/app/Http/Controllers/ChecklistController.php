<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Plan;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    private const PRESET = ['財布', 'スマートフォン', '充電器', '着替え', '歯ブラシ', '常備薬', '保険証'];

    /**
     * 持ち物を追加（POST）
     */
    public function store(Request $request, Plan $plan)
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:30']]);
        $plan->checklistItems()->create($data);

        return redirect()->route('plans.show', $plan);
    }

    /**
     * 定番の持ち物をまとめて追加（POST）
     */
    public function preset(Plan $plan)
    {
        foreach (self::PRESET as $label) {
            $plan->checklistItems()->create(['label' => $label]);
        }

        return redirect()->route('plans.show', $plan)->with('success', '定番の持ち物を追加しました。');
    }

    /**
     * チェックの ON / OFF を切り替える（PATCH）
     */
    public function toggle(Plan $plan, ChecklistItem $checklistItem)
    {
        $checklistItem->update(['is_done' => !$checklistItem->is_done]);

        return redirect()->route('plans.show', $plan);
    }

    /**
     * 削除（DELETE）
     */
    public function destroy(Plan $plan, ChecklistItem $checklistItem)
    {
        $checklistItem->delete();

        return redirect()->route('plans.show', $plan);
    }
}
