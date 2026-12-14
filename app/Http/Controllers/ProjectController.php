<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /** 2.12.6: ไฟล์โครงการเก็บแบบ private (storage/app/project_files) ดาวน์โหลดผ่าน route ที่ต้องล็อกอิน */
    private const FILE_DIR = 'project_files';
    private const FILE_RULE = 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:10240';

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
            'project_file' => self::FILE_RULE,
            'project_date' => 'required|date',
        ]);

        $validated = $this->withUploadedFile($request, $validated);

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
            'project_file' => self::FILE_RULE,
            'project_date' => 'nullable|date',
        ]);

        $oldFile = $project->project_file;
        $validated = $this->withUploadedFile($request, $validated);

        if ($project->update($validated)) {
            if (isset($validated['project_file']) && $oldFile !== $validated['project_file']) {
                $this->deleteStoredFile($oldFile);
            }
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

        $file = $project->project_file;
        if ($project->delete()) {
            $this->deleteStoredFile($file);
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

    /** ดาวน์โหลดไฟล์โครงการ (2.12.6) — ค่าเก่าที่บันทึกไว้แค่ชื่อไฟล์จะไม่มีไฟล์จริง */
    public function file(Project $project)
    {
        $path = (string) $project->project_file;
        if (!self::isStoredFile($path) || !Storage::disk('local')->exists($path)) {
            toast('ไม่พบไฟล์ของโครงการนี้ในระบบ', 'info');
            return redirect()->route('projects.edit', $project);
        }

        return Storage::disk('local')->download($path, self::displayName($path));
    }

    /** ชื่อไฟล์ที่ผู้ใช้เห็น (ตัดเลขนำหน้าที่ระบบเติมออก) */
    public static function displayName(?string $path): string
    {
        $base = basename((string) $path);

        return self::isStoredFile($path) ? (preg_replace('/^\d+_[a-z0-9]{6}_/i', '', $base) ?: $base) : $base;
    }

    public static function isStoredFile(?string $path): bool
    {
        return str_starts_with((string) $path, self::FILE_DIR . '/') && !str_contains((string) $path, '..');
    }

    private function withUploadedFile(Request $request, array $validated): array
    {
        unset($validated['project_file']);
        if ($request->hasFile('project_file')) {
            $file = $request->file('project_file');
            // เก็บชื่อเดิมไว้ให้อ่านออก (รวมภาษาไทย) ตัดอักขระอื่นทิ้ง กันชื่อแปลก/path traversal
            $name = trim((string) preg_replace('/[^\p{L}\p{M}\p{N}._-]+/u', '-', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), '-.');
            $name = mb_substr($name !== '' ? $name : 'file', 0, 80);
            $stored = $file->storeAs(self::FILE_DIR, time() . '_' . Str::lower(Str::random(6)) . '_' . $name . '.' . strtolower($file->getClientOriginalExtension()), 'local');
            $validated['project_file'] = $stored;
        }

        return $validated;
    }

    private function deleteStoredFile(?string $path): void
    {
        if (self::isStoredFile($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
