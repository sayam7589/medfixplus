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
use DB;


class DashboardController extends Controller
{
    public function index()
    {
        $repairs = DB::table('medfix')
            ->selectRaw('MONTH(medfix_date) AS month, YEAR(medfix_date) AS year, COUNT(*) AS total_repairs')
            ->selectRaw('SUM(CASE WHEN medfix_status = 1 THEN 1 ELSE 0 END) AS successful_repairs')
            ->where('medfix_date', '>=', \Carbon\Carbon::now()->subMonths(7))
            ->groupBy(DB::raw('YEAR(medfix_date), MONTH(medfix_date)'))
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();
        $repairs->transform(function ($item) {
            $item->month_thai = getThaiMonthAbbreviation($item->month);
            return $item;
        });

        
        $repairs_2 = DB::table('medfix')
            ->join('department', 'medfix.medfix_user_org', '=', 'department.id')
            ->select('department.gong', DB::raw('COUNT(*) AS total_repairs'))
            ->selectRaw('SUM(CASE WHEN medfix_status = 1 THEN 1 ELSE 0 END) AS successful_repairs')
            ->whereYear('medfix_date', \Carbon\Carbon::now()->year) // ปีปัจจุบัน
            ->groupBy('department.gong')
            ->orderBy('total_repairs', 'desc')
            ->get();

        $totalRepairs = DB::table('medfix')
            ->whereYear('medfix_date', \Carbon\Carbon::now()->year) // ปีปัจจุบัน
            ->where('medfix_status', '=', 1)
            ->count();

        $repairsByIssue = DB::table('medfix')
            ->join('issue', 'medfix.issue_id', '=', 'issue.id')
            ->select('issue.issue_name', DB::raw('SUM(CASE WHEN medfix_status = 1 THEN 1 ELSE 0 END) AS successful_repairs'))
            ->selectRaw('ROUND((SUM(CASE WHEN medfix_status = 1 THEN 1 ELSE 0 END) / ?) * 100, 2) AS percentage', [$totalRepairs]) // คำนวณเปอร์เซ็นต์
            ->whereYear('medfix_date', \Carbon\Carbon::now()->year) // ปีปัจจุบัน
            ->groupBy('issue.issue_name')
            ->orderBy('successful_repairs', 'desc')
            ->get();
        //dd($repairsByIssue);
        $medfix_count = Medfix::count();
        $inventory_count = Inventory::count();
        $project_count = Project::count();
        $user_count = User::count();
        $user = Auth::user();


         $gongs = Department::query()
            ->whereNotNull('gong')
            ->where('gong', '<>', '')
            ->select('gong')
            ->groupBy('gong')
            ->orderBy('gong')
            ->pluck('gong');


        return view('dashboard', compact('user', 'medfix_count', 'gongs', 'inventory_count', 'project_count', 'user_count', 'user', 'repairs', 'repairs_2', 'repairsByIssue'));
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

    $startMonth = $request->input('start_month');
    $startYear  = $request->input('start_year');
    $endMonth   = $request->input('end_month');
    $endYear    = $request->input('end_year');

    // แปลงเป็นวันที่เต็ม
    $startDate = \Carbon\Carbon::createFromDate($startYear, $startMonth, 1)->startOfMonth();
    $endDate   = \Carbon\Carbon::createFromDate($endYear, $endMonth, 1)->endOfMonth();

    $repairs = DB::table('medfix')
        ->selectRaw('MONTH(medfix_date) as month, YEAR(medfix_date) as year, COUNT(*) as total_repairs')
        ->whereBetween('medfix_date', [$startDate, $endDate])
        ->groupBy(DB::raw('YEAR(medfix_date), MONTH(medfix_date)'))
        ->orderBy('year')->orderBy('month')
        ->get()
        ->map(function ($item) {
            $item->month_thai = getThaiMonthAbbreviation($item->month);
            return $item;
        }); 

    return response()->json([
        'labels' => $repairs->pluck('month_thai'),
        'data'   => $repairs->pluck('total_repairs'),
    ]);
}


     // เมธอดใหม่: คืนค่าจำนวน inv_type รวมทุกหน่วยภายใต้ gong ที่เลือก
    /**
     * AJAX: จำนวนครุภัณฑ์แยกตามกอง (gong) และประเภท (GET /charts/inventory-by-org-type)
     * เดิม route นี้ชี้ไป method ที่ไม่มีอยู่ → error 500
     * ส่งกลับ { labels: [กอง...], datasets: [{ label: ประเภท, data: [...] }] } สำหรับกราฟแท่งซ้อน
     */
    public function inventoryByOrgType(Request $request)
    {
        $rows = DB::table('inventory as i')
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

    $base = DB::table('inventory as i')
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
