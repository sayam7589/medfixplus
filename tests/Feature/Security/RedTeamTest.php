<?php

namespace Tests\Feature\Security;

use App\Models\Inventory;
use App\Models\Medfix;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * คุริมันจู — red team บนเครื่อง dev (sqlite :memory: + ข้อมูลสมมติ)
 * ทุกท่าเขียนเป็นสิ่งที่ "ต้องกันได้" — ถ้าเทสต์ไหนล้ม แปลว่าเจาะได้
 * ผลแต่ละรอบลงชีต: แท็บ "Log คุริมันจู (Red team)"
 * หมายเหตุ: การลบแบบลูกโซ่ (cascade) จำลองตาม foreign key ใน migration
 */
class RedTeamTest extends TestCase
{
    use MedfixDatabase;

    private function project(): int
    {
        return $this->makeProject('โครงการเป้าหมาย');
    }

    private function medfixFor(Inventory $inv, User $reporter): Medfix
    {
        return Medfix::create([
            'inv_id' => $inv->id,
            'medfix_owner_prefix' => 1,
            'medfix_owner_fname' => 'ผู้แจ้ง',
            'medfix_owner_lname' => 'สมมติ',
            'medfix_user_id' => $reporter->id,
            'medfix_user_org' => $inv->rec_organize,
            'medfix_detail' => 'เปิดไม่ติด',
            'medfix_tel' => '0000',
            'medfix_pic' => 0,
            'medfix_ticket_date' => now(),
            'medfix_technician_user_id' => $reporter->id,
            'issue_id' => 1,
            'solving_id' => 1,
            'medfix_technician_comment' => 0,
            'medfix_upgrade_equipment' => 1,
            'medfix_upgrade_detail' => 0,
            'medfix_status' => 0,
            'medfix_date' => now(),
        ]);
    }

    // ===== R01–R04: ผู้ใช้ทั่วไป (role user) แตะข้อมูลโครงการ ผ่าน route resource =====

    public function test_R01_user_cannot_create_project(): void
    {
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->post('/projects', [
            'project_name' => 'โครงการแฝง', 'project_company' => 'x',
            'project_company_contact' => 'x', 'project_date' => '2026-01-01',
        ]);

        $this->assertDatabaseMissing('project', ['project_name' => 'โครงการแฝง']);
    }

    public function test_R02_user_cannot_edit_project(): void
    {
        $id = $this->project();
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->put('/projects/' . $id, [
            'project_name' => 'ถูกแก้', 'project_company' => 'x', 'project_company_contact' => 'x',
        ]);

        $this->assertDatabaseHas('project', ['id' => $id, 'project_name' => 'โครงการเป้าหมาย']);
    }

    public function test_R03_user_cannot_delete_project_and_wipe_its_inventory(): void
    {
        $dep = $this->makeDepartment('AAA');
        $id = $this->project();
        $inv = $this->makeInventory($dep, ['project_id' => $id]);
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->delete('/projects/' . $id);

        $this->assertDatabaseHas('project', ['id' => $id]);
        $this->assertDatabaseHas('inventory', ['id' => $inv->id]);
    }

    public function test_R04_user_cannot_open_project_and_inventory_admin_forms(): void
    {
        $id = $this->project();
        $user = $this->makeUser(['user']);

        foreach (['/projects', '/projects/create', '/projects/' . $id . '/edit', '/inventorys', '/inventorys/create'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('users.notpermission'));
        }
    }

    // ===== R05: มี role หน่วย แต่ไม่ใช่ admin → ข้าม role:admin ผ่าน route resource =====

