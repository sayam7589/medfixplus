<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Medfix;
use App\Models\Prefix;
use App\Models\PersonalHasInv;
Use Alert;
use App\Models\Department;
use App\Models\Inventory;
use App\Models\Project;
use App\Models\User;
use App\Support\UnitScope;
use DB;


class DashboardController extends Controller
{
    /** ช่วงสูงสุดที่กราฟสถิติการซ่อมยอมให้เลือก (เดือน) */
    public const REPAIR_RANGE_MAX_MONTHS = 60;

    public function index()
    {
        $now = \Carbon\Carbon::now();
        // admin เห็นเฉพาะหน่วยตัวเอง · superadmin เห็นทั้งหมด (null)
        $scopeIds = UnitScope::departmentIds();

        // กราฟสถิติการซ่อม: ค่าเริ่มต้น 12 เดือนล่าสุด (รวมเดือนนี้) — ช่องเลือกบนหน้าจอตั้งตามช่วงนี้ด้วย
        $repairEnd   = $now->copy()->startOfMonth();
        $repairStart = $repairEnd->copy()->subMonths(11);
        $repairSeries = $this->repairSeries($repairStart, $repairEnd->copy()->endOfMonth(), $scopeIds);
        $repairRange = [
            'start_month' => $repairStart->month, 'start_year' => $repairStart->year,
            'end_month'   => $repairEnd->month,   'end_year'   => $repairEnd->year,
        ];

        $repairs_2 = UnitScope::applyToRepairs(DB::table('medfix'), $scopeIds)
            ->join('department', 'medfix.medfix_user_org', '=', 'department.id')
            ->select('department.gong', DB::raw('COUNT(*) AS total_repairs'))
            ->selectRaw('SUM(CASE WHEN medfix_status = 1 THEN 1 ELSE 0 END) AS successful_repairs')
            ->whereYear('medfix_date', $now->year) // ปีปัจจุบัน
            ->groupBy('department.gong')
            ->orderBy('total_repairs', 'desc')
            ->get();

        // ปัญหาที่พบบ่อย: นับงานที่ช่างตรวจแล้ว (สถานะ ≠ 0) ของปีนี้
        // งานที่ยัง "อยู่ระหว่างดำเนินการ" ยังไม่มีปัญหาจริง (ระบบใส่ค่าเริ่มต้นไว้) จึงไม่นับ
        // เดิม: นับเฉพาะซ่อมสำเร็จ แต่แสดงทุกปัญหาแม้ได้ 0 ครั้ง และ % หารด้วย 0 ได้ NULL
        $repairsByIssue = UnitScope::applyToRepairs(DB::table('medfix'), $scopeIds)
            ->leftJoin('issue', 'medfix.issue_id', '=', 'issue.id')
            ->selectRaw("COALESCE(issue.issue_name, 'ไม่ระบุ') AS issue_name, COUNT(*) AS successful_repairs")
            ->whereYear('medfix_date', $now->year)
            ->where('medfix_status', '<>', 0)
            ->groupBy(DB::raw("COALESCE(issue.issue_name, 'ไม่ระบุ')"))
            ->orderByDesc('successful_repairs')
            ->orderBy('issue_name')
            ->get();
        $issueTotal = (int) $repairsByIssue->sum('successful_repairs');
        $repairsByIssue->transform(function ($row) use ($issueTotal) {
            $row->successful_repairs = (int) $row->successful_repairs;
            $row->percentage = $issueTotal > 0 ? round($row->successful_repairs / $issueTotal * 100, 1) : 0;
            return $row;
        });
        $issueYearBe = $now->year + 543;

        // KPI ตามขอบเขตหน่วย
        $isAll = $scopeIds === null;
        $medfix_count = UnitScope::applyToRepairs(DB::table('medfix'), $scopeIds)->count();
        $inventory_count = UnitScope::apply(DB::table('inventory'), 'rec_organize', $scopeIds)->count();
        // โครงการ: admin นับเฉพาะโครงการที่หน่วยตัวเองมีครุภัณฑ์อยู่
        $project_count = $isAll
            ? Project::count()
            : DB::table('inventory')->whereIn('rec_organize', $scopeIds)->whereNotNull('project_id')->distinct()->count('project_id');
        // ผู้ใช้: admin นับคนที่มี role เป็นหน่วยของตัวเอง
        $user_count = $isAll
            ? User::count()
            : User::whereHas('roles', fn ($q) => $q->whereIn('name', Department::whereIn('id', $scopeIds)->pluck('short_name')))->count();
        $user = Auth::user();
        $scopeLabel = $isAll ? null : Department::whereIn('id', $scopeIds)->orderBy('short_name')->pluck('short_name')->implode(', ');

        $gongs = UnitScope::apply(Department::query(), 'id', $scopeIds)
            ->whereNotNull('gong')
            ->where('gong', '<>', '')
            ->select('gong')
            ->groupBy('gong')
            ->orderBy('gong')
            ->pluck('gong');

        return view('dashboard', compact(
            'user', 'medfix_count', 'gongs', 'inventory_count', 'project_count', 'user_count',
            'repairSeries', 'repairRange', 'repairs_2', 'repairsByIssue', 'issueTotal', 'issueYearBe',
            'isAll', 'scopeLabel'
        ));
    }

