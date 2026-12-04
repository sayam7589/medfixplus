<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Inventory_type;
use App\Support\InventoryTypeCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * จัดกลุ่มครุภัณฑ์ที่ยังใช้ "ประเภทเดิม" (Desktop/Labtop/Printer/...) เข้า 3 กลุ่มใหม่ — superadmin เท่านั้น
 * ระบบเสนอจากชื่อประเภทเดิม + รุ่น CPU (InventoryTypeCatalog::suggest) แล้วให้ superadmin ติ๊กยืนยันทีละกลุ่ม
 * รายการที่เดาไม่ได้ (เช่น Printer, CPU ว่าง) ไม่ถูกแตะ ให้ admin หน่วยแก้เองในหน้าแก้ไข
 */
class InventoryTypeRegroupController extends Controller
{
    public function index()
    {
        $plan = $this->buildPlan();
        $legacyTotal = $plan->sum('count') + $this->manualCount();
        $manual = $this->manualBreakdown();

        return view('inventory_types.regroup', compact('plan', 'manual', 'legacyTotal'));
    }

    public function apply(Request $request)
    {
        $validated = $request->validate([
            'keys'   => 'required|array|min:1',
            'keys.*' => 'string|max:200',
        ], [
            'keys.required' => 'กรุณาเลือกอย่างน้อย 1 กลุ่มที่จะย้าย',
        ]);

        // คำนวณใหม่ฝั่ง server ทุกครั้ง — ค่าจากฟอร์มใช้แค่เลือกว่ากลุ่มไหน ไม่ใช้กำหนดประเภทปลายทาง
        $plan = $this->buildPlan()->keyBy('key');
        $chosen = collect($validated['keys'])->unique()->filter(fn ($k) => $plan->has($k));

        $moved = 0;
        DB::transaction(function () use ($chosen, $plan, &$moved) {
            foreach ($chosen as $key) {
                $row = $plan[$key];
                foreach (array_chunk($row['ids'], 500) as $ids) {
                    $moved += Inventory::whereIn('id', $ids)
                        ->where('inv_type', $row['from_id']) // กันกรณีมีคนแก้ระหว่างดูหน้า preview
                        ->update(['inv_type' => $row['to_id'], 'inv_type_other' => $row['other']]);
                }
            }
        });

        Log::info('inventory.type_regroup', [
            'user_id' => Auth::id(),
            'groups'  => $chosen->values()->all(),
            'moved'   => $moved,
        ]);

        toast("ย้ายประเภทแล้ว {$moved} รายการ", 'success');

        return redirect()->route('inventory_types.regroup');
    }

    /** @return Collection<int, array{key:string,from_id:int,from:string,to_id:int,to:string,other:?string,reason:string,count:int,ids:int[]}> */
    private function buildPlan(): Collection
    {
        $legacy = Inventory_type::where('is_active', false)->get()->keyBy('id');
        $targets = Inventory_type::where('is_active', true)->pluck('id', 'type_name');
        $plan = [];

        Inventory::whereIn('inv_type', $legacy->keys())
            ->orderBy('id')
            ->get(['id', 'inv_type', 'inv_cpu'])
            ->each(function ($inv) use ($legacy, $targets, &$plan) {
                $from = $legacy[$inv->inv_type];
                $s = InventoryTypeCatalog::suggest($from->type_name, $inv->inv_cpu);
                if (!$s || !isset($targets[$s['type']])) {
                    return;
                }
                $key = $from->id . '|' . $targets[$s['type']] . '|' . ($s['other'] ?? '');
                $plan[$key] ??= [
                    'key' => $key, 'from_id' => $from->id, 'from' => $from->type_name,
                    'to_id' => $targets[$s['type']], 'to' => $s['type'], 'other' => $s['other'],
                    'reason' => $s['reason'], 'count' => 0, 'ids' => [],
                ];
                $plan[$key]['count']++;
                $plan[$key]['ids'][] = $inv->id;
            });

        return collect(array_values($plan))->sortBy(['from_id', 'to_id'])->values();
    }

    /** รายการประเภทเดิมที่ระบบเดาไม่ได้ แยกตามประเภทเดิม */
    private function manualBreakdown(): Collection
    {
        $legacy = Inventory_type::where('is_active', false)->get()->keyBy('id');

        return Inventory::whereIn('inv_type', $legacy->keys())
            ->get(['id', 'inv_type', 'inv_cpu'])
            ->filter(fn ($inv) => InventoryTypeCatalog::suggest($legacy[$inv->inv_type]->type_name, $inv->inv_cpu) === null)
            ->groupBy('inv_type')
            ->map(fn ($rows, $typeId) => [
                'from'  => $legacy[$typeId]->type_name,
                'count' => $rows->count(),
                'ids'   => $rows->pluck('id')->take(30)->all(),
            ])
            ->values();
    }

    private function manualCount(): int
    {
        return (int) $this->manualBreakdown()->sum('count');
    }
}