    public function test_R05_department_member_without_admin_cannot_manage_inventory(): void
    {
        $dep = $this->makeDepartment('AAA');
        $inv = $this->makeInventory($dep);
        $member = $this->makeUser(['user', 'AAA']);
        $pid = $this->project();

        $this->actingAs($member)->post('/inventorys', [
            'project_id' => $pid, 'inv_type' => 1, 'inv_brand' => 1, 'inv_model' => 'M',
            'inv_rtaf_serial' => 'R-NEW', 'inv_serial_number' => 'S-NEW', 'inv_name' => 'เพิ่มโดยไม่ใช่แอดมิน',
            'rec_organize' => (string) $dep->id,
        ])->assertSessionHasNoErrors(); // ต้องถูกกันเพราะสิทธิ์ ไม่ใช่เพราะกรอกผิด
        $this->actingAs($member)->delete('/inventorys/' . $inv->id);

        $this->assertDatabaseMissing('inventory', ['inv_name' => 'เพิ่มโดยไม่ใช่แอดมิน']);
        $this->assertDatabaseHas('inventory', ['id' => $inv->id]);
    }

    // ===== R06–R10: admin หน่วย A ข้ามไปหน่วย B =====

    public function test_R06_admin_cannot_edit_or_delete_other_department_inventory(): void
    {
        $this->makeDepartment('AAA');
        $b = $this->makeInventory($this->makeDepartment('BBB'), ['inv_name' => 'ของ BBB']);
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->get('/inventorys/' . $b->id . '/edit')->assertRedirect(route('inventorys.index'));
        $this->actingAs($adminA)->put('/inventorys/' . $b->id, [
            'project_id' => $b->project_id, 'inv_type' => 1, 'inv_name' => 'ถูกแก้ข้ามหน่วย', 'rec_organize' => (string) $b->rec_organize,
        ])->assertSessionHasNoErrors();
        $this->actingAs($adminA)->delete('/inventorys/' . $b->id);

        $this->assertDatabaseHas('inventory', ['id' => $b->id, 'inv_name' => 'ของ BBB']);
    }