    /**
     * จำนวนแจ้งซ่อมรายเดือน (ทุกสถานะ) ในช่วงที่กำหนด — เติม 0 ให้เดือนที่ไม่มีงาน
     * label เป็น "ส.ค. 69" (ปี พ.ศ. 2 หลัก) กันสับสนเมื่อช่วงข้ามปี
     *
     * @return array{labels: string[], data: int[], total: int}
     */
    private function repairSeries(\Carbon\Carbon $start, \Carbon\Carbon $end, ?array $scopeIds): array
    {
        $counts = UnitScope::applyToRepairs(DB::table('medfix'), $scopeIds)
            ->selectRaw('YEAR(medfix_date) AS y, MONTH(medfix_date) AS m, COUNT(*) AS total_repairs')
            ->whereBetween('medfix_date', [$start, $end])
            ->groupBy(DB::raw('YEAR(medfix_date), MONTH(medfix_date)'))
            ->get()
            ->mapWithKeys(fn ($r) => [sprintf('%04d-%02d', $r->y, $r->m) => (int) $r->total_repairs]);

        $labels = [];
        $data = [];
        for ($cur = $start->copy()->startOfMonth(); $cur->lte($end); $cur->addMonth()) {
            $labels[] = getThaiMonthAbbreviation($cur->month) . ' ' . substr((string) ($cur->year + 543), -2);
            $data[] = $counts[$cur->format('Y-m')] ?? 0;
        }

        return ['labels' => $labels, 'data' => $data, 'total' => array_sum($data)];
    }

    public function filterRepairs(Request $request)
    {
        // validate กัน input ผิดรูปแบบทำให้ Carbon throw → 500
        $request->validate([
            'start_month' => 'required|integer|between:1,12',
            'start_year'  => 'required|integer|min:1900|max:2600',
            'end_month'   => 'required|integer|between:1,12',
            'end_year'    => 'required|integer|min:1900|max:2600',
        ]);

        $startDate = \Carbon\Carbon::createFromDate((int) $request->input('start_year'), (int) $request->input('start_month'), 1)->startOfMonth();
        $endDate   = \Carbon\Carbon::createFromDate((int) $request->input('end_year'), (int) $request->input('end_month'), 1)->endOfMonth();

        // เดิม: เลือกช่วงกลับด้านได้ → กราฟว่างเปล่าเงียบ ๆ
        if ($startDate->gt($endDate)) {
            return response()->json(['message' => 'เดือนเริ่มต้นต้องไม่อยู่หลังเดือนสิ้นสุด'], 422);
        }
        $months = ($endDate->year - $startDate->year) * 12 + ($endDate->month - $startDate->month) + 1;
        if ($months > self::REPAIR_RANGE_MAX_MONTHS) {
            return response()->json(['message' => 'เลือกช่วงได้ไม่เกิน ' . self::REPAIR_RANGE_MAX_MONTHS . ' เดือน'], 422);
        }

        return response()->json($this->repairSeries($startDate, $endDate, UnitScope::departmentIds()));
    }


