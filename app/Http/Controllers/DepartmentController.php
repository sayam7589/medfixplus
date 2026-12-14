<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Inventory;
use App\Models\Project;
use App\Models\Inventory_brand;
use App\Models\Inventory_type;
use App\Models\Prefix;
use App\Models\Medfix;
use Illuminate\Support\Facades\DB;
Use Alert;
use App\Models\Issue;
use App\Models\Solving;
use Illuminate\Support\Facades\Auth;


class DepartmentController extends Controller
{


    public function search(Request $request)
    {

        $search = $request->input('query');

        // Query ข้อมูลจากตาราง department ทุกคอลัมน์ที่มีข้อมูลตรงกับ keyword
        $departments = Department::where('grom', 'like', "%{$search}%")
            ->orWhere('gong', 'like', "%{$search}%")
            ->orWhere('panag', 'like', "%{$search}%")
            ->orWhere('fay', 'like', "%{$search}%")
            ->orWhere('short_name', 'like', "%{$search}%")
            ->get(['id', 'grom', 'gong', 'panag', 'fay']); // ดึงข้อมูล 'id' มาด้วย

        return response()->json($departments);
    }

    public function create()
    {
        $departments = Department::all();
        $gongs = Department::select('gong')->distinct()->get();

        $title = '! WARNING !';
        $text = "คุณต้องการลบชื่อยี่ห้อนี้ใช่หรือไม่";
        confirmDelete($title, $text);

        // 2.11.0: การ์ดสรุป — กอง / หน่วยทั้งหมด / หน่วยที่มีสินทรัพย์ / หน่วยที่มีผู้ใช้
        $withAssets = Inventory::whereNotNull('rec_organize')->distinct()->pluck('rec_organize');
        // 2.11.1: นับเฉพาะสิทธิ์ของผู้ใช้ที่ไม่ใช่ superadmin (บน production superadmin ถือสิทธิ์ทุกหน่วย → เดิมได้ 206/206 ไม่มีความหมาย)
        $roleNames = \App\Models\User::with('roles')->get()
            ->reject(fn ($u) => $u->roles->contains('name', 'superadmin'))
            ->flatMap(fn ($u) => $u->roles->pluck('name'))->unique();
        $unitStats = [
            'gongs' => $departments->pluck('gong')->filter()->unique()->count(),
            'total' => $departments->count(),
            'with_assets' => $departments->whereIn('id', $withAssets)->count(),
            'with_users' => $departments->whereIn('short_name', $roleNames)->count(),
        ];
        return view('department.create', compact('departments','gongs','unitStats'));
    }

    public function store(Request $request)
    {

        $request->validate([
            'gong' => 'required|string|max:255',
            'panag' => 'nullable|string|max:255',
        ]);

        $department = Department::create([
            'grom' => 'พอ.',
            'gong' => $request->gong,
            'panag' => $request->panag,
        ]);

        toast('บันทึกข้อมูล เสร็จสิ้น!','success');
        return redirect()->route('department.create');
    }

    /**
     * Update the specified project in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Inventory  $project
     * @return \Illuminate\Http\Response
     */

    public function update(Request $request, $id)
    {
        $request->validate([
            'gong' => 'required|string|max:255',
            'panag' => 'nullable|string|max:255', // เดิมสะกดผิดเป็น 'panang' ทำให้ field นี้ไม่ถูก validate
        ]);

        $department = Department::findOrFail($id);
        $department->update([
            'grom' => 'พอ.',
            'gong' => $request->gong,
            'panag' => $request->panag,
        ]);
        toast('บันทึกข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('department.create');
    }
    public function destroy($id)
    {
        $brand = Department::findOrFail($id);

        // ห้ามลบหน่วยที่ยังมีครุภัณฑ์ งานซ่อม หรือผู้ถือครองผูกอยู่ (ข้อมูลจะกลายเป็นไม่มีหน่วย และหายจากหน้ารายการ)
        $inUse = DB::table('inventory')->where('rec_organize', (string) $brand->id)->count()
            + DB::table('medfix')->where('medfix_user_org', $brand->id)->count()
            + DB::table('personal_has_inv')->where('org', (string) $brand->id)->count()
            + DB::table('network_diagrams')->where('department_id', $brand->id)->count();
        if ($inUse > 0) {
            toast('ลบไม่ได้: ยังมีสินทรัพย์/งานซ่อม/ผู้ใช้เครื่อง/ผังเครือข่ายผูกกับหน่วยนี้อยู่ ' . $inUse . ' รายการ', 'error');
            return redirect()->route('department.create');
        }

        $brand->delete();

        toast('ลบข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('department.create');
    }
}

