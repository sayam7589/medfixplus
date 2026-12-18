<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Medfix;
use App\Models\NetworkDiagram;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.15.10 — แก้ 7 ข้อจาก QA เดิน UI บน production (Log อุซางิ แถว 286–292)
 * 1 แท็บภาพรวมโปรไฟล์ว่างเปล่า · 2 แถบเลื่อนแท็บกลุ่ม · 3 สีแท็บ/ปุ่มลงทะเบียน · 4 ปุ่มส่งออกภาษาอังกฤษ
 * 5 ตารางผังเครือข่ายบนมือถือ · 6 เมนูย่อยตัดบรรทัด · 7 ตัวกรองแดชบอร์ดบนมือถือ
 */
class UiFix21510Test extends TestCase
{
    use MedfixDatabase;

    private $dep;
    private $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMedfixDatabase();
        $this->dep = $this->makeDepartment('SV', ['gong' => 'กองบังคับการ']);
        $this->super = $this->makeUser(['user', 'admin', 'superadmin', 'SV']);
    }

    private function job(Inventory $inv, int $status, $date, int $issue = 1): Medfix
    {
        return Medfix::create([
            'inv_id' => $inv->id, 'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ผู้แจ้ง', 'medfix_owner_lname' => 'สมมติ',
            'medfix_user_id' => $this->super->id, 'medfix_user_org' => $inv->rec_organize, 'medfix_detail' => 'เปิดไม่ติด',
            'medfix_tel' => '0', 'medfix_pic' => 0, 'medfix_ticket_date' => $date, 'medfix_technician_user_id' => $this->super->id,
            'issue_id' => $issue, 'solving_id' => 1, 'medfix_technician_comment' => '-', 'medfix_upgrade_equipment' => 1,
            'medfix_upgrade_detail' => 0, 'medfix_status' => $status, 'medfix_date' => $date,
        ]);
    }

    private function profile(Inventory $inv): string
    {
        return $this->actingAs($this->super)->get(route('inventory', $inv->id, false))->assertOk()->getContent();
    }

    public function test_profile_overview_counts_closed_repairs_from_every_year(): void
    {
        $inv = $this->makeInventory($this->dep, ['inv_name' => 'PC-OV-01']);
        $this->job($inv, 1, now()->subYear());           // ปีก่อน — เดิมไม่ถูกนับ
        DB::table('issue')->insert(['id' => 2, 'issue_name' => 'Windows boot ไม่ขึ้น', 'issue_detail' => '-', 'inv_type' => 1]);
        $this->job($inv, 1, now()->subYears(2), 2);
        $this->job($inv, 0, now());                       // งานค้าง ไม่นับในสรุป

        $html = $this->profile($inv);
        $this->assertStringContainsString('งานซ่อมที่ปิดแล้วทั้งหมด <b>2</b> งาน', $html);
        $this->assertStringContainsString('id="repairsDonutChart"', $html);
        $this->assertStringContainsString('Windows boot ไม่ขึ้น', $html);
        $this->assertStringContainsString('รอตรวจสอบ', $html);
        $this->assertMatchesRegularExpression('/<th scope="row">1<\/th>/', $html, 'ลำดับเริ่มที่ 1');
        $this->assertDoesNotMatchRegularExpression('/<th scope="row">0<\/th>/', $html);
        $this->assertStringContainsString('50%', $html);
        $this->assertStringNotContainsString('ยังไม่มีงานซ่อมที่ปิดแล้ว', $html);
    }

    public function test_profile_overview_shows_message_when_no_closed_repair(): void
    {
        $inv = $this->makeInventory($this->dep, ['inv_name' => 'PC-OV-02']);
        $pending = $this->job($inv, 0, now());            // งานค้าง ยังไม่ปิด

        $html = $this->profile($inv);
        $this->assertStringContainsString('ยังไม่มีงานซ่อมที่ปิดแล้วของเครื่องนี้', $html);
        $this->assertStringNotContainsString('<canvas id="repairsDonutChart"', $html);
        // ตัวแปร $repair (ฟอร์มปิดงาน) ต้องไม่ถูกลูปสรุปปัญหาเขียนทับ
        $this->assertStringContainsString(route('closejob', $pending->id), $html);
    }

    public function test_profile_tabs_use_theme_and_register_button_is_one_line(): void
    {
        $inv = $this->makeInventory($this->dep, ['inv_name' => 'PC-OV-03']);
        $html = $this->profile($inv);
        $this->assertStringContainsString('nav nav-pills mf-pills', $html);
        $this->assertStringNotContainsString('ลงทะเบียน<br>ผู้ใช้เครื่อง', $html);

        $css = file_get_contents(public_path('css/medfix-theme.css'));
        $this->assertStringContainsString('.mf-pills .nav-link.active', $css);
        $this->assertMatchesRegularExpression('/\.mf-seg\s*\{[^}]*overflow-y:\s*hidden/', $css, 'แถบแท็บกลุ่มไม่มีแถบเลื่อนแนวตั้ง');
        $this->assertStringContainsString('.mf-stack-sm td[data-label]::before', $css);
        $this->assertStringContainsString('.main-sidebar .nav-treeview > .nav-item > .nav-link > p { white-space: nowrap', $css);
    }

    public function test_export_buttons_are_thai_and_print_is_not_called_pdf(): void
    {
        $views = ['medfix/index', 'medfix/edit', 'projects/index', 'projects/delete', 'users/permission_index',
            'inventory/brands', 'department/create', 'problem/issue', 'problem/solving'];
        foreach ($views as $v) {
            $src = file_get_contents(resource_path("views/{$v}.blade.php"));
            $this->assertStringNotContainsString('Export to Excel', $src, $v);
            $this->assertStringNotContainsString("text: 'PDF'", $src, $v);
            $this->assertStringNotContainsString('"buttons": ["excel"', $src, $v);
            $this->assertStringContainsString('ส่งออก Excel', $src, $v);
        }
        $html = $this->actingAs($this->super)->get('/inventory_brands_create')->assertOk()->getContent();
        $this->assertStringContainsString('ส่งออก Excel', $html);
        $this->assertStringContainsString("extend: 'print', text: '<i class=\"fas fa-print\" aria-hidden=\"true\"></i> พิมพ์'", $html);
    }

    public function test_network_diagram_table_stacks_on_mobile(): void
    {
        NetworkDiagram::create(['department_id' => $this->dep->id, 'note' => 'ผังชั้น 1', 'file_path' => 'network-diagrams/x.pdf',
            'original_name' => 'floor1.pdf', 'mime' => 'application/pdf', 'size' => 10, 'uploaded_by' => $this->super->id]);
        $html = $this->actingAs($this->super)->get('/network_diagrams')->assertOk()->getContent();
        $this->assertStringContainsString('mf-stack-sm', $html);
        foreach (['ผัง', 'หน่วยงาน', 'หมายเหตุ', 'ผู้อัปโหลด', 'แก้ไขล่าสุด', 'จัดการ'] as $label) {
            $this->assertStringContainsString('data-label="' . $label . '"', $html, $label);
        }
    }

    public function test_dashboard_filter_labels_stay_with_their_selects(): void
    {
        $html = $this->actingAs($this->super)->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<span class="mf-pair">.*?<label for="gongSelect".*?<select id="gongSelect".*?<\/select>\s*<\/span>/s', $html);
        $this->assertMatchesRegularExpression('/<span class="mf-pair">\s*<label for="groupSelect".*?<select id="groupSelect".*?<\/select>\s*<\/span>/s', $html);
    }
}
