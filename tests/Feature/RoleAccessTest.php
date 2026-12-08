<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — หน้าที่แต่ละ role ต้องเปิดได้ / ต้องถูกกัน (ผ่าน role middleware ของระบบ)
 * ข้อมูลทั้งหมดเป็นข้อมูลสมมติบน sqlite :memory:
 */
class RoleAccessTest extends TestCase
{
    use MedfixDatabase;

    private const USER_PAGES = ['/inventory_search'];

    private const ADMIN_PAGES = [
        '/dashboard', '/medfix', '/inventorys_index', '/inventorys_create',
        '/projects_index',
    ];

    private const SUPERADMIN_PAGES = [
        '/department.create', '/users/permission', '/projects_create', '/projects/create',
        '/inventory_brands_create', '/problem_issue_create', '/problem_solving_create',
    ];

    public function test_user_can_open_user_pages_and_inventory_profile(): void
    {
        $dep = $this->makeDepartment('AAA');
        $inv = $this->makeInventory($dep);
        $user = $this->makeUser(['user']);

        foreach (self::USER_PAGES as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
        $this->actingAs($user)->get('/inventory/' . $inv->id)->assertOk()->assertSee($inv->inv_name);
    }

    public function test_user_is_blocked_from_admin_and_superadmin_pages(): void
    {
        $user = $this->makeUser(['user']);

        foreach (array_merge(self::ADMIN_PAGES, self::SUPERADMIN_PAGES) as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('users.notpermission'));
        }
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $this->makeDepartment('AAA');
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_is_blocked_from_superadmin_pages(): void
    {
        $admin = $this->makeUser(['user', 'admin']);

        foreach (self::SUPERADMIN_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertRedirect(route('users.notpermission'));
        }
    }

    public function test_superadmin_can_open_superadmin_pages(): void
    {
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);

        foreach (self::SUPERADMIN_PAGES as $url) {
            $this->actingAs($sa)->get($url)->assertOk();
        }
    }

    public function test_admin_sees_only_own_department_inventory(): void
    {
        $mine = $this->makeInventory($this->makeDepartment('AAA'), ['inv_name' => 'เครื่องของ AAA']);
        $other = $this->makeInventory($this->makeDepartment('BBB'), ['inv_name' => 'เครื่องของ BBB']);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($admin)->get('/inventorys_index')
            ->assertOk()
            ->assertSee($mine->inv_name)
            ->assertDontSee($other->inv_name);
    }

    public function test_menu_hides_admin_links_from_user(): void
    {
        $user = $this->makeUser(['user']);
        $html = $this->actingAs($user)->get('/inventory_search')->assertOk()->getContent();

        $this->assertStringNotContainsString(route('users.permissions.index'), $html, 'user ไม่ควรเห็นเมนูจัดการสิทธิ์');
    }

    // ---------- ตรวจซ้ำหลังแก้ช่องโหว่ (ของที่ admin ต้องยังใช้ได้) ----------

