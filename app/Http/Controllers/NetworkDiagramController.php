<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\NetworkDiagram;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ผังเครือข่ายของหน่วย
 *  - superadmin: เห็น/เพิ่ม/แก้/ลบ ได้ทุกหน่วย
 *  - admin: เห็น/เพิ่ม/แก้/ลบ ได้เฉพาะหน่วยของตัวเอง (role ที่ตรงกับ department.short_name แบบเดียวกับบัญชีสินทรัพย์)
 *  - 2.14.1: admin ไม่ต้องเลือกหน่วย — ระบบใช้หน่วยของบัญชีที่ login (ถ้าผูกหลายหน่วยจึงให้เลือกเฉพาะหน่วยของตัวเอง)
 * ผังเครือข่ายเป็นข้อมูลอ่อนไหว: ไฟล์อยู่ใน storage/app (ไม่มี URL สาธารณะ) เปิดได้ผ่าน file() ที่ตรวจสิทธิ์เท่านั้น
 */
class NetworkDiagramController extends Controller
{
    private const DIR = 'network-diagrams';
    private const MAX_KB = 20480; // 20 MB (ต้องไม่เกิน upload_max_filesize / post_max_size ของ PHP บนเซิร์ฟเวอร์)
    private const MIMES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];

    public function index()
    {
        $diagrams = $this->scoped()->with(['department', 'uploader'])->latest('updated_at')->get();
        $title = '! WARNING !';
        confirmDelete($title, 'คุณต้องการลบผังเครือข่ายนี้ใช่หรือไม่');

        // 2.11.0: การ์ดสรุป
        $diagramStats = [
            'total' => $diagrams->count(),
            'units' => $diagrams->pluck('department_id')->unique()->count(),
            'pdf' => $diagrams->where('mime', 'application/pdf')->count(),
            'latest' => optional($diagrams->first())->updated_at,
        ];
        $diagramStats['images'] = $diagramStats['total'] - $diagramStats['pdf'];

        return view('network_diagrams.index', compact('diagrams', 'diagramStats'));
    }

    public function create()
    {
        return $this->form(null);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $departmentId = $this->resolveDepartment($data, null);
        $file = $this->checkFile($request->file('file'));

        $diagram = NetworkDiagram::create([
            'department_id' => $departmentId,
            'note' => $data['note'] ?? null,
            'uploaded_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ] + $this->storeFile($file));

        Log::info('network_diagram.created', ['user_id' => Auth::id(), 'id' => $diagram->id, 'department_id' => $diagram->department_id]);
        toast('บันทึกผังเครือข่ายแล้ว', 'success');

        return redirect()->route('network_diagrams.index');
    }

    public function edit(int $id)
    {
        $diagram = $this->findOrDeny($id, 'edit');
        if (!$diagram) {
            return redirect()->route('network_diagrams.index');
        }

        return $this->form($diagram);
    }

    public function update(Request $request, int $id)
    {
        $diagram = $this->findOrDeny($id, 'update');
        if (!$diagram) {
            return redirect()->route('network_diagrams.index');
        }
        $data = $this->validated($request, false);
        $departmentId = $this->resolveDepartment($data, $diagram);

        $old = null;
        if ($request->hasFile('file')) {
            $old = $diagram->file_path;
            $diagram->fill($this->storeFile($this->checkFile($request->file('file'))));
        }
        $diagram->fill([
            'department_id' => $departmentId,
            'note' => $data['note'] ?? null,
            'updated_by' => Auth::id(),
        ])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        Log::info('network_diagram.updated', ['user_id' => Auth::id(), 'id' => $diagram->id, 'file_replaced' => (bool) $old]);
        toast('แก้ไขผังเครือข่ายแล้ว', 'success');

        return redirect()->route('network_diagrams.index');
    }

    public function destroy(int $id)
    {
        $diagram = $this->findOrDeny($id, 'delete');
        if (!$diagram) {
            return redirect()->route('network_diagrams.index');
        }
        Storage::disk('local')->delete($diagram->file_path);
        $diagram->delete();

        Log::info('network_diagram.deleted', ['user_id' => Auth::id(), 'id' => $id, 'department_id' => $diagram->department_id]);
        toast('ลบผังเครือข่ายแล้ว', 'success');

        return redirect()->route('network_diagrams.index');
    }

    /** เปิดไฟล์ (inline) หรือดาวน์โหลด (?download=1) — ของหน่วยอื่นตอบ 404 ไม่บอกว่ามีอยู่ */
    public function file(Request $request, int $id)
    {
        $diagram = $this->scoped()->find($id);
        if (!$diagram) {
            logAccessDenied('department', ['action' => 'network_diagram.file', 'network_diagram_id' => $id]);
            abort(404);
        }
        abort_unless(Storage::disk('local')->exists($diagram->file_path), 404);

        $headers = ['Content-Type' => $diagram->mime, 'Cache-Control' => 'private, no-store'];
        if ($diagram->isImage()) {
            // รูปเปิดตรง ๆ ไม่มีสคริปต์ (PDF ไม่ใส่ CSP เพราะทำให้ตัวดู PDF ของเบราว์เซอร์เปิดไม่ได้)
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'";
        }
        $name = $diagram->original_name;

        return $request->boolean('download')
            ? Storage::disk('local')->download($diagram->file_path, $name, $headers)
            : response()->file(Storage::disk('local')->path($diagram->file_path), $headers + [
                'Content-Disposition' => 'inline; filename="' . Str::ascii(str_replace('"', '', $name)) . '"',
            ]);
    }

    // ---------------------------------------------------------------- helpers

    private function isSuperadmin(): bool
    {
        return Auth::user()->hasRole('superadmin');
    }

    /** หน่วยที่ผู้ใช้จัดการได้ */
    private function allowedDepartments(): Collection
    {
        $q = Department::query()->orderBy('gong')->orderBy('fay')->orderBy('panag');
        if (!$this->isSuperadmin()) {
            $q->whereIn('short_name', Auth::user()->getRoleNames());
        }

        return $q->get(['id', 'gong', 'fay', 'panag', 'short_name']);
    }

    private function scoped()
    {
        $q = NetworkDiagram::query();
        if (!$this->isSuperadmin()) {
            $q->whereIn('department_id', $this->allowedDepartments()->pluck('id'));
        }

        return $q;
    }

    private function findOrDeny(int $id, string $action): ?NetworkDiagram
    {
        $diagram = $this->scoped()->find($id);
        if (!$diagram) {
            logAccessDenied('department', ['action' => "network_diagram.{$action}", 'network_diagram_id' => $id]);
            toast('ไม่พบผังเครือข่ายนี้ หรือคุณไม่มีสิทธิ์', 'error');
        }

        return $diagram;
    }

    private function form(?NetworkDiagram $diagram)
    {
        $departments = $this->allowedDepartments();

        return view('network_diagrams.form', [
            'diagram' => $diagram,
            'departments' => $departments,
            // superadmin เลือกได้ทุกหน่วย · admin ที่ผูกหลายหน่วยเลือกได้เฉพาะของตัวเอง · ผูกหน่วยเดียวไม่ต้องเลือก
            'chooseDepartment' => $this->isSuperadmin() || $departments->count() > 1,
        ]);
    }

    /**
     * หน่วยของผัง: superadmin ใช้ค่าที่เลือก · admin ใช้หน่วยของบัญชีที่ login (ไม่เชื่อค่าจากฟอร์ม)
     * ถ้า admin ส่ง department_id มาเอง ต้องเป็นหน่วยของตัวเอง (ตรวจไว้แล้วใน validated())
     */
    private function resolveDepartment(array $data, ?NetworkDiagram $diagram): int
    {
        if (!empty($data['department_id'])) {
            return (int) $data['department_id'];
        }
        if ($diagram) {
            return (int) $diagram->department_id; // แก้ไข: คงหน่วยเดิม (อยู่ในขอบเขตแล้วจาก scoped())
        }
        $ids = $this->allowedDepartments()->pluck('id');
        if ($ids->count() === 1) {
            return (int) $ids->first();
        }

        throw ValidationException::withMessages(['department_id' => $ids->isEmpty()
            ? 'บัญชีของคุณยังไม่ได้ผูกกับหน่วยงาน ติดต่อ superadmin'
            : 'กรุณาเลือกหน่วยงาน']);
    }

    private function validated(Request $request, bool $fileRequired): array
    {
        return $request->validate([
            'department_id' => [$this->isSuperadmin() ? 'required' : 'nullable', 'integer', Rule::in($this->allowedDepartments()->pluck('id')->all())],
            'note' => 'nullable|string|max:500',
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'max:' . self::MAX_KB],
        ], [
            'department_id.required' => 'กรุณาเลือกหน่วยงาน',
            'department_id.in' => 'คุณเลือกได้เฉพาะหน่วยงานของตัวเอง',
            'file.required' => 'กรุณาเลือกไฟล์ผังเครือข่าย',
            'file.max' => 'ไฟล์ใหญ่เกิน 20 MB',
            'file.uploaded' => 'อัปโหลดไม่สำเร็จ (ไฟล์อาจใหญ่เกินที่เซิร์ฟเวอร์รับได้)',
        ]);
    }

    /** ตรวจทั้งนามสกุลและเนื้อไฟล์จริง: รับเฉพาะ jpg / png / pdf */
    private function checkFile(UploadedFile $file): UploadedFile
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $real = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ok = isset(self::MIMES[$ext]) && self::MIMES[$ext] === $real;
        if ($ok && str_starts_with($real, 'image/')) {
            $ok = @getimagesize($file->getRealPath()) !== false;
        }
        if ($ok && $real === 'application/pdf') {
            $ok = str_starts_with((string) file_get_contents($file->getRealPath(), false, null, 0, 5), '%PDF-');
        }
        if (!$ok) {
            throw ValidationException::withMessages(['file' => 'รองรับเฉพาะไฟล์ JPG, PNG หรือ PDF']);
        }

        return $file;
    }

    /** ตั้งชื่อไฟล์ใหม่แบบสุ่ม ไม่ใช้ชื่อที่ผู้ใช้ส่งมา */
    private function storeFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension()) === 'jpeg' ? 'jpg' : strtolower($file->getClientOriginalExtension());
        $mime = self::MIMES[$ext];
        $path = $file->storeAs(self::DIR, Str::uuid() . '.' . $ext, 'local');

        return [
            'file_path' => $path,
            'original_name' => mb_substr(preg_replace('/[\x00-\x1F\\\\\/]+/u', '_', $file->getClientOriginalName()), 0, 200),
            'mime' => $mime,
            'size' => $file->getSize(),
        ];
    }
}