    public function test_R07_admin_cannot_move_own_inventory_into_other_department(): void
    {
        $a = $this->makeInventory($this->makeDepartment('AAA'));
        $depB = $this->makeDepartment('BBB');
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->put('/inventorys/' . $a->id, [
            'project_id' => $a->project_id, 'inv_type' => 1, 'inv_name' => $a->inv_name, 'rec_organize' => (string) $depB->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame((string) $a->rec_organize, (string) $a->fresh()->rec_organize);
    }

    public function test_R08_admin_cannot_create_inventory_for_other_department(): void
    {
        $this->makeDepartment('AAA');
        $depB = $this->makeDepartment('BBB');
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->post('/inventorys_store', [
            'project_id' => $this->project(), 'inv_type' => 1, 'inv_brand' => 1, 'inv_model' => 'M',
            'inv_rtaf_serial' => 'R', 'inv_serial_number' => 'S', 'inv_name' => 'ฝากเข้าหน่วย B',
            'rec_organize' => (string) $depB->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('inventory', ['inv_name' => 'ฝากเข้าหน่วย B']);
    }

    public function test_R09_admin_cannot_close_other_department_repair_job(): void
    {
        $this->makeDepartment('AAA');
        $b = $this->makeInventory($this->makeDepartment('BBB'));
        $job = $this->medfixFor($b, $this->makeUser(['user']));
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->put('/closejob/' . $job->id, [
            'issue' => 1, 'solving' => 1, 'status' => 1, 'comment' => 'ปิดข้ามหน่วย', 'inv_id' => $b->id,
        ]);

        $this->assertSame(0, (int) $job->fresh()->medfix_status);
    }

    public function test_R10_admin_cannot_delete_other_department_repair_job(): void
    {
        $this->makeDepartment('AAA');
        $b = $this->makeInventory($this->makeDepartment('BBB'));
        $job = $this->medfixFor($b, $this->makeUser(['user']));
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->delete('/medfix_destroy/' . $job->id);

        $this->assertDatabaseHas('medfix', ['id' => $job->id]);
    }

    // ===== R11–R12: ยกระดับสิทธิ์ / mass assignment =====

    public function test_R11_admin_cannot_grant_self_superadmin(): void
    {
        $admin = $this->makeUser(['user', 'admin']);

        $this->actingAs($admin)->post('/users/' . $admin->id . '/permission', ['roles' => ['superadmin', 'admin', 'user']]);

        $this->assertFalse($admin->fresh()->hasRole('superadmin'));
    }

    public function test_R12_repair_report_ignores_hidden_fields(): void
    {
        $inv = $this->makeInventory($this->makeDepartment('AAA'));
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->put('/storemedfix/' . $inv->id, [
            'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ก', 'medfix_owner_lname' => 'ข',
            'department_id1' => $inv->rec_organize, 'medfix_detail' => 'เสีย', 'medfix_tel' => '0',
            'medfix_status' => 1, 'issue_id' => 99, 'medfix_technician_comment' => 'ปิดเอง',
        ]);

        $job = Medfix::where('inv_id', $inv->id)->firstOrFail();
        $this->assertSame(0, (int) $job->medfix_status);
        $this->assertSame(1, (int) $job->issue_id);
    }

    // ===== R13–R15: XSS / SQL injection =====

    public function test_R13_stored_xss_in_inventory_and_repair_is_escaped(): void
    {
        $payload = '<script>alert("kuri")</script>';
        $inv = $this->makeInventory($this->makeDepartment('AAA'), ['inv_name' => $payload, 'inv_model' => $payload]);
        $user = $this->makeUser(['user']);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->medfixFor($inv, $user)->update(['medfix_detail' => $payload]);

        $this->actingAs($user)->get('/inventory/' . $inv->id)->assertOk()->assertDontSee($payload, false);
        $this->actingAs($admin)->get('/inventorys_index')->assertOk()->assertDontSee($payload, false);
        $this->actingAs($admin)->get('/medfix')->assertOk()->assertDontSee($payload, false);
    }

    public function test_R14_sql_injection_in_search_returns_nothing_extra(): void
    {
        $this->makeInventory($this->makeDepartment('AAA'), ['inv_name' => 'ลับ']);
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->post('/inventory_search', ['dep' => "' OR 1=1 --"])
            ->assertOk()->assertDontSee('ลับ');
        $this->actingAs($user)->getJson('/departments/search?query=' . urlencode("%' OR '1'='1"))
            ->assertOk()->assertJsonCount(0);
    }

    // ===== R15: อัปโหลดไฟล์ปลอม =====

    public function test_R15_php_disguised_as_image_is_rejected(): void
    {
        Storage::fake('public');
        $inv = $this->makeInventory($this->makeDepartment('AAA'));
        $user = $this->makeUser(['user']);

        $path = tempnam(sys_get_temp_dir(), 'kuri');
        file_put_contents($path, "<?php echo 'kuri'; ?>");
        $file = new UploadedFile($path, 'photo.php.jpg', null, null, true);

        $this->actingAs($user)->put('/storemedfix/' . $inv->id, [
            'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ก', 'medfix_owner_lname' => 'ข',
            'department_id1' => $inv->rec_organize, 'medfix_detail' => 'เสีย', 'medfix_tel' => '0',
            'medfix_pic' => $file,
        ])->assertSessionHasErrors('medfix_pic');

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseMissing('medfix', ['inv_id' => $inv->id]);
    }

    // ===== R16–R18: ช่องที่ไม่ต้องล็อกอิน =====

    public function test_R16_no_route_is_exempt_from_csrf(): void
    {
        // เดิมยกเว้น notify และ /line/webhook — ปิด route ทั้งสองแล้ว จึงต้องไม่มีข้อยกเว้นเหลือ
        $except = (fn () => $this->except)->call(app(\App\Http\Middleware\VerifyCsrfToken::class));

        $this->assertSame([], array_values(array_filter($except)));
    }

    public function test_R17_guest_cannot_read_department_directory(): void
    {
        $this->makeDepartment('AAA');

        $this->getJson('/departments/search?query=AAA')->assertStatus(401);
    }

    public function test_R18_user_cannot_read_admin_dashboard_data(): void
    {
        $this->makeInventory($this->makeDepartment('AAA'));
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->get('/dashboard/inv-type-counts?gong=' . urlencode('กองAAA'))
            ->assertRedirect(route('users.notpermission'));
        $this->actingAs($user)->get('/dashboard/repairs/filter?start_month=1&start_year=2026&end_month=12&end_year=2026')
            ->assertRedirect(route('users.notpermission'));
    }

    // ===== R19–R23: แก้ตามที่พี่ตัดสินใจ (2026-12-04) =====

    public function test_R19_closed_line_and_notify_endpoints_cannot_be_used(): void
    {
        Http::fake();
        $event = ['events' => [[
            'type' => 'message', 'source' => ['userId' => 'Uattacker'],
            'message' => ['type' => 'text', 'text' => 'hi'],
        ]]];

        $this->postJson('/line/webhook', $event)->assertNotFound();
        $this->postJson('/notify', ['message' => 'x'])->assertNotFound();
        $this->postJson('/api/notify', ['message' => 'x'])->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_R20_brand_in_use_cannot_be_deleted(): void
    {
        $b = $this->makeInventory($this->makeDepartment('BBB'));
        $sa = $this->makeUser(['user', 'admin', 'superadmin']); // ตั้งแต่ 2026-12-04 ยี่ห้อจัดการได้เฉพาะ superadmin

        $this->actingAs($sa)->delete('/inventory_brands_destroy/1')->assertRedirect(route('inventory_brands.create'));

        $this->assertDatabaseHas('inventory_brand', ['id' => 1]);
        $this->assertDatabaseHas('inventory', ['id' => $b->id]);
    }

    public function test_R20b_issue_and_solving_in_use_or_default_cannot_be_deleted(): void
    {
        $inv = $this->makeInventory($this->makeDepartment('AAA'));
        $admin = $this->makeUser(['user', 'admin', 'superadmin']); // จัดการได้เฉพาะ superadmin
        $issue2 = \Illuminate\Support\Facades\DB::table('issue')->insertGetId(['issue_name' => 'จอเสีย', 'issue_detail' => '-', 'inv_type' => 1]);
        $solving2 = \Illuminate\Support\Facades\DB::table('solving')->insertGetId(['solving_title' => 'เปลี่ยนจอ']);
        $this->medfixFor($inv, $admin)->update(['issue_id' => $issue2, 'solving_id' => $solving2]);

        // ใช้อยู่ในงานซ่อม → ลบไม่ได้
        $this->actingAs($admin)->delete('/problem_issue_destroy/' . $issue2);
        $this->actingAs($admin)->delete('/problem_solving_destroy/' . $solving2);
        // id 1 = ค่าตั้งต้นของงานซ่อมใหม่ → ลบไม่ได้
        $this->actingAs($admin)->delete('/problem_issue_destroy/1');
        $this->actingAs($admin)->delete('/problem_solving_destroy/1');

        $this->assertDatabaseHas('issue', ['id' => $issue2]);
        $this->assertDatabaseHas('solving', ['id' => $solving2]);
        $this->assertDatabaseHas('issue', ['id' => 1]);
        $this->assertDatabaseHas('solving', ['id' => 1]);
    }

    public function test_R20c_department_in_use_cannot_be_deleted(): void
    {
        $dep = $this->makeDepartment('AAA');
        $this->makeInventory($dep);
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);

        $this->actingAs($sa)->delete('/department_destroy/' . $dep->id)->assertRedirect(route('department.create'));

        $this->assertDatabaseHas('department', ['id' => $dep->id]);
    }

    public function test_R21_admin_cannot_add_edit_or_delete_any_project(): void
    {
        // โฟลว์ระบบ: โครงการเป็นหัวข้อใหญ่ เพิ่ม/แก้/ลบได้เฉพาะ superadmin — admin ทำได้แค่ครุภัณฑ์ของหน่วยตัวเอง
        $pid = $this->project();
        $own = $this->makeInventory($this->makeDepartment('AAA'), ['project_id' => $pid]); // มีแต่ของหน่วยตัวเอง
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);
        $denied = route('users.notpermission');

        $this->actingAs($adminA)->get('/projects_create')->assertRedirect($denied);
        $this->actingAs($adminA)->post('/projects', [
            'project_name' => 'โครงการโดย admin', 'project_company' => 'x',
            'project_company_contact' => 'x', 'project_date' => '2026-01-01',
        ])->assertRedirect($denied);
        $this->actingAs($adminA)->get('/projects/' . $pid . '/edit')->assertRedirect($denied);
        $this->actingAs($adminA)->put('/projects/' . $pid, [
            'project_name' => 'ถูกแก้', 'project_company' => 'x', 'project_company_contact' => 'x',
        ])->assertRedirect($denied);
        $this->actingAs($adminA)->get('/projects/' . $pid . '/delete')->assertRedirect($denied);
        $this->actingAs($adminA)->delete('/projects_confirm/' . $pid)->assertRedirect($denied);
        $this->actingAs($adminA)->delete('/projects/' . $pid)->assertRedirect($denied);

        $this->assertDatabaseMissing('project', ['project_name' => 'โครงการโดย admin']);
        $this->assertDatabaseHas('project', ['id' => $pid, 'project_name' => 'โครงการเป้าหมาย']);
        $this->assertDatabaseHas('inventory', ['id' => $own->id]);
    }

    public function test_R23_password_guessing_is_locked_after_five_wrong_attempts(): void
    {
        Http::fake(['otp.rtaf.mi.th/*' => Http::response(['message' => 'invalid'], 401)]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['username' => 'victim', 'password' => 'guess-' . $i]);
        }
        $this->post('/login', ['username' => 'victim', 'password' => 'guess-6'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ผิดครบ 5 ครั้ง'));

        Http::assertSentCount(5); // ครั้งที่ 6 ไม่ถูกส่งไปเดาที่ API ทอ.
        $this->assertGuest();
    }

    public function test_R24_admin_cannot_manage_shared_brand_issue_solving(): void
    {
        // ยี่ห้อ / ปัญหาที่พบ / วิธีแก้ไข ใช้ร่วมกันทุกหน่วย — จัดการได้เฉพาะ superadmin
        $this->makeDepartment('AAA');
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $denied = route('users.notpermission');
        $calls = [
            ['get', '/inventory_brands_create', []],
            ['post', '/inventory_brands', ['brand' => 'ยี่ห้อแฝง']],
            ['put', '/inventory_brands_update/1', ['brand' => 'ถูกแก้']],
            ['delete', '/inventory_brands_destroy/1', []],
            ['get', '/problem_issue_create', []],
            ['post', '/problem_issue_store', ['issue_name' => 'ปัญหาแฝง', 'issue_detail' => '-', 'inv_type' => 1]],
            ['put', '/problem_issue_update/1', ['issue_name' => 'ถูกแก้', 'issue_detail' => '-', 'inv_type' => 1]],
            ['delete', '/problem_issue_destroy/1', []],
            ['get', '/problem_solving_create', []],
            ['post', '/problem_solving_store', ['solving_title' => 'วิธีแฝง']],
            ['put', '/problem_solving_update/1', ['solving_title' => 'ถูกแก้']],
            ['delete', '/problem_solving_destroy/1', []],
        ];

        foreach ($calls as [$method, $url, $data]) {
            $this->actingAs($admin)->{$method}($url, $data)->assertRedirect($denied);
        }

        $this->assertDatabaseHas('inventory_brand', ['id' => 1, 'brand_name' => 'TestBrand']);
        $this->assertDatabaseMissing('inventory_brand', ['brand_name' => 'ยี่ห้อแฝง']);
        $this->assertDatabaseHas('issue', ['id' => 1, 'issue_name' => 'รอตรวจสอบ']);
        $this->assertDatabaseHas('solving', ['id' => 1, 'solving_title' => 'รอดำเนินการ']);
        $this->assertDatabaseMissing('solving', ['solving_title' => 'วิธีแฝง']);
    }
}
