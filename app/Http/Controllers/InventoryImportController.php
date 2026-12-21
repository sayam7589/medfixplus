<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Inventory_brand;
use App\Models\Project;
use App\Models\Prefix;
use App\Support\Import\SpreadsheetReader;
use App\Support\Import\SurveyImportPlanner;
use App\Support\Import\SurveyNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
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

        return view('inventory_import.index', ['columns' => self::TEMPLATE_COLUMNS]);
    }

    /** หัวตารางมาตรฐาน (ตรงกับแท็บ COMPUTER ของแบบฟอร์มสำรวจ) — ใช้ทั้งแม่แบบและหน้าคำอธิบาย */
    public const TEMPLATE_COLUMNS = [
        ['ลำดับ', '1', false, '-'],
        ['สถานที่ติดตั้งอุปกรณ์', 'กองบริการ', true, 'หน่วยผู้ใช้ (จับคู่กับหน่วยในระบบตอนตรวจตัวอย่าง)'],
        ['ชื่อเครื่องคอมพิวเตอร์ (Computer Name)', 'MED-SV-001-D', true, 'ชื่อเครื่อง · ใช้จับคู่ลำดับ 3'],
        ['หมายเลขพัสดุ ทอ.', '7021358450000', false, 'เลขครุภัณฑ์'],
        ['Serial number', 'SN0000TEST', true, 'หมายเลขซีเรียล · ใช้จับคู่ลำดับ 1'],
        ['ยี่ห้อของอุปกรณ์', 'HP', false, 'ยี่ห้อ (ไม่มีในระบบจะสร้างให้)'],
        ['ชนิดเครื่องคอมพิวเตอร์', 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', true, 'ประเภทสินทรัพย์'],
        ['รุ่นของอุปกรณ์', 'ProDesk 400 G7', false, 'รุ่น'],
        ['ยี่ห้อ และรุ่น CPU', 'Intel Core i5', false, 'CPU (ใช้เดาประเภทของ Desktop/Labtop)'],
        ['ความเร็วสัญญาณนาฬิกา (หน่วยระบุเป็น GHz)', '3.1', false, 'ความเร็ว CPU'],
        ['MAC Address', 'AA-BB-CC-DD-EE-FF', true, 'MAC · ใช้จับคู่ลำดับ 2 (หลายตัวคั่นด้วย /)'],
        ['เครื่องข่ายที่ใช้ (ภายใน ทอ./ภายนอก ทอ.)', 'ภายนอก ทอ.', false, 'เครือข่ายที่ใช้'],
        ['ประเภทของ RAM', 'DDR4', false, 'RAM (DDR2–DDR5)'],
        ['ความจุของ RAM (GB)', '8', false, 'ความจุ RAM (GB)'],
        ['ประเภท Harddisk', 'SSD', false, 'ประเภทหน่วยความจำ'],
        ['ความจุของ Harddisk', '512', false, 'ขนาดหน่วยความจำ (GB)'],
        ['ชื่อระบบปฏิบัติการ', 'Windows 11', false, 'ระบบปฏิบัติการ'],
        ['ลิขสิทธิ์ของระบบปฏิบัติการ', 'มี', false, 'มี / ไม่มี'],
        ['ชื่อโปรแกรมสำนักงาน', 'MS-Office 2021', false, 'MS Office'],
        ['ลิขสิทธิ์ของโปรแกรมสำนักงาน', 'มี', false, 'มี / ไม่มี'],
        ['ชื่อโปรแกรมป้องกันไวรัส', 'Deep instinct', false, 'โปรแกรมป้องกันไวรัส'],
        ['ลิขสิทธิ์ของโปรแกรมป้องกันไวรัส', 'มี', false, 'มี / ไม่มี'],
        ['คอมพิวเตอร์จากโครงการ', 'โครงการจัดหาคอมพิวเตอร์ปี 68', false, 'โครงการจัดซื้อ (ไม่มีในระบบจะสร้างให้)'],
        ['ปีที่ติดตั้ง', '2568', false, 'ปีที่ติดตั้ง (พ.ศ. หรือ ค.ศ.)'],
        ['ผู้รับผิดชอบ', 'จ.อ. ตัวอย่าง ทดสอบ', false, 'ผู้ถือครอง (ยศ ชื่อ สกุล)'],
        ['โทรศัพท์ติดต่อผู้ที่รับผิดชอบเครื่อง', '0812345678', false, 'เบอร์โทรติดต่อ'],
        ['ประเภทการใช้งาน', 'ธุรการ(ทั่วไป)', false, 'ประเภทการใช้งาน'],
        ['สถานภาพ', 'ใช้งาน', false, 'ใช้งาน / ไม่ใช้งาน'],
        ['หมายเหตุ', 'เครื่องราชการ', false, 'รายละเอียดเพิ่มเติม (เฉพาะรายการใหม่)'],
    ];

    /** ที่เก็บแม่แบบ Excel (สร้างด้วย resources/templates/build_import_template.py) */
    public const TEMPLATE_FILE = 'templates/medfix-import-template.xlsx';

    /**
     * แม่แบบ Excel (2.9.2 — เดิมเป็น CSV เปิดใน Excel แล้วคอลัมน์แคบ เลขยาวกลายเป็น E+12 เลข 0 หน้าเบอร์โทรหาย)
     * แผ่น COMPUTER: หัวกลุ่ม · หัวตาราง (สีส้ม = ใช้จับคู่) · แถวตัวอย่างที่ระบบข้ามเอง · ช่องเลขยาวตั้งเป็นข้อความ · dropdown
     * แผ่น วิธีกรอก: คำอธิบายทุกคอลัมน์
     */
    public function template()
    {
        return response()->download(resource_path(self::TEMPLATE_FILE), 'medcas-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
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
        ] + $this->guessMaps($rows));

        Log::info('inventory.survey_import.uploaded', ['user_id' => Auth::id(), 'rows' => count($rows), 'token' => $token]);

        return redirect()->route('inventory_import.preview', $token);
    }

    public function preview(string $token, SurveyImportPlanner $planner)
    {
        $data = $this->load($token);
        $plan = $this->plan($planner, $data);
        $departments = Department::orderBy('gong')->orderBy('fay')->orderBy('panag')->get(['id', 'gong', 'fay', 'panag', 'short_name']);

        return view('inventory_import.preview', [
            'token' => $token,
            'fileName' => $data['file_name'],
            'plan' => $plan,
            'unitMap' => $data['unit_map'],
            'departments' => $departments,
            'projectMap' => $data['project_map'],
            'brandMap' => $data['brand_map'],
            'projects' => Project::orderBy('project_name')->get(['id', 'project_name']),
            'brands' => Inventory_brand::orderBy('brand_name')->get(['id', 'brand_name']),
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

    /** บันทึกการจับคู่ยี่ห้อ/โครงการในไฟล์ กับของในระบบ (2.13.0) */
    public function mapping(Request $request, string $token)
    {
        $data = $this->load($token);
        foreach ([['project_map', 'projects', Project::pluck('id')], ['brand_map', 'brands', Inventory_brand::pluck('id')]] as [$key, $field, $ids]) {
            $valid = $ids->map(fn ($id) => (int) $id)->flip();
            $input = (array) $request->input($field, []);
            $keys = array_keys($data[$key]);
            foreach ($keys as $i => $k) {
                $v = (string) ($input[$i] ?? 'new');
                $ok = $v === 'new'
                    || (str_starts_with($v, 'id:') && isset($valid[(int) substr($v, 3)]))
                    || (str_starts_with($v, 'as:') && substr($v, 3) !== $k && in_array(substr($v, 3), $keys, true));
                $data[$key][$k] = $ok ? $v : 'new';
            }
        }
        $this->save($token, $data);
        toast('บันทึกการจับคู่ยี่ห้อและโครงการแล้ว', 'success');

        return redirect()->route('inventory_import.preview', $token);
    }

    public function apply(string $token, SurveyImportPlanner $planner)
    {
        $data = $this->load($token);
        // คำนวณแผนใหม่จากข้อมูลปัจจุบันตอนกดยืนยัน (เผื่อมีคนแก้บัญชีสินทรัพย์ระหว่างดูตัวอย่าง)
        $plan = $this->plan($planner, $data);
        try {
            $result = $planner->apply($plan);
        } catch (QueryException $e) {
            // 2.9.5: ทั้งหมดอยู่ในทรานแซกชันเดียว → ยกเลิกแล้ว ข้อมูลไม่เปลี่ยน · แจ้งเหตุเป็นภาษาไทย แทนหน้า error 500
            return $this->failed($token, $e, 'นำเข้าไม่สำเร็จ ระบบยกเลิกทั้งหมดแล้ว ข้อมูลเดิมไม่เปลี่ยน');
        }
        Storage::disk('local')->delete($this->path($token));

        $summary = $result + ['skipped' => count($plan['skip']), 'not_in_file' => $plan['not_in_file'], 'rows' => $plan['rows']];
        Log::info('inventory.survey_import.applied', ['user_id' => Auth::id(), 'file' => $data['file_name']] + $summary);

        return redirect()->route('inventory_import.index')->with('importResult', $summary);
    }

    /**
     * ทดลองนำเข้ากับฐานข้อมูลจริงแล้วยกเลิกทั้งหมด (2.9.5) — ตรวจกับโครงตารางจริงบน production ก่อนกดนำเข้า
     * ไม่มีอะไรถูกบันทึก (ทรานแซกชัน rollback) · ไฟล์ที่อัปโหลดยังอยู่ให้กดนำเข้าจริงต่อได้
     */
    public function check(string $token, SurveyImportPlanner $planner)
    {
        $data = $this->load($token);
        $plan = $this->plan($planner, $data);
        try {
            $result = $planner->apply($plan, true);
        } catch (QueryException $e) {
            return $this->failed($token, $e, 'ทดลองนำเข้าไม่ผ่าน (ยังไม่ได้บันทึกอะไร)');
        }
        Log::info('inventory.survey_import.dry_run', ['user_id' => Auth::id(), 'file' => $data['file_name']] + $result);

        return redirect()->route('inventory_import.preview', $token)->with('importCheck', $result);
    }

    /** ข้อความผิดพลาดของฐานข้อมูลแบบย่อ (ไม่โชว์คำสั่ง SQL/ค่าในแถว) */
    private function failed(string $token, QueryException $e, string $title)
    {
        $info = $e->errorInfo ?? [];
        $reason = match ((int) ($info[1] ?? 0)) {
            1364 => 'ช่อง ' . (preg_match("/Field '([^']+)'/", (string) ($info[2] ?? ''), $m) ? $m[1] : '?') . ' ในฐานข้อมูลห้ามว่าง',
            1406 => 'ข้อมูลยาวเกินช่อง ' . (preg_match("/column '([^']+)'/", (string) ($info[2] ?? ''), $m) ? $m[1] : '?'),
            1062 => 'ข้อมูลซ้ำกับรายการที่มีอยู่',
            1452 => 'อ้างถึงข้อมูลที่ไม่มีอยู่ (เช่น หน่วย/ประเภท)',
            default => 'ฐานข้อมูลปฏิเสธ (รหัส ' . ($info[1] ?? $e->getCode()) . ')',
        };
        Log::error('inventory.survey_import.failed', ['user_id' => Auth::id(), 'token' => $token, 'code' => $info[1] ?? null, 'message' => $info[2] ?? $e->getMessage()]);

        return redirect()->route('inventory_import.preview', $token)->with('importError', $title . ': ' . $reason);
    }

    private function plan(SurveyImportPlanner $planner, array $data): array
    {
        return $planner->plan($data['rows'], $data['unit_map'], $data['project_map'], $data['brand_map']);
    }

    /** เดาการจับคู่ยี่ห้อ/โครงการจากชื่อในไฟล์ (2.13.0) */
    private function guessMaps(array $rows): array
    {
        return [
            'project_map' => SurveyImportPlanner::guessProjects(array_values(array_filter(array_map(fn ($r) => $r['project'] ?? null, $rows)))),
            'brand_map' => SurveyImportPlanner::guessBrands(array_values(array_map(fn ($r) => $r['brand'], $rows))),
        ];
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
        if ($raw === null) {
            // 2.15.14: นำเข้าไปแล้ว (ไฟล์ถูกลบหลังนำเข้า) หรือหมดอายุ — พี่กด Back/F5 แล้วเจอหน้า 404 เปล่า ๆ
            // → พากลับหน้านำเข้าพร้อมบอกเหตุ และกดยืนยันซ้ำก็ไม่นำเข้าซ้ำ
            throw new HttpResponseException(redirect()->route('inventory_import.index')->with(
                'importGone',
                'ไฟล์นี้นำเข้าไปแล้วหรือหมดอายุ (เก็บไว้ 1 วัน) — ระบบไม่ได้นำเข้าซ้ำ ตรวจผลได้ที่รายการบัญชีสินทรัพย์ หรืออัปโหลดไฟล์ใหม่'
            ));
        }

        $data = json_decode($raw, true);
        if (!isset($data['project_map'], $data['brand_map'])) {
            // ไฟล์ที่อัปโหลดก่อน 2.13.0 → เดาการจับคู่ให้ครั้งแรกแล้วเก็บไว้
            $data += $this->guessMaps($data['rows']);
            $this->save($token, $data);
        }

        return $data;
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
