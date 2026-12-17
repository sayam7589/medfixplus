<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Medfix;
use App\Models\NetworkDiagram;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — 2.11.0 หัวหน้า + ภาพประกอบ + การ์ดสรุปทั้งระบบ
 * ทุกหน้าในเมนูต้องเปิดได้ (200) มีหัวหน้าแบบใหม่ ตัวเลขการ์ดตรงกับข้อมูล และไม่รั่วข้อมูลหน่วยอื่นให้ admin
 */
class PageHeroTest extends TestCase
{
    use MedfixDatabase;

    protected $sv;
    protected $kb;
    protected $super;
    protected $admin;
    protected $inv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSystem();
    }

    protected function seedSystem(): void
    {
        $this->sv = $this->makeDepartment('SV', ['gong' => 'กองบังคับการ', 'panag' => 'แผนกธุรการ']);
        $this->kb = $this->makeDepartment('KB', ['gong' => 'กองเวชศาสตร์ป้องกัน', 'panag' => 'แผนกอาชีวเวชกรรม']);
        $this->super = $this->makeUser(['user', 'admin', 'superadmin', 'SV', 'KB']);
        $this->admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->makeUser(['user']);

        $p = $this->makeProject('โครงการจัดซื้อคอมพิวเตอร์ ปี 2569');
        $this->makeProject('โครงการว่าง');
        DB::table('inventory_brand')->insert([['brand_name' => 'Dell'], ['brand_name' => 'HP']]);
        $dell = DB::table('inventory_brand')->where('brand_name', 'Dell')->value('id');
        $office = $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน');
        for ($i = 0; $i < 6; $i++) {
            $inv = $this->makeInventory($i < 4 ? $this->sv : $this->kb, [
                'project_id' => $p, 'inv_brand' => $dell, 'inv_type' => $office,
                'inv_name' => sprintf('MED-HQ-%03d-D', 900 + $i), 'inv_status' => $i === 5 ? 0 : 1,
            ]);
            $this->inv ??= $inv;
            if ($i < 3) {
                $this->job($inv, [0, 1, 3][$i]);
            }
            if ($i === 4) {
                $this->job($inv, 0);
            }
        }
        NetworkDiagram::create(['department_id' => $this->sv->id, 'note' => 'ผังชั้น 1', 'file_path' => 'network-diagrams/x.pdf',
            'original_name' => 'floor1.pdf', 'mime' => 'application/pdf', 'size' => 10, 'uploaded_by' => $this->super->id]);
    }

    protected function job(Inventory $inv, int $status): Medfix
    {
        return Medfix::create([
            'inv_id' => $inv->id, 'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ผู้แจ้ง', 'medfix_owner_lname' => 'สมมติ',
            'medfix_user_id' => $this->super->id, 'medfix_user_org' => $inv->rec_organize, 'medfix_detail' => 'เปิดไม่ติด',
            'medfix_tel' => '0', 'medfix_pic' => 0, 'medfix_ticket_date' => now(), 'medfix_technician_user_id' => $this->super->id,
            'issue_id' => 1, 'solving_id' => 1, 'medfix_technician_comment' => '-', 'medfix_upgrade_equipment' => 1,
            'medfix_upgrade_detail' => 0, 'medfix_status' => $status, 'medfix_date' => now(),
        ]);
    }

    /** [URL, ภาพประกอบที่คาด (null = หัวหน้าแบบย่อ)] — ทุกหน้าในเมนูของ superadmin */
    protected function pages(): array
    {
        $id = $this->inv->id;
        $pid = $this->inv->project_id;

        return [
            'dashboard' => ['/dashboard', 'dashboard'],
            'inventory-list' => ['/inventorys_index', 'assets'],
            'inventory-create' => ['/inventorys_create', null],
            'inventory-edit' => ["/inventorys/{$id}/edit", null],
            'inventory-show' => ["/inventorys/{$id}", null],
            'repairs' => ['/medfix', 'repair'],
            'projects' => ['/projects_index', 'project'],
            'project-create' => ['/projects/create', null],
            'project-edit' => ["/projects/{$pid}/edit", null],
            'project-delete' => ["/projects/{$pid}/delete", null],
            'brands' => ['/inventory_brands_create', 'brand'],
            'issues' => ['/problem_issue_create', 'problem'],
            'solvings' => ['/problem_solving_create', 'problem'],
            'units' => ['/department.create', 'unit'],
            'diagrams' => ['/network_diagrams', 'network'],
            'diagram-create' => ['/network_diagrams/create', null],
            'import' => ['/inventory_import', 'import'],
            'regroup' => ['/inventory_types/regroup', null],
            'users' => ['/users/permission', 'users'],
            'user-edit' => ["/users/{$this->admin->id}/permission", null],
        ];
    }

    public function test_every_page_opens_with_the_new_header(): void
    {
        foreach ($this->pages() as $name => [$url, $art]) {
            $html = $this->actingAs($this->super)->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/class="mf-page-hero( is-compact)?"/', $html), "$name: หัวหน้าแบบใหม่ 1 อัน");
            $this->assertLessThan(strpos($html, '<h1'), strpos($html, 'class="mf-page-hero'), "$name: ชื่อหน้า (h1 แรก) อยู่ในหัวหน้าแบบใหม่ ไม่เหลือหัวหน้าแบบเดิม");
            $this->assertStringContainsString('class="breadcrumb"', $html, "$name: มี breadcrumb");
            $this->assertStringNotContainsString('&amp;quot;', $html, "$name: ไม่มีอักขระหนีซ้อน");
            // 2.12.1: URL ในสคริปต์ต้องไม่ผูก http://โดเมน — production ได้ http:// จาก route() และ Cloudflare แก้ให้เฉพาะลิงก์ใน HTML
            preg_match_all('#<script\b[^>]*>(.*?)</script>#is', $html, $js);
            $inline = preg_replace('#text: "' . preg_quote(url('/inventory'), '#') . '/\d+"#', '', implode("\n", $js[1])); // ข้อความใน QR ต้องเป็น URL เต็ม (สติกเกอร์ที่พิมพ์แล้ว)
            $this->assertStringNotContainsString(rtrim(url('/'), '/') . '/', $inline, "$name: สคริปต์ใช้ URL แบบ relative");
            if ($art) {
                $this->assertSame(1, substr_count($html, 'class="mf-page-hero-art" width="260" height="149"'), "$name: ภาพประกอบ 1 ภาพ ขนาดกำหนดในตัว");
            } else {
                $this->assertStringContainsString('mf-page-hero is-compact', $html, "$name: หน้าฟอร์มใช้หัวหน้าแบบย่อ");
                $this->assertStringNotContainsString('mf-page-hero-art', $html, "$name: หน้าฟอร์มไม่มีภาพประกอบ");
            }
        }
    }

    private function kpis(string $html): array
    {
        preg_match_all('#<h3 class="mf-kpi-value">([^<]*)</h3>#u', $html, $m);

        return array_map('trim', $m[1]);
    }

    /** 2.15.5 — การ์ดสรุปเหลือเฉพาะหน้าแดชบอร์ด (พี่สั่ง: หน้าอื่นรก) */
    public function test_summary_cards_only_on_dashboard(): void
    {
        foreach (['/medfix', '/projects_index', '/inventory_brands_create', '/department.create', '/users/permission', '/network_diagrams', '/problem_issue_create', '/problem_solving_create', '/inventorys_index'] as $url) {
            $html = $this->actingAs($this->super)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('class="mf-kpi', $html, $url);
            $this->assertStringNotContainsString('mf-kpi-row', $html, $url);
        }
        $this->assertNotEmpty($this->kpis($this->actingAs($this->super)->get('/dashboard')->assertOk()->getContent()), 'แดชบอร์ดยังมีการ์ดสรุป');
    }

    /** 2.11.1: ออกจากระบบ (แถบข้าง + เมนูมุมขวา) ต้องถามยืนยันก่อน ไม่ submit ทันที และแถบข้างเป็นสีแดง */
    public function test_logout_asks_for_confirmation(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'role="button" data-logout>'), 'แถบข้าง + เมนูมุมขวา');
        $this->assertStringContainsString('<li class="nav-item mf-logout">', $html);
        $this->assertStringNotContainsString("getElementById('signout').submit()", $html, 'ไม่ส่งฟอร์มทันทีโดยไม่ถาม');
        $this->assertStringContainsString("title: 'ออกจากระบบ?'", $html);
        $this->assertStringContainsString('vendor\/sweetalert\/sweetalert.all.js', $html, 'โหลด SweetAlert ให้เองถ้าหน้านั้นยังไม่มี');
    }
}
