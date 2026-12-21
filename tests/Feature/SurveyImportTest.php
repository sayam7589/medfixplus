<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Support\Import\SurveyNormalizer;
use App\Support\InventoryTypeCatalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;
use ZipArchive;

/**
 * อุซางิ + คุริมันจู — นำเข้าไฟล์สำรวจคอมพิวเตอร์ (จับคู่ + อัปเดต/เพิ่ม ไม่ลบ) · ข้อมูลสมมติทั้งหมด
 */
class SurveyImportTest extends TestCase
{
    use MedfixDatabase;

    private const HEADER = [
        'ลำดับ', 'สถานที่ติดตั้งอุปกรณ์', "ชื่อเครื่องคอมพิวเตอร์\n(Computer Name)", 'หมายเลขพัสดุ ทอ.', 'Serial number',
        'ยี่ห้อของอุปกรณ์', 'ชนิดเครื่องคอมพิวเตอร์', 'รุ่นของอุปกรณ์', 'ยี่ห้อ และรุ่น CPU', "ความเร็วสัญญาณนาฬิกา\n(หน่วยระบุเป็น GHz)",
        'MAC Address', "เครื่องข่ายที่ใช้\n(ภายใน ทอ./ภายนอก ทอ.)", 'ประเภทของ RAM', "ความจุของ RAM\n(GB)", 'ประเภท Harddisk',
        'ความจุของ Harddisk', 'ชื่อระบบปฏิบัติการ', 'ลิขสิทธิ์ของระบบปฏิบัติการ', 'ชื่อโปรแกรมสำนักงาน', 'ลิขสิทธิ์ของโปรแกรมสำนักงาน',
        'ชื่อโปรแกรมป้องกันไวรัส', 'ลิขสิทธิ์ของโปรแกรมป้องกันไวรัส', 'คอมพิวเตอร์จากโครงการ', 'ปีที่ติดตั้ง', 'ผู้รับผิดชอบ',
        "โทรศัพท์ติดต่อ\nผู้ที่รับผิดชอบเครื่อง ", 'ประเภทการใช้งาน', 'สถานภาพ', 'หมายเหตุ',
    ];

