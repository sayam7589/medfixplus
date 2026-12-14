<?php

namespace App\Http\Controllers;

use App\Models\Solving;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolvingController extends Controller
{
    public function create()
    {
        $solvings = Solving::all();

        $title = '! WARNING !';
        $text = "คุณต้องการลบชื่อยี่ห้อนี้ใช่หรือไม่";
        confirmDelete($title, $text);

        // 2.11.0: การ์ดสรุป — ถูกเลือกในงานซ่อมกี่ครั้ง และตัวที่ใช้บ่อยที่สุด
        $used = DB::table('medfix')->whereNotNull('solving_id')->groupBy('solving_id')->pluck(DB::raw('count(*)'), 'solving_id');
        $topId = $used->sortDesc()->keys()->first();
        $optionStats = [
            'total' => $solvings->count(),
            'used' => $solvings->filter(fn ($x) => ($used[$x->id] ?? 0) > 0)->count(),
            'times' => (int) $used->sum(),
            'top_name' => $topId ? optional($solvings->firstWhere('id', $topId))->solving_title : null,
            'top_count' => $topId ? (int) $used[$topId] : 0,
        ];
        return view('problem.solving', compact('solvings', 'optionStats'));
    }

    public function store(Request $request)
    {
        //dd($request->Solving);
        $request->validate([
            'solving_title' => 'required|string|max:255',
        ]);

        $solving = Solving::create([
            'solving_title' => $request->solving_title,
        ]);
        toast('บันทึกข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_solving.create');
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
            'solving' => 'required|string|max:255',
        ]);

        $solving = Solving::findOrFail($id);
        $solving->update([
            'solving_title' => $request->solving,
        ]);
        toast('บันทึกข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_solving.create');
    }
    public function destroy($id)
    {
        $solving = Solving::findOrFail($id);

        // id 1 เป็นค่าตั้งต้นของงานซ่อมใหม่ และห้ามลบรายการที่งานซ่อมใช้อยู่ (FK cascade จะลบประวัติซ่อมตาม)
        $inUse = DB::table('medfix')->where('solving_id', $solving->id)->count();
        if ((int) $solving->id === 1 || $inUse > 0) {
            toast($inUse > 0
                ? 'ลบไม่ได้: มีงานซ่อมใช้รายการนี้อยู่ ' . $inUse . ' งาน'
                : 'ลบไม่ได้: รายการนี้เป็นค่าตั้งต้นของงานซ่อมใหม่', 'error');
            return redirect()->route('problem_solving.create');
        }

        $solving->delete();

        toast('ลบข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_solving.create');
    }
}
