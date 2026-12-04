<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Prefix;
use App\Support\Import\SpreadsheetReader;
use App\Support\Import\SurveyImportPlanner;
use App\Support\Import\SurveyNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * นำเข้าไฟล์สำรวจคอมพิวเตอร์ (.xlsx แผ่น COMPUTER หรือ .csv) เข้าบัญชีสินทรัพย์ — superadmin เท่านั้น
 * ขั้นตอน: อัปโหลด → ตรวจตัวอย่าง + จับคู่หน่วย → ยืนยันนำเข้า
 * จับคู่ของเดิมด้วย Serial → MAC → ชื่อเครื่อง: เจอ = อัปเดต, ไม่เจอ = เพิ่มใหม่ · ไม่ลบของเดิม
 * เก็บเฉพาะข้อมูลแผ่น COMPUTER ที่แปลงแล้วไว้ใน storage/app/survey-imports (ไม่เปิดสาธารณะ) และลบทิ้งหลังนำเข้า/ครบ 1 วัน
 */
class InventoryImportController extends Controller
{
    private const DIR = 'survey-imports';

    public function index()
    {
        $this->purgeOld();

        return view('inventory_import.index');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ], [
            'file.required' => 'กรุณาเลือกไฟล์',
            'file.max' => 'ไฟล์ใหญ่เกิน 10 MB',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 4096);
        $valid = ($ext === 'xlsx' && str_starts_with($head, "PK\x03\x04"))
            || ($ext === 'csv' && !str_contains($head, "\0"));
        if (!$valid) {
            throw ValidationException::withMessages(['file' => 'รองรับเฉพาะไฟล์ .xlsx หรือ .csv (UTF-8)']);
        }

        try {
            $sheet = SpreadsheetReader::read($file->getRealPath(), $ext, 'COMPUTER');
            $prefixes = Prefix::get(['id', 'prefix_short'])
                ->map(fn ($p) => ['id' => $p->id, 'short' => (string) $p->prefix_short])->all();
            $rows = SurveyNormalizer::normalize($sheet, $prefixes);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        if (!$rows) {
            throw ValidationException::withMessages(['file' => 'ไม่พบแถวข้อมูลในไฟล์']);
        }

        $units = array_unique(array_map(fn ($r) => $r['unit'] ?? '(ไม่ระบุหน่วย)', $rows));
        $token = (string) Str::uuid();
        $this->save($token, [
            'user_id' => Auth::id(),
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 120),
            'created_at' => now()->toIso8601String(),
            'rows' => $rows,
            'unit_map' => SurveyImportPlanner::guessUnits(array_values($units)),
        ]);

        Log::info('inventory.survey_import.uploaded', ['user_id' => Auth::id(), 'rows' => count($rows), 'token' => $token]);

        return redirect()->route('inventory_import.preview', $token);
    }

    public function preview(string $token, SurveyImportPlanner $planner)
    {
        $data = $this->load($token);
        $plan = $planner->plan($data['rows'], $data['unit_map']);
        $departments = Department::orderBy('gong')->orderBy('fay')->orderBy('panag')->get(['id', 'gong', 'fay', 'panag', 'short_name']);

        return view('inventory_import.preview', [
            'token' => $token,
            'fileName' => $data['file_name'],
            'plan' => $plan,
            'unitMap' => $data['unit_map'],
            'departments' => $departments,
        ]);
    }

    public function units(Request $request, string $token)
    {
        $data = $this->load($token);
        $validIds = Department::pluck('id')->map(fn ($id) => (int) $id)->flip();
        $input = (array) $request->input('units', []);
        foreach (array_keys($data['unit_map']) as $i => $unit) {
            $id = $input[$i] ?? null;
            $data['unit_map'][$unit] = ($id !== null && $id !== '' && isset($validIds[(int) $id])) ? (int) $id : null;
        }
        $this->save($token, $data);
        toast('บันทึกการจับคู่หน่วยแล้ว', 'success');

        return redirect()->route('inventory_import.preview', $token);
    }

    public function apply(string $token, SurveyImportPlanner $planner)
    {
        $data = $this->load($token);
        // คำนวณแผนใหม่จากข้อมูลปัจจุบันตอนกดยืนยัน (เผื่อมีคนแก้บัญชีสินทรัพย์ระหว่างดูตัวอย่าง)
        $plan = $planner->plan($data['rows'], $data['unit_map']);
        $result = $planner->apply($plan);
        Storage::disk('local')->delete($this->path($token));

        $summary = $result + ['skipped' => count($plan['skip']), 'not_in_file' => $plan['not_in_file'], 'rows' => $plan['rows']];
        Log::info('inventory.survey_import.applied', ['user_id' => Auth::id(), 'file' => $data['file_name']] + $summary);

        return redirect()->route('inventory_import.index')->with('importResult', $summary);
    }

    private function path(string $token): string
    {
        return self::DIR . '/' . $token . '.json';
    }

    private function save(string $token, array $data): void
    {
        Storage::disk('local')->put($this->path($token), json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    private function load(string $token): array
    {
        abort_unless(Str::isUuid($token), 404);
        $raw = Storage::disk('local')->get($this->path($token));
        abort_if($raw === null, 404, 'ไม่พบไฟล์ที่อัปโหลด (อาจนำเข้าไปแล้วหรือหมดอายุ) กรุณาอัปโหลดใหม่');

        return json_decode($raw, true);
    }

    private function purgeOld(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files(self::DIR) as $f) {
            if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                $disk->delete($f);
            }
        }
    }
}