    private $dep;
    private $sa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dep = $this->makeDepartment('SV', ['gong' => 'กองบริการ', 'panag' => null]);
        $this->makeDepartment('SV1', ['gong' => 'กองบริการ', 'panag' => 'แผนกธุรการ']);
        $this->sa = $this->makeUser(['user', 'admin', 'superadmin']);
    }

    /** แถวข้อมูลสมมติ 29 คอลัมน์ ตามหัวตารางจริง */
    private function row(array $o): array
    {
        $d = [
            1, 'กองบริการ', 'PC-NEW-01', '7021', 'SN-NEW-01', 'Acer', 'Desktop', 'Veriton', 'Intel Core i5', '3.1',
            'AA-BB-CC-DD-EE-01', 'ภายนอก ทอ.', 'DDR4', '8', 'SSD', '512 GB', 'Windows 10   64 bit', 'มี', 'MS-Office 2021', 'ไม่มี',
            'Deep Instinct', 'มี', 'โครงการทดสอบปี 63', '61', 'น.อ. สมมติ ทดสอบ', '0812345678', 'ห้องตรวจ', 'ใช้งาน', 'เครื่องราชการ',
        ];
        foreach ($o as $i => $v) {
            $d[$i] = $v;
        }

        return $d;
    }

    /** สร้าง .xlsx จริงด้วย ZipArchive (แผ่นแรกเป็น NETWORK เพื่อทดสอบว่าเลือกแผ่น COMPUTER) */
    private function xlsx(array $rows): UploadedFile
    {
        $cell = function ($v, $ref) {
            if ($v === null) {
                return '';
            }
            if (is_int($v) || is_float($v)) {
                return "<c r=\"{$ref}\"><v>{$v}</v></c>";
            }

            return "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>" . htmlspecialchars((string) $v, ENT_XML1) . '</t></is></c>';
        };
        $sheetXml = function (array $rows) use ($cell) {
            $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $r => $cells) {
                $xml .= '<row r="' . ($r + 1) . '">';
                foreach (array_values($cells) as $c => $v) {
                    $col = '';
                    for ($n = $c + 1; $n > 0; $n = intdiv($n - 1, 26)) {
                        $col = chr(65 + ($n - 1) % 26) . $col;
                    }
                    $xml .= $cell($v, $col . ($r + 1));
                }
                $xml .= '</row>';
            }

            return $xml . '</sheetData></worksheet>';
        };

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="NETWORK" sheetId="1" r:id="rId1"/><sheet name="COMPUTER" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="worksheet" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml([['ข้อมูลอื่นที่ไม่ควรถูกอ่าน']]));
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheetXml(array_merge([['สถานภาพเครื่องคอมพิวเตอร์ (หัวเรื่อง)'], self::HEADER], $rows)));
        $zip->close();

        return new UploadedFile($path, 'survey.xlsx', null, null, true);
    }

    private function upload(UploadedFile $file): string
    {
        $res = $this->actingAs($this->sa)->post('/inventory_import', ['file' => $file]);
        $res->assertSessionHasNoErrors()->assertRedirect();

        return basename(parse_url($res->headers->get('Location'), PHP_URL_PATH));
    }

    public function test_full_import_matches_updates_and_creates_without_deleting(): void
    {
        $desktop = $this->legacyType('Desktop', true);
        $office = $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน');
        $bySerial = $this->makeInventory($this->dep, ['inv_serial_number' => 'sn-old-01', 'inv_type' => $desktop, 'inv_detail' => 'รายละเอียดเดิม']);
        $byMac = $this->makeInventory($this->dep, ['inv_serial_number' => 'X-OTHER', 'inv_mac_address' => '00:11:22:33:44:55', 'inv_type' => $office]);
        $untouched = $this->makeInventory($this->dep, ['inv_name' => 'ไม่อยู่ในไฟล์']);
        $otherDep = $this->makeDepartment('ZZ');
        $byName = $this->makeInventory($otherDep, ['inv_name' => 'pc-name-only', 'inv_serial_number' => 'SN-NAME-X']);

        $token = $this->upload($this->xlsx([
            $this->row([4 => 'SN OLD 01', 10 => null]),                                         // จับคู่ด้วย Serial
            $this->row([2 => 'PC-B', 4 => null, 10 => '00-11-22-33-44-55', 6 => 'Desktop', 8 => '', 12 => 'DDR9']), // MAC + CPU ว่าง
            $this->row([2 => 'PC-NAME-ONLY', 4 => null, 10 => null, 1 => 'กองบริการ']),          // ชื่อเครื่อง
            $this->row([2 => 'PC-NEW-01', 4 => 'SN-NEW-01', 10 => 'AA-BB-CC-DD-EE-O1', 5 => 'BrandX']), // ใหม่ (O แทน 0)
            $this->row([2 => 'MON-1', 4 => 'SN-MON', 10 => null, 6 => 'Monitor', 1 => 'หน่วยไม่รู้จัก']),  // ใหม่แต่หน่วยยังไม่จับคู่
            $this->row([2 => 'DUP-A', 4 => 'SN-DUP', 10 => null, 1 => 'กองบริการ']),
            $this->row([2 => 'DUP-B', 4 => 'SN-DUP', 10 => null, 1 => 'กองบริการ']),
            $this->row([2 => null, 4 => null, 10 => null, 7 => 'NO-KEY-MODEL']),                // ไม่มีคีย์เลย → ข้าม
        ]));

        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()
            ->assertSee('อัปเดตของเดิม')->assertSee('ยังไม่ได้จับคู่หน่วย')->assertSee('BrandX')->assertSee('โครงการทดสอบปี 63')
            ->assertSee('ประเภท RAM ไม่ถูกต้อง')->assertSee('ไม่มี Serial / MAC / ชื่อเครื่อง');
        $this->assertSame(4, Inventory::count(), 'ดูตัวอย่างต้องยังไม่บันทึกอะไร');

        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")->assertRedirect(route('inventory_import.index'));

        $a = $bySerial->fresh();
        $this->assertSame('PC-NEW-01', $a->inv_name);
        $this->assertSame('เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1', $a->type->type_name, 'Desktop + i5');
        $this->assertSame('รายละเอียดเดิม', $a->inv_detail, 'หมายเหตุในไฟล์ไม่ทับรายละเอียดเดิม');
        $this->assertSame('0812345678', $a->rec_personal_tel);
        $this->assertSame('2018-01-01', substr((string) $a->inv_setup_year, 0, 10));
        $this->assertSame('Windows 10 64 bit', $a->inv_os_version);
        $this->assertSame('Deep instinct', $a->inv_antivirus);
        $this->assertSame(1, (int) $a->rec_prefix);
        $this->assertSame('ภายนอก ทอ.', $a->inv_network);

        $b = $byMac->fresh();
        $this->assertSame('PC-B', $b->inv_name);
        $this->assertSame($office, (int) $b->inv_type, 'ไฟล์บอกได้แค่อื่นๆ → คงประเภทเดิม');
        $this->assertNull($b->inv_ram, 'DDR9 ไม่ถูกนำเข้า');

        $c = $byName->fresh();
        $this->assertSame((string) $otherDep->id, (string) $c->rec_organize, 'อัปเดตไม่ย้ายหน่วย');

        $new = Inventory::where('inv_serial_number', 'SN-NEW-01')->first();
        $this->assertNotNull($new);
        $this->assertSame('AA-BB-CC-DD-EE-01', $new->inv_mac_address);
        $this->assertSame((string) $this->dep->id, (string) $new->rec_organize, 'เดาหน่วยระดับกอง (ไม่ใช่แถวแผนก)');
        $this->assertSame('BrandX', $new->brand->brand_name);

        $this->assertNull(Inventory::where('inv_name', 'MON-1')->first(), 'หน่วยยังไม่จับคู่ → ข้าม');
        $this->assertSame(2, Inventory::whereIn('inv_name', ['DUP-A', 'DUP-B'])->count(), 'Serial ซ้ำในไฟล์ไม่ใช้จับคู่ แต่ยังเพิ่มเป็นรายการใหม่ได้');
        $this->assertNull(Inventory::where('inv_model', 'NO-KEY-MODEL')->first(), 'ไม่มีคีย์ → ข้าม (กันนำเข้าซ้ำ)');
        $this->assertNotNull($untouched->fresh(), 'ของเดิมที่ไม่อยู่ในไฟล์ไม่ถูกลบ');
        $this->assertTrue(DB::table('project')->where('project_name', 'โครงการทดสอบปี 63')->exists());
        Storage::disk('local')->assertMissing("survey-imports/{$token}.json");
    }

    public function test_unit_mapping_then_import_other_type(): void
    {
        $token = $this->upload($this->xlsx([
            $this->row([2 => 'MON-1', 4 => 'SN-MON', 10 => null, 6 => 'Monitor', 1 => 'หน่วยไม่รู้จัก']),
        ]));
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/units", ['units' => [0 => $this->dep->id]])
            ->assertRedirect(route('inventory_import.preview', $token));
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply");

        $mon = Inventory::where('inv_name', 'MON-1')->firstOrFail();
        $this->assertSame('อื่นๆ: Monitor', $mon->type_label);
        $this->assertSame((string) $this->dep->id, (string) $mon->rec_organize);
    }

    public function test_csv_with_bom_is_accepted(): void
    {
        $fh = fopen($path = tempnam(sys_get_temp_dir(), 'csv'), 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, self::HEADER);
        fputcsv($fh, $this->row([2 => 'CSV-PC', 4 => 'SN-CSV-1', 6 => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ค สำหรับงานสำนักงาน']));
        fclose($fh);
        $token = $this->upload(new UploadedFile($path, 'survey.csv', null, null, true));
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply");

        $inv = Inventory::where('inv_name', 'CSV-PC')->firstOrFail();
        $this->assertSame('เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน', $inv->type->type_name, 'สะกดโน้ตบุ๊คในไฟล์ยังจับคู่ได้');
    }

    public function test_rejects_non_spreadsheet_files(): void
    {
        $fake = UploadedFile::fake()->createWithContent('survey.xlsx', 'not a zip');
        $this->actingAs($this->sa)->post('/inventory_import', ['file' => $fake])->assertSessionHasErrors('file');
        $php = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($this->sa)->post('/inventory_import', ['file' => $php])->assertSessionHasErrors('file');
        $noHeader = UploadedFile::fake()->createWithContent('x.csv', "a,b,c\n1,2,3\n");
        $this->actingAs($this->sa)->post('/inventory_import', ['file' => $noHeader])->assertSessionHasErrors('file');
    }

    /** คุริมันจู */
    public function test_import_is_superadmin_only(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $token = $this->upload($this->xlsx([$this->row([])]));
        foreach ([['get', '/inventory_import'], ['post', '/inventory_import'], ['get', "/inventory_import/{$token}"],
                  ['post', "/inventory_import/{$token}/units"], ['post', "/inventory_import/{$token}/apply"]] as [$m, $url]) {
            $this->actingAs($admin)->{$m}($url)->assertRedirect(route('users.notpermission'));
        }
        $this->assertSame(0, Inventory::count());
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('href="' . route('inventory_import.index') . '"', false)->assertDontSee('นำเข้าข้อมูล');
        $this->actingAs($admin)->get('/inventory_import/template')->assertRedirect(route('users.notpermission'));
    }

    /** คุริมันจู — token ปลอม/ไล่ path */
    public function test_unknown_or_malformed_token_is_404(): void
    {
        // 2.15.14: token รูปแบบถูกแต่ไม่มีไฟล์ (นำเข้าไปแล้ว/หมดอายุ) → กลับหน้านำเข้าพร้อมบอกเหตุ แทน 404 เปล่า ๆ
        $this->actingAs($this->sa)->get('/inventory_import/' . \Illuminate\Support\Str::uuid())
            ->assertRedirect(route('inventory_import.index'))->assertSessionHas('importGone');
        $this->actingAs($this->sa)->get('/inventory_import/..%2F..%2F.env')->assertNotFound();
    }

    /** 2.15.14 — พี่กดยืนยันนำเข้า แล้ว Back/F5 กลับหน้าตัวอย่าง: ต้องไม่เจอ 404 เปล่า และกดซ้ำต้องไม่นำเข้าซ้ำ */
    public function test_back_or_resubmit_after_import_is_friendly_and_does_not_import_twice(): void
    {
        $token = $this->upload($this->xlsx([$this->row([2 => 'PC-ONCE', 4 => 'SN-ONCE', 10 => null])]));
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")->assertRedirect(route('inventory_import.index'));
        $this->assertSame(1, Inventory::where('inv_serial_number', 'SN-ONCE')->count());

        $this->actingAs($this->sa)->get("/inventory_import/{$token}")
            ->assertRedirect(route('inventory_import.index'))->assertSessionHas('importGone');
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")
            ->assertRedirect(route('inventory_import.index'))->assertSessionHas('importGone');
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/check")->assertRedirect(route('inventory_import.index'));
        $this->assertSame(1, Inventory::where('inv_serial_number', 'SN-ONCE')->count(), 'กดซ้ำไม่นำเข้าซ้ำ');

        $this->actingAs($this->sa)->withSession(['importGone' => 'ไฟล์นี้นำเข้าไปแล้วหรือหมดอายุ'])->get('/inventory_import')
            ->assertOk()->assertSee('id="impGone"', false)->assertSee('ไฟล์นี้นำเข้าไปแล้วหรือหมดอายุ');
    }

    /** 2.15.14 — กด Back กลับมาหน้าตัวอย่าง (หน้าเก่าจาก cache) ปุ่มต้องไม่ค้าง "กำลังนำเข้า…" */
    public function test_preview_buttons_reset_when_page_restored_from_back_cache(): void
    {
        $token = $this->upload($this->xlsx([$this->row([2 => 'PC-BACK', 4 => 'SN-BACK', 10 => null])]));
        $html = $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()->getContent();
        $this->assertStringContainsString("window.addEventListener('pageshow'", $html);
        $this->assertStringContainsString('data-apply="' . route('inventory_import.apply', $token) . '"', $html);
    }

    /** คุริมันจู — ข้อความจากไฟล์ต้องถูก escape ในหน้าตัวอย่าง */
    public function test_file_values_are_escaped_in_preview(): void
    {
        $token = $this->upload($this->xlsx([$this->row([1 => '<script>alert(1)</script>', 2 => '<img src=x onerror=alert(2)>', 4 => null, 10 => null])]));
        $html = $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }

    public function test_normalizer_cleans_common_survey_mistakes(): void
    {
        $this->assertSame(['40-61-86-84-D4-23', '00-FF-E5-D5-09-BA'], SurveyNormalizer::macs('40-61-86-84-D4-23/00-FF-E5-D5-09-BA'));
        $this->assertSame(['60-02-92-61-07-0E'], SurveyNormalizer::macs('60-02-92-61-07-OE'));
        $this->assertSame([], SurveyNormalizer::macs('40-61-81-CA-79'));
        $this->assertSame('คอมประกอบ', SurveyNormalizer::brand('คอมประกอบ เครื่อง สอ.'));
        $this->assertSame('Dell', SurveyNormalizer::brand('Dell All-in-one'));
        $this->assertNull(SurveyNormalizer::serialKey('-'));
        // 2.9.4: "ไม่พบข้อมูล" ในไฟล์จริงถือว่าว่าง (เดิมกลายเป็นชื่อผู้ถือครอง)
        $rows = SurveyNormalizer::normalize([
            1 => ['สถานที่ติดตั้งอุปกรณ์', 'ชื่อเครื่องคอมพิวเตอร์ (Computer Name)', 'Serial number', 'MAC Address', 'ชนิดเครื่องคอมพิวเตอร์', 'ผู้รับผิดชอบ'],
            2 => ['กองบริการ', 'PC-1', 'SN-1', '', 'Desktop', 'ไม่พบข้อมูล'],
        ]);
        $this->assertArrayNotHasKey('rec_fname', $rows[2]['fields']);
    }

    public function test_edit_form_keeps_imported_values_not_in_dropdown(): void
    {
        $inv = $this->makeInventory($this->dep, ['inv_storage_type' => 'HDD+SSD', 'inv_os_version' => 'Windows 7']);
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->actingAs($admin)->get('/inventorys/' . $inv->id . '/edit')->assertOk()
            ->assertSee('"inv_storage_type":"HDD+SSD"', false)->assertSee('"inv_os_version":"Windows 7"', false);
    }

    /** 2.9.2: แม่แบบเป็น Excel · แถวตัวอย่างถูกข้าม · แก้แถวตัวอย่างเป็นข้อมูลจริงแล้วนำเข้าได้ */
    public function test_template_downloads_and_round_trips_through_import(): void
    {
        $res = $this->actingAs($this->sa)->get('/inventory_import/template')->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('medcas-import-template.xlsx', $res->headers->get('Content-Disposition'));
        // 2.15.16: หัวแผ่นแม่แบบใช้ชื่อระบบใหม่
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open(resource_path(\App\Http\Controllers\InventoryImportController::TEMPLATE_FILE)) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('&#183; MEDCAS ระบบรวบรวมครุภัณฑ์สายสื่อสาร</t>', $sheet);
        $this->assertStringNotContainsString('MEDFIX', $sheet);
        $src = resource_path(\App\Http\Controllers\InventoryImportController::TEMPLATE_FILE);

        // ไฟล์ตามที่ดาวน์โหลด: มีแต่แถวตัวอย่าง → ระบบข้าม ไม่มีอะไรให้นำเข้า
        $this->actingAs($this->sa)->post('/inventory_import', ['file' => new UploadedFile($src, 'medfix-import-template.xlsx', null, null, true)])
            ->assertSessionHasErrors('file');
        $this->assertSame(0, Inventory::where('inv_name', 'MED-SV-001-D')->count());

        // ผู้ใช้แก้ "ตัวอย่าง" เป็นลำดับ 1 → นำเข้าได้ 1 เครื่อง ค่าเลขยาว/เบอร์โทรไม่เพี้ยน
        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        copy($src, $path);
        $zip = new ZipArchive();
        $zip->open($path);
        $this->assertSame(SurveyNormalizer::EXAMPLE_MARK, \App\Support\Import\SpreadsheetReader::read($src, 'xlsx', 'COMPUTER')[5][0] ?? null);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $xml = preg_replace('/(<c r="A5"[^>]*>)<is><t>[^<]*<\/t><\/is>/', '<c r="A5" t="inlineStr"><is><t>1</t></is>', $xml, 1, $n);
        $this->assertSame(1, $n);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        $token = $this->upload(new UploadedFile($path, 'medfix-import-template.xlsx', null, null, true));
        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()->assertSee('ตรวจตัวอย่างก่อนนำเข้า');
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply");
        $inv = Inventory::where('inv_name', 'MED-SV-001-D')->firstOrFail();
        $this->assertSame('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', $inv->type->type_name);
        $this->assertSame('AA-BB-CC-DD-EE-FF', $inv->inv_mac_address);
        $this->assertSame('7021358450000', $inv->inv_rtaf_serial);
    }

    private function templateWithOneRow(): UploadedFile
    {
        $src = resource_path(\App\Http\Controllers\InventoryImportController::TEMPLATE_FILE);
        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        copy($src, $path);
        $zip = new ZipArchive();
        $zip->open($path);
        $xml = preg_replace('/(<c r="A5"[^>]*>)<is><t>[^<]*<\/t><\/is>/', '<c r="A5" t="inlineStr"><is><t>1</t></is>', $zip->getFromName('xl/worksheets/sheet1.xml'), 1);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        return new UploadedFile($path, 'medfix-import-template.xlsx', null, null, true);
    }

    /** 2.9.5: ทดลองนำเข้ากับฐานข้อมูลจริง → ได้ผลลัพธ์ แต่ไม่บันทึกอะไร · กดนำเข้าจริงต่อได้ */
    public function test_dry_run_reports_counts_and_writes_nothing(): void
    {
        $token = $this->upload($this->templateWithOneRow());
        $before = [Inventory::count(), DB::table('project')->count(), DB::table('inventory_brand')->count()];

        $this->actingAs($this->sa)->post("/inventory_import/{$token}/check")
            ->assertRedirect(route('inventory_import.preview', $token))
            ->assertSessionHas('importCheck', fn ($r) => $r['created'] === 1 && $r['dry_run'] === true);
        $this->assertSame($before, [Inventory::count(), DB::table('project')->count(), DB::table('inventory_brand')->count()]);
        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()->assertSee('id="impCheck"', false);

        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")->assertRedirect(route('inventory_import.index'));
        $this->assertSame($before[0] + 1, Inventory::count());
    }

    /** 2.9.5: ฐานข้อมูลปฏิเสธ → กลับหน้าตัวอย่างพร้อมเหตุผลภาษาไทย ไม่ใช่หน้า 500 และไม่โชว์ SQL */
    public function test_database_error_on_apply_is_explained_not_500(): void
    {
        $token = $this->upload($this->templateWithOneRow());
        $pdo = new \PDOException("SQLSTATE[HY000]: General error: 1364 Field 'inv_model' doesn't have a default value");
        $pdo->errorInfo = ['HY000', 1364, "Field 'inv_model' doesn't have a default value"];
        $boom = new \Illuminate\Database\QueryException('mysql', 'insert into `inventory` (...) values (secret)', [], $pdo);
        $this->mock(\App\Support\Import\SurveyImportPlanner::class, function ($m) use ($boom) {
            $m->shouldReceive('plan')->andReturn(['update' => [], 'create' => [['x']], 'skip' => [], 'not_in_file' => 0, 'rows' => 1]);
            $m->shouldReceive('apply')->andThrow($boom);
        });

        $res = $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")->assertRedirect(route('inventory_import.preview', $token));
        $res->assertSessionHas('importError', 'นำเข้าไม่สำเร็จ ระบบยกเลิกทั้งหมดแล้ว ข้อมูลเดิมไม่เปลี่ยน: ช่อง inv_model ในฐานข้อมูลห้ามว่าง');
        $this->assertStringNotContainsString('secret', (string) session('importError'));
    }

    /** แม่แบบต้องตรงกับระบบ: หัวตาราง = TEMPLATE_COLUMNS · dropdown ประเภท = ประเภทที่เปิดใช้ทั้งหมด */
    public function test_template_matches_system_columns_and_types(): void
    {
        $src = resource_path(\App\Http\Controllers\InventoryImportController::TEMPLATE_FILE);
        $sheet = \App\Support\Import\SpreadsheetReader::read($src, 'xlsx', 'COMPUTER');
        $header = array_values(array_filter($sheet[4] ?? [], fn ($v) => $v !== null && $v !== ''));
        $this->assertSame(array_column(\App\Http\Controllers\InventoryImportController::TEMPLATE_COLUMNS, 0), $header);

        $lists = \App\Support\Import\SpreadsheetReader::read($src, 'xlsx', 'รายการ');
        $types = [];
        foreach ($lists as $row => $cells) {
            if ($row > 1 && !empty($cells[0])) {
                $types[] = $cells[0];
            }
        }
        $active = DB::table('inventory_type')->where('is_active', true)->pluck('type_name')->all();
        sort($types);
        sort($active);
        $this->assertSame($active, $types, 'รายการประเภทในแม่แบบต้องตรงกับประเภทที่เปิดใช้ (สร้างแม่แบบใหม่ด้วย build_import_template.py)');
    }

    public function test_upload_page_explains_format_and_is_reached_from_the_asset_list(): void
    {
        $html = $this->actingAs($this->sa)->get('/inventory_import')->assertOk()->getContent();
        $this->assertStringContainsString('<h1>นำเข้าไฟล์</h1>', $html);
        $this->assertStringContainsString('aria-label="ขั้นตอนการนำเข้าไฟล์"', $html);
        $this->assertStringContainsString('<span class="imp-chip">Serial number</span>', $html);
        $this->assertStringContainsString(route('inventory_import.template'), $html);

        // 2.12.1: ไม่มีเมนูในแถบข้างแล้ว — เข้าจากปุ่มในหน้ารายการบัญชีสินทรัพย์ · breadcrumb พากลับหน้ารายการ
        $this->assertStringNotContainsString('<li class="nav-header">นำเข้าข้อมูล</li>', $html);
        $this->assertSame(0, substr_count($html, 'href="' . route('inventory_import.index') . '"'), 'ไม่มีลิงก์เมนูนำเข้าในแถบข้าง');
        $this->assertStringContainsString('<a href="/inventorys_index">รายการบัญชีสินทรัพย์</a>', $html);
    }

    // ---------- 2.13.0 จับคู่ยี่ห้อ/โครงการในไฟล์ กับของในระบบ ----------
    private function csvUpload(array $rows): string
    {
        $fh = fopen($path = tempnam(sys_get_temp_dir(), 'csv'), 'w');
        fputcsv($fh, self::HEADER);
        foreach ($rows as $r) {
            fputcsv($fh, $r);
        }
        fclose($fh);

        return $this->upload(new UploadedFile($path, 'survey.csv', null, null, true));
    }

    private function longProject(string $name): int
    {
        return $this->makeProject($name);
    }

    public function test_guess_projects_matches_short_names_by_year_and_keywords(): void
    {
        $p63 = $this->longProject('โครงการจัดหาคอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.ปี  63');
        $this->longProject('พัฒนาศักยภาพ พอ.63');
        $p62 = $this->longProject('โครงการคอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.2562');

        $map = \App\Support\Import\SurveyImportPlanner::guessProjects([
            'โครงการจัดหาคอมพิวเตอร์ปี 63',
            'คอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.2562',
            'พัฒนาศักยภาพด้านเทคโนโลยีสารสนเทศ ปี 66 และ 67',
            'โครงการใหม่จริง ๆ',
            'พัฒนาศักยภาพ พอ.63',
        ]);

        $this->assertSame('id:' . $p63, $map['โครงการจัดหาคอมพิวเตอร์ปี 63']);
        $this->assertSame('id:' . $p62, $map['คอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.2562']);
        $this->assertSame('new', $map['พัฒนาศักยภาพด้านเทคโนโลยีสารสนเทศ ปี 66 และ 67'], 'หลายปี → ไม่เดา');
        $this->assertSame('new', $map['โครงการใหม่จริง ๆ']);
        $this->assertArrayNotHasKey('พัฒนาศักยภาพ พอ.63', $map, 'ชื่อตรงตัวไม่ต้องจับคู่');
    }

    public function test_guess_brands_merges_company_suffixes(): void
    {
        $hp = DB::table('inventory_brand')->insertGetId(['brand_name' => 'HP']);
        $map = \App\Support\Import\SurveyImportPlanner::guessBrands(['Gigabyte Technology', 'Gigabyte', 'HP Inc.', 'hp', 'Venuz']);

        $this->assertSame('id:' . $hp, $map['hp inc.']);
        $this->assertSame('new', $map['gigabyte']);
        $this->assertSame('as:gigabyte', $map['gigabyte technology']);
        $this->assertSame('new', $map['venuz']);
        $this->assertArrayNotHasKey('hp', $map);
    }

    public function test_import_uses_mapped_project_and_brand_instead_of_creating_duplicates(): void
    {
        $long = $this->longProject('โครงการจัดหาคอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.ปี  63');
        $inv = $this->makeInventory($this->dep, ['inv_serial_number' => 'SN-OLD-63', 'project_id' => $long]);
        $projects = DB::table('project')->count();

        $token = $this->csvUpload([
            $this->row([2 => 'PC-OLD', 4 => 'SN-OLD-63', 10 => 'AA-BB-CC-DD-EE-10', 5 => 'Gigabyte Technology', 22 => 'โครงการจัดหาคอมพิวเตอร์ปี 63']),
            $this->row([2 => 'PC-NEW-A', 4 => 'SN-NEW-A', 10 => 'AA-BB-CC-DD-EE-11', 5 => 'Gigabyte', 22 => 'โครงการจัดหาคอมพิวเตอร์ปี 63']),
        ]);

        $html = $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()->getContent();
        $this->assertStringContainsString('id="impMapping"', $html);
        $this->assertMatchesRegularExpression('/<option value="id:' . $long . '" selected>/', $html);
        $this->assertStringContainsString('จะสร้างยี่ห้อใหม่ 1 · โครงการใหม่ 0', $html);

        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply")->assertRedirect(route('inventory_import.index'));

        $this->assertSame($projects, DB::table('project')->count(), 'ไม่สร้างโครงการซ้ำ');
        $this->assertSame($long, (int) $inv->fresh()->project_id, 'เครื่องเดิมยังอยู่โครงการเดิม');
        $this->assertSame($long, (int) Inventory::where('inv_serial_number', 'SN-NEW-A')->value('project_id'));
        $this->assertSame(1, DB::table('inventory_brand')->whereIn('brand_name', ['Gigabyte', 'Gigabyte Technology'])->count(), 'ยี่ห้อซ้ำรวมเป็นตัวเดียว');
        $this->assertSame('Gigabyte', DB::table('inventory_brand')->where('id', $inv->fresh()->inv_brand)->value('brand_name'));
    }

    public function test_user_can_change_mapping_to_create_new_and_invalid_values_fall_back(): void
    {
        $long = $this->longProject('โครงการจัดหาคอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.ปี  63');
        $token = $this->csvUpload([$this->row([2 => 'PC-X', 4 => 'SN-X', 10 => 'AA-BB-CC-DD-EE-12', 5 => 'Venuz', 22 => 'โครงการจัดหาคอมพิวเตอร์ปี 63'])]);

        // ลำดับใน map: projects[0] = โครงการในไฟล์, brands[0] = venuz · ค่าแปลกต้องกลายเป็น new
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/mapping", ['projects' => ['new'], 'brands' => ['id:999999']])
            ->assertRedirect(route('inventory_import.preview', $token));
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/mapping", ['projects' => ['as:โครงการจัดหาคอมพิวเตอร์ปี 63'], 'brands' => ['as:venuz']]);
        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertSee('จะสร้างยี่ห้อใหม่ 1 · โครงการใหม่ 1');

        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply");
        $new = Inventory::where('inv_serial_number', 'SN-X')->firstOrFail();
        $this->assertNotSame($long, (int) $new->project_id);
        $this->assertSame('โครงการจัดหาคอมพิวเตอร์ปี 63', DB::table('project')->where('id', $new->project_id)->value('project_name'));
    }

    public function test_mapping_is_superadmin_only(): void
    {
        $token = $this->csvUpload([$this->row([2 => 'PC-Y', 4 => 'SN-Y', 10 => 'AA-BB-CC-DD-EE-13'])]);
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->actingAs($admin)->post("/inventory_import/{$token}/mapping", ['projects' => ['new']])
            ->assertRedirect(route('users.notpermission'));
    }

    public function test_upload_from_before_mapping_still_works(): void
    {
        $long = $this->longProject('โครงการจัดหาคอมพิวเตอร์และอุปกรณ์ต่อพ่วงเพื่อเพิ่มประสิทธิภาพการทำงาน พอ.ปี  63');
        $token = $this->csvUpload([$this->row([2 => 'PC-Z', 4 => 'SN-Z', 10 => 'AA-BB-CC-DD-EE-14', 22 => 'โครงการจัดหาคอมพิวเตอร์ปี 63'])]);
        $path = "survey-imports/{$token}.json";
        $data = json_decode(Storage::disk('local')->get($path), true);
        unset($data['project_map'], $data['brand_map']);   // แบบไฟล์ที่อัปโหลดบน 2.12.x
        Storage::disk('local')->put($path, json_encode($data, JSON_UNESCAPED_UNICODE));

        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()
            ->assertSee('<option value="id:' . $long . '" selected>', false);
        $this->assertArrayHasKey('project_map', json_decode(Storage::disk('local')->get($path), true));
    }

    // ---------- 2.14.0 คีย์ซ้ำกันในไฟล์ที่ตรงกับของเดิม ต้องไม่สร้างใหม่ ----------
    public function test_rows_sharing_a_key_that_matches_existing_are_skipped_not_created(): void
    {
        $old = $this->makeInventory($this->dep, ['inv_serial_number' => 'SN-DUP-OLD', 'inv_mac_address' => null]);
        $before = Inventory::count();
        $token = $this->csvUpload([
            $this->row([2 => 'PC-DUP-1', 4 => 'SN-DUP-OLD', 10 => 'AA-BB-CC-DD-EE-31']),
            $this->row([2 => 'PC-DUP-2', 4 => 'SN-DUP-OLD', 10 => 'AA-BB-CC-DD-EE-32']),
            $this->row([2 => 'PC-VM', 4 => 'SN-VM-1', 10 => '02-50-41-00-00-01']),
            $this->row([2 => 'PC-VM2', 4 => 'SN-VM-2', 10 => '02-50-41-00-00-01']),
        ]);
        $this->actingAs($this->sa)->get("/inventory_import/{$token}")->assertOk()
            ->assertSee('Serial/MAC ซ้ำกับแถวอื่นในไฟล์ และตรงกับรายการเดิม #' . $old->id);
        $this->actingAs($this->sa)->post("/inventory_import/{$token}/apply");

        $this->assertSame($before + 2, Inventory::count(), 'สร้างแค่ 2 เครื่องที่ MAC กลางเหมือนกัน (ไม่ถือว่าซ้ำ) · 2 แถวที่ Serial ตรงของเดิมถูกข้าม');
        $this->assertSame(0, Inventory::whereIn('inv_name', ['PC-DUP-1', 'PC-DUP-2'])->count());
    }
}