    public function test_superadmin_can_create_edit_and_delete_project(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'superadmin']);

        $this->actingAs($admin)->post('/projects', [
            'project_name' => 'โครงการใหม่', 'project_company' => 'x',
            'project_company_contact' => 'x', 'project_date' => '2026-01-01',
        ])->assertRedirect(route('projects.index'));
        $id = \App\Models\Project::where('project_name', 'โครงการใหม่')->value('id');

        $this->actingAs($admin)->get('/projects/' . $id . '/edit')->assertOk();
        $this->actingAs($admin)->put('/projects/' . $id, [
            'project_name' => 'แก้แล้ว', 'project_company' => 'x', 'project_company_contact' => 'x',
        ])->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('project', ['id' => $id, 'project_name' => 'แก้แล้ว']);
    }

    public function test_admin_can_still_edit_own_department_inventory(): void
    {
        $inv = $this->makeInventory($this->makeDepartment('AAA'));
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($admin)->get('/inventorys/' . $inv->id . '/edit')->assertOk();
        $this->actingAs($admin)->put('/inventorys/' . $inv->id, [
            'project_id' => $inv->project_id, 'inv_type' => 1, 'inv_name' => 'ชื่อใหม่', 'rec_organize' => (string) $inv->rec_organize,
        ])->assertRedirect(route('inventorys.index'));
        $this->assertSame('ชื่อใหม่', $inv->fresh()->inv_name);
    }

    public function test_admin_can_still_close_own_department_repair_job(): void
    {
        $inv = $this->makeInventory($this->makeDepartment('AAA'));
        $reporter = $this->makeUser(['user']);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($reporter)->put('/storemedfix/' . $inv->id, [
            'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ก', 'medfix_owner_lname' => 'ข',
            'department_id1' => $inv->rec_organize, 'medfix_detail' => 'เสีย', 'medfix_tel' => '0',
        ])->assertRedirect(route('inventory', $inv->id));
        $job = \App\Models\Medfix::where('inv_id', $inv->id)->firstOrFail();

        $this->actingAs($admin)->put('/closejob/' . $job->id, [
            'issue' => 1, 'solving' => 1, 'status' => 1, 'inv_id' => $inv->id,
        ])->assertRedirect(route('inventory', $inv->id));
        $this->assertSame(1, (int) $job->fresh()->medfix_status);
    }

    public function test_logged_in_user_can_still_search_departments(): void
    {
        $this->makeDepartment('AAA');
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->getJson('/departments/search?query=AAA')->assertOk()->assertJsonCount(1);
    }

    public function test_admin_can_still_load_dashboard_charts(): void
    {
        $this->makeInventory($this->makeDepartment('AAA'));
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($admin)->getJson('/dashboard/inv-type-counts?gong=' . urlencode('กองAAA'))
            ->assertOk()->assertJsonPath('data.0', 1);
        $this->actingAs($admin)->getJson('/dashboard/repairs/filter?start_month=1&start_year=2026&end_month=12&end_year=2026')
            ->assertOk();
    }

    // ---------- 4 หน้าที่เคยตอบ 500 ----------

    public function test_inventory_detail_page_works_for_own_department(): void
    {
        $inv = $this->makeInventory($this->makeDepartment('AAA'), ['inv_model' => 'รุ่นทดสอบ']);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($admin)->get('/inventorys/' . $inv->id)
            ->assertOk()
            ->assertSee('TestBrand')          // แสดงชื่อยี่ห้อ ไม่ใช่เลข id
            ->assertSee('รุ่นทดสอบ')
            ->assertSee(route('inventory', $inv->id), false); // QR ชี้ไปหน้าประวัติครุภัณฑ์
    }

    public function test_inventory_detail_page_blocks_other_department(): void
    {
        $this->makeDepartment('AAA');
        $b = $this->makeInventory($this->makeDepartment('BBB'));
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->get('/inventorys/' . $b->id)->assertRedirect(route('inventorys.index'));
    }

    public function test_show_and_edit_without_id_go_back_to_list(): void
    {
        $admin = $this->makeUser(['user', 'admin']);

        $this->actingAs($admin)->get('/inventorys_show')->assertRedirect(route('inventorys.index'));
        $this->actingAs($admin)->get('/inventorys_edit')->assertRedirect(route('inventorys.index'));
    }

    public function test_inventory_by_org_type_chart_returns_counts(): void
    {
        $a = $this->makeDepartment('AAA');
        $this->makeInventory($a);
        $this->makeInventory($a);
        $this->makeInventory($this->makeDepartment('BBB'));
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        // 2.8.2: admin เห็นเฉพาะกองของหน่วยตัวเอง · superadmin เห็นทุกกอง
        $this->actingAs($admin)->getJson('/charts/inventory-by-org-type')
            ->assertOk()
            ->assertJsonPath('labels', ['กองAAA'])
            ->assertJsonPath('datasets.0.data', [2]);
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $this->actingAs($super)->getJson('/charts/inventory-by-org-type')
            ->assertOk()
            ->assertJsonPath('labels', ['กองAAA', 'กองBBB'])
            ->assertJsonPath('datasets.0.label', 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน')
            ->assertJsonPath('datasets.0.data', [2, 1]);

        $user = $this->makeUser(['user']);
        $this->actingAs($user)->get('/charts/inventory-by-org-type')->assertRedirect(route('users.notpermission'));
    }

    // ---------- ลบโครงการ / ข้อมูลตั้งต้น (ของที่ต้องยังลบได้) ----------

    public function test_admin_sees_project_list_read_only(): void
    {
        $pid = $this->makeProject('โครงการให้ดู');
        $admin = $this->makeUser(['user', 'admin']);
        $html = $this->actingAs($admin)->get('/projects_index')->assertOk()->assertSee('โครงการให้ดู')->getContent();

        $this->assertStringNotContainsString(route('projects.edit', $pid), $html, 'admin ไม่ควรเห็นปุ่มแก้ไขโครงการ');
        $this->assertStringNotContainsString(route('projects.delete', $pid), $html, 'admin ไม่ควรเห็นปุ่มลบโครงการ');
        $this->assertStringNotContainsString('/projects_create', $html, 'admin ไม่ควรเห็นเมนูเพิ่มโครงการ');

        $sa = $this->makeUser(['user', 'admin', 'superadmin']);
        $html = $this->actingAs($sa)->get('/projects_index')->assertOk()->getContent();
        $this->assertStringContainsString(route('projects.edit', $pid), $html);
        $this->assertStringContainsString('/projects_create', $html);
    }

    public function test_superadmin_can_delete_project_across_departments(): void
    {
        $this->makeDepartment('AAA');
        $pid = $this->makeProject();
        $this->makeInventory($this->makeDepartment('BBB'), ['project_id' => $pid]);
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);

        // 2.9.0: โครงการที่ยังมีสินทรัพย์ลบไม่ได้ (FK cascade จะลบสินทรัพย์ทั้งโครงการตาม)
        $this->actingAs($sa)->delete('/projects/' . $pid)->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('project', ['id' => $pid]);

        // โครงการว่าง superadmin ลบได้ตามเดิม
        $empty = $this->makeProject('โครงการว่าง');
        $this->actingAs($sa)->delete('/projects/' . $empty)->assertRedirect(route('projects.index'));
        $this->assertDatabaseMissing('project', ['id' => $empty]);
    }

    public function test_unused_brand_issue_solving_department_can_still_be_deleted(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'superadmin']);
        $brand = \Illuminate\Support\Facades\DB::table('inventory_brand')->insertGetId(['brand_name' => 'ไม่มีใครใช้']);
        $issue = \Illuminate\Support\Facades\DB::table('issue')->insertGetId(['issue_name' => 'x', 'issue_detail' => '-', 'inv_type' => 1]);
        $solving = \Illuminate\Support\Facades\DB::table('solving')->insertGetId(['solving_title' => 'x']);
        $dep = $this->makeDepartment('ZZZ');

        $this->actingAs($admin)->delete('/inventory_brands_destroy/' . $brand);
        $this->actingAs($admin)->delete('/problem_issue_destroy/' . $issue);
        $this->actingAs($admin)->delete('/problem_solving_destroy/' . $solving);
        $this->actingAs($admin)->delete('/department_destroy/' . $dep->id);

        $this->assertDatabaseMissing('inventory_brand', ['id' => $brand]);
        $this->assertDatabaseMissing('issue', ['id' => $issue]);
        $this->assertDatabaseMissing('solving', ['id' => $solving]);
        $this->assertDatabaseMissing('department', ['id' => $dep->id]);
    }

    public function test_admin_menu_hides_superadmin_only_items(): void
    {
        $this->makeDepartment('AAA');
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $html = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();

        foreach (['inventory_brands.create', 'problem_issue.create', 'problem_solving.create', 'department.create', 'users.permissions.index'] as $name) {
            $this->assertStringNotContainsString('href="' . route($name) . '"', $html, "admin ไม่ควรเห็นเมนู {$name}");
        }
        $this->assertStringContainsString('href="/inventorys_index"', $html, 'admin ต้องยังเห็นเมนูบัญชีสินทรัพย์');

        $sa = $this->makeUser(['user', 'admin', 'superadmin']);
        $html = $this->actingAs($sa)->get('/inventorys_index')->assertOk()->getContent();
        foreach (['inventory_brands.create', 'problem_issue.create', 'problem_solving.create', 'department.create', 'users.permissions.index'] as $name) {
            $this->assertStringContainsString('href="' . route($name) . '"', $html, "superadmin ต้องเห็นเมนู {$name}");
        }
    }

    public function test_department_page_shows_division_and_short_name_columns(): void
    {
        $this->makeDepartment('วพอ.กศ1', ['gong' => 'วิทยาลัยพยาบาลทหารอากาศ', 'panag' => 'กองการศึกษา', 'fay' => 'ฝ่ายหนึ่ง']);
        $this->makeDepartment('วพอ.กศ2', ['gong' => 'วิทยาลัยพยาบาลทหารอากาศ', 'panag' => 'กองการศึกษา', 'fay' => 'ฝ่ายสอง']);
        $this->makeDepartment('ไม่มีกอง', ['gong' => '', 'panag' => null]);
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);

        $html = $this->actingAs($sa)->get('/department.create')->assertOk()
            ->assertSee('ฝ่าย</th>', false)->assertSee('ชื่อย่อ (role)')
            ->assertSee('ฝ่ายหนึ่ง')->assertSee('ฝ่ายสอง')->assertSee('วพอ.กศ1')->assertSee('วพอ.กศ2')
            ->getContent();

        // ทุกแถวต้องมี 6 ช่องเท่าหัวตาราง (DataTables จะเพี้ยนถ้าไม่เท่า) และแถวที่ไม่มีกองไม่ถูกพิมพ์
        preg_match('#<tbody>(.*)</tbody>#s', $html, $m);
        preg_match_all('#<tr>(.*?)</tr>#s', preg_replace('#<form.*?</form>#s', '', $m[1]), $rows);
        $this->assertCount(2, $rows[1]);
        foreach ($rows[1] as $row) {
            $this->assertSame(6, substr_count($row, '<td'));
        }
    }
}
