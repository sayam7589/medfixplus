<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index()
    {
        $projects = Project::all();
        // 2.11.0: นับสินทรัพย์ต่อโครงการ เฉพาะหน่วยที่ผู้ใช้ดูแล (superadmin = ทุกหน่วย)
        $perProject = \App\Support\UnitScope::apply(DB::table('inventory'), 'rec_organize', \App\Support\UnitScope::departmentIds())
            ->whereNotNull('project_id')->groupBy('project_id')->pluck(DB::raw('count(*)'), 'project_id');
        $projectStats = [
            'total' => $projects->count(),
            'with_assets' => $projects->filter(fn ($p) => ($perProject[$p->id] ?? 0) > 0)->count(),
            'assets' => (int) $perProject->sum(),
        ];
        $projectStats['empty'] = $projectStats['total'] - $projectStats['with_assets'];

        return view('projects.index', compact('projects', 'projectStats'));
    }

    public function show(Project $project)
    {
        // ไม่มีหน้ารายละเอียดแยก — กลับไปหน้ารายการ
        return redirect()->route('projects.index');
    }

    public function delete($id)
    {
        $project = Project::findOrFail($id);
        $inUse = $this->inventoryCount($project->id);
        confirmDelete('คำเตือน', 'ต้องการลบโครงการนี้ใช่หรือไม่');

        return view('projects.delete', compact('project', 'inUse'));
    }

    public function confirm($id)
    {
        return $this->deleteProject(Project::findOrFail($id));
    }

    public function create()
    {
        return view('projects.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'project_detail' => 'nullable|string|max:255',
            'project_company' => 'required|string|max:255',
            'project_company_contact' => 'required|string|max:255',
            'project_file' => 'nullable|string|max:255',
            'project_date' => 'required|date',
        ]);

        if (Project::create($validated)) {
            toast('เพิ่มโครงการเรียบร้อยแล้ว', 'success');
            return redirect()->route('projects.index');
        }

        toast('เพิ่มโครงการไม่สำเร็จ', 'error');
        return redirect()->back()->withInput();
    }

    /**
     * หน้าแก้ไข — route เก่า /projects_edit (ไม่มี id) ให้กลับหน้ารายการแทน error 500 (2.9.0)
     */
    public function edit(?Project $project = null)
    {
        if (!$project || !$project->exists) {
            return redirect()->route('projects.index');
        }

        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'project_detail' => 'nullable|string',
            'project_company' => 'required|string|max:255',
            'project_company_contact' => 'required|string|max:255',
            'project_file' => 'nullable|string|max:255',
            'project_date' => 'nullable|date',
        ]);

        if ($project->update($validated)) {
            toast('บันทึกข้อมูลเรียบร้อยแล้ว', 'success');
            return redirect()->route('projects.index');
        }

        toast('บันทึกข้อมูลไม่สำเร็จ', 'error');
        return redirect()->back()->withInput();
    }

    public function destroy(Project $project)
    {
        return $this->deleteProject($project);
    }

    /**
     * ห้ามลบโครงการที่ยังมีสินทรัพย์ (2.9.0)
     * foreign key inventory.project_id ตั้ง ON DELETE CASCADE — ถ้าลบ สินทรัพย์ทั้งโครงการ
     * และประวัติซ่อมของเครื่องเหล่านั้นจะหายตามไปด้วย (กันแบบเดียวกับยี่ห้อ/หน่วย)
     */
    private function deleteProject(Project $project)
    {
        $inUse = $this->inventoryCount($project->id);
        if ($inUse > 0) {
            toast('ลบไม่ได้: ยังมีสินทรัพย์อยู่ในโครงการนี้ ' . number_format($inUse) . ' รายการ', 'error');
            return redirect()->route('projects.index');
        }

        if ($project->delete()) {
            toast('ลบโครงการเรียบร้อยแล้ว', 'success');
        } else {
            toast('ลบโครงการไม่สำเร็จ', 'error');
        }

        return redirect()->route('projects.index');
    }

    private function inventoryCount(int $projectId): int
    {
        return DB::table('inventory')->where('project_id', $projectId)->count();
    }
}