     // เมธอดใหม่: คืนค่าจำนวน inv_type รวมทุกหน่วยภายใต้ gong ที่เลือก
    /**
     * AJAX: จำนวนครุภัณฑ์แยกตามกอง (gong) และประเภท (GET /charts/inventory-by-org-type)
     * เดิม route นี้ชี้ไป method ที่ไม่มีอยู่ → error 500
     * ส่งกลับ { labels: [กอง...], datasets: [{ label: ประเภท, data: [...] }] } สำหรับกราฟแท่งซ้อน
     */
    public function inventoryByOrgType(Request $request)
    {
        $rows = UnitScope::apply(DB::table('inventory as i'), 'd.id', UnitScope::departmentIds())
            ->join('department as d', 'i.rec_organize', '=', 'd.id')
            ->leftJoin('inventory_type as it', 'i.inv_type', '=', 'it.id')
            ->whereNotNull('d.gong')
            ->where('d.gong', '<>', '')
            ->groupBy('d.gong', 'it.type_name')
            ->select('d.gong', 'it.type_name', DB::raw('COUNT(*) AS total'))
            ->orderBy('d.gong')
            ->get();

        $labels = $rows->pluck('gong')->unique()->values();
        $datasets = $rows->groupBy(fn ($r) => $r->type_name ?? 'ไม่ระบุประเภท')
            ->map(fn ($byType, $type) => [
                'label' => $type,
                'data'  => $labels->map(fn ($g) => (int) ($byType->firstWhere('gong', $g)->total ?? 0))->values(),
            ])->values();

        return response()->json([
            'labels'   => $labels,
            'datasets' => $datasets,
        ]);
    }

 public function invTypeCounts(Request $request)
{
    $gong = $request->query('gong');
    $group = (string) $request->query('group', 'all'); // all | 1 | 2 | 3 | 0 (ยังไม่จัดกลุ่ม)

    if (!$gong) {
        return response()->json(['mode' => 'groups', 'labels' => [], 'full' => [], 'keys' => [], 'data' => []]);
    }

    // admin: นับเฉพาะหน่วยตัวเอง แม้จะส่งชื่อกองอื่นมาก็ได้ 0
    $base = UnitScope::apply(DB::table('inventory as i'), 'd.id', UnitScope::departmentIds())
        ->join('department as d', 'i.rec_organize', '=', 'd.id')
        ->leftJoin('inventory_type as it', 'i.inv_type', '=', 'it.id')
        ->where('d.gong', $gong);

    // ภาพรวม: จำนวนต่อกลุ่ม (คลิกแท่งเพื่อเจาะดูประเภทในกลุ่ม)
    if (!in_array($group, ['0', '1', '2', '3'], true)) {
        $counts = (clone $base)
            ->selectRaw('COALESCE(it.type_group, 0) AS g, COUNT(*) AS total')
            ->groupBy(DB::raw('COALESCE(it.type_group, 0)'))
            ->pluck('total', 'g');
        $rows = collect([1, 2, 3, 0])
            ->map(fn ($g) => ['key' => $g, 'label' => \App\Support\InventoryTypeCatalog::groupLabel($g ?: null), 'total' => (int) ($counts[$g] ?? 0)])
            ->filter(fn ($r) => $r['total'] > 0 || $r['key'] !== 0)
            ->values();

        return response()->json([
            'mode' => 'groups',
            'labels' => $rows->pluck('label'),
            'full' => $rows->pluck('label'),
            'keys' => $rows->pluck('key'),
            'data' => $rows->pluck('total'),
        ]);
    }

    $q = (clone $base);
    $group === '0' ? $q->whereNull('it.type_group') : $q->where('it.type_group', (int) $group);

    if ($group === '3') {
        // กลุ่ม "อื่นๆ" แยกตามข้อความที่ระบุเอง (เช่น Monitor, Camera)
        $rows = $q->selectRaw("COALESCE(NULLIF(i.inv_type_other, ''), 'ไม่ระบุ') AS label, COUNT(*) AS total")
            ->groupBy(DB::raw("COALESCE(NULLIF(i.inv_type_other, ''), 'ไม่ระบุ')"))
            ->orderByDesc('total')->get()
            ->map(fn ($r) => ['short' => $r->label, 'full' => 'อื่นๆ: ' . $r->label, 'total' => (int) $r->total]);
    } else {
        $rows = $q->selectRaw('COALESCE(it.type_name, CAST(i.inv_type AS CHAR)) AS label, COUNT(*) AS total')
            ->groupBy('i.inv_type', 'it.type_name')
            ->orderByDesc('total')->get()
            ->map(fn ($r) => ['short' => \App\Support\InventoryTypeCatalog::shortName($r->label), 'full' => $r->label, 'total' => (int) $r->total]);
    }

    return response()->json([
        'mode' => 'types',
        'labels' => $rows->pluck('short'),
        'full' => $rows->pluck('full'),
        'keys' => [],
        'data' => $rows->pluck('total'),
    ]);
}

}
