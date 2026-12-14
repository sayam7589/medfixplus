<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IssueController extends Controller
{
    public function create()
    {
        $issues = Issue::all();

        $title = '! WARNING !';
        $text = "คุณต้องการลบชื่อยี่ห้อนี้ใช่หรือไม่";
        confirmDelete($title, $text);

        // 2.11.0: การ์ดสรุป — ถูกเลือกในงานซ่อมกี่ครั้ง และตัวที่ใช้บ่อยที่สุด
        $used = DB::table('medfix')->whereNotNull('issue_id')->groupBy('issue_id')->pluck(DB::raw('count(*)'), 'issue_id');
        $topId = $used->sortDesc()->keys()->first();
        $optionStats = [
            'total' => $issues->count(),
            'used' => $issues->filter(fn ($x) => ($used[$x->id] ?? 0) > 0)->count(),
            'times' => (int) $used->sum(),
            'top_name' => $topId ? optional($issues->firstWhere('id', $topId))->issue_name : null,
            'top_count' => $topId ? (int) $used[$topId] : 0,
        ];
        return view('problem.issue', compact('issues', 'optionStats'));
    }

    public function store(Request $request)
    {
        //dd($request->issue);
        $request->validate([
            'issue_name' => 'required|string|max:255',
        ]);

        $Issue = Issue::create([
            'issue_name' => $request->issue_name,
            'issue_detail' => $request->issue_name,
            'inv_type'=> '0',
        ]);
        toast('บันทึกข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_issue.create');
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
            'issue' => 'required|string|max:255',
        ]);

        $issue = Issue::findOrFail($id);
        $issue->update([
            'issue_name' => $request->issue,
            'issue_detail' => $request->issue,
            'inv_type'=> '0',
        ]);
        toast('บันทึกข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_issue.create');
    }
    public function destroy($id)
    {
        $issue = Issue::findOrFail($id);

        // id 1 เป็นค่าตั้งต้นของงานซ่อมใหม่ทุกงาน และห้ามลบรายการที่งานซ่อมใช้อยู่ (FK cascade จะลบประวัติซ่อมตาม)
        $inUse = DB::table('medfix')->where('issue_id', $issue->id)->count();
        if ((int) $issue->id === 1 || $inUse > 0) {
            toast($inUse > 0
                ? 'ลบไม่ได้: มีงานซ่อมใช้รายการนี้อยู่ ' . $inUse . ' งาน'
                : 'ลบไม่ได้: รายการนี้เป็นค่าตั้งต้นของงานซ่อมใหม่', 'error');
            return redirect()->route('problem_issue.create');
        }

        $issue->delete();

        toast('ลบข้อมูลเสร็จสิ้น!','success');
        return redirect()->route('problem_issue.create');
    }
}
