<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Medfix;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — ตรวจทั้งระบบ 2026-12-08 → แก้ใน 2.9.0
 * บั๊ก 1–8 + คำให้ตรงกัน + ปีติดตั้งเป็น พ.ศ.
 */
class SystemSweepFixesTest extends TestCase
{
    use MedfixDatabase;

    private $sv;
    private $xx;
    private Inventory $inv;
    private Inventory $invX;
    private User $admin;
    private User $user;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sv = $this->makeDepartment('SV', ['gong' => 'กองบริการ', 'panag' => 'แผนกธุรการ']);
        $this->xx = $this->makeDepartment('XX', ['gong' => 'กองอื่น']);
        $this->inv = $this->makeInventory($this->sv, ['inv_setup_year' => '2024-03-15']);
        $this->invX = $this->makeInventory($this->xx);
        $this->admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->user = $this->makeUser(['user']);
        $this->super = $this->makeUser(['user', 'admin', 'superadmin', 'SV', 'XX']);
        DB::table('issue')->insert(['id' => 2, 'issue_name' => 'Windows boot ไม่ขึ้น', 'issue_detail' => '-', 'inv_type' => 1]);
        DB::table('solving')->insert(['id' => 2, 'solving_title' => 'ลง Windows ใหม่']);
    }

    private function job(Inventory $inv, int $status = 0): Medfix
    {
        return Medfix::create([
            'inv_id' => $inv->id, 'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ผู้แจ้ง', 'medfix_owner_lname' => 'สมมติ',
            'medfix_user_id' => $this->admin->id, 'medfix_user_org' => $inv->rec_organize, 'medfix_detail' => 'เปิดไม่ติด',
            'medfix_tel' => '0', 'medfix_pic' => 0, 'medfix_ticket_date' => now(), 'medfix_technician_user_id' => $this->admin->id,
            'issue_id' => 1, 'solving_id' => 1, 'medfix_technician_comment' => '-', 'medfix_upgrade_equipment' => 1,
            'medfix_upgrade_detail' => 0, 'medfix_status' => $status, 'medfix_date' => now(),
        ]);
    }

    private function reportPayload(): array
    {
        return ['medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ก', 'medfix_owner_lname' => 'ข',
            'department_id1' => $this->sv->id, 'medfix_detail' => 'จอดับ', 'medfix_tel' => '0800000000'];
    }

    // ---------- บั๊ก 1: ลบโครงการที่ยังมีสินทรัพย์ไม่ได้ ----------
    public function test_project_with_inventory_cannot_be_deleted_by_any_route(): void
    {
        $pid = $this->inv->project_id;
        $this->actingAs($this->super)->get("/projects/{$pid}/delete")->assertOk()
            ->assertSee('id="projectInUse"', false)->assertDontSee('ยืนยันการลบ</a>', false);
        $this->actingAs($this->super)->delete("/projects_confirm/{$pid}")->assertRedirect(route('projects.index'));
        $this->actingAs($this->super)->delete("/projects/{$pid}")->assertRedirect(route('projects.index'));
        $this->assertDatabaseHas('project', ['id' => $pid]);
        $this->assertDatabaseHas('inventory', ['id' => $this->inv->id]);

        $empty = $this->makeProject('ว่าง');
        $this->actingAs($this->super)->get("/projects/{$empty}/delete")->assertSee('ยืนยันการลบ</a>', false);
        $this->actingAs($this->super)->delete("/projects_confirm/{$empty}");
        $this->assertDatabaseMissing('project', ['id' => $empty]);
    }

    // ---------- บั๊ก 2: ปุ่มออกจากระบบหน้าค้นหา ----------
    public function test_search_page_logout_button_posts_to_logout(): void
    {
        $html = $this->actingAs($this->user)->get('/inventory_search')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<form[^>]*id="searchSignout"[^>]*method="POST"[^>]*action="[^"]*\/logout"/', $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    // ---------- บั๊ก 3: ผู้ใช้เครื่อง = คนล่าสุด ----------
    public function test_latest_device_user_is_shown_and_prefilled(): void
    {
        $this->actingAs($this->user)->post('/regismedfix', ['prefix' => 1, 'fname' => 'คนแรก', 'lname' => 'ก', 'department_id2' => $this->sv->id, 'inv_id' => $this->inv->id]);
        $this->travel(1)->minutes();
        $this->actingAs($this->user)->post('/regismedfix', ['prefix' => 1, 'fname' => 'คนล่าสุด', 'lname' => 'ข', 'department_id2' => $this->sv->id, 'inv_id' => $this->inv->id]);

        $html = $this->actingAs($this->user)->get("/inventory/{$this->inv->id}")->assertOk()->getContent();
        $this->assertStringContainsString('value="คนล่าสุด"', $html);
        $this->assertStringNotContainsString('value="คนแรก"', $html);
        $this->assertMatchesRegularExpression('/id="deviceUser">.*?คนล่าสุด ข/s', $html);
    }

    // ---------- บั๊ก 4: ปิดงานต้องใช้ค่าในรายการ ----------
    public function test_closejob_rejects_values_outside_lists_and_redirects_to_its_inventory(): void
    {
        $j = $this->job($this->inv);
        $this->actingAs($this->admin)->put("/closejob/{$j->id}", ['issue' => 2, 'solving' => 2, 'status' => 9])->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->put("/closejob/{$j->id}", ['issue' => 999, 'solving' => 2, 'status' => 1])->assertSessionHasErrors('issue');
        $this->actingAs($this->admin)->put("/closejob/{$j->id}", ['issue' => 2, 'solving' => 999, 'status' => 1])->assertSessionHasErrors('solving');
        $this->assertSame(0, (int) Medfix::find($j->id)->medfix_status);

        // ไม่ส่ง inv_id มาก็กลับหน้าเครื่องของงานนี้ได้ (เดิม 500)
        $this->actingAs($this->admin)->put("/closejob/{$j->id}", ['issue' => 2, 'solving' => 2, 'status' => 1])
            ->assertRedirect(route('inventory', $this->inv->id));
        $this->assertSame(1, (int) Medfix::find($j->id)->medfix_status);
    }

    // ---------- บั๊ก 5: แจ้งซ่อมซ้ำไม่ได้ระหว่างมีงานค้าง ----------
    public function test_cannot_open_second_repair_while_one_is_open(): void
    {
        $this->job($this->inv, 0);
        $this->actingAs($this->user)->put("/storemedfix/{$this->inv->id}", $this->reportPayload())
            ->assertRedirect(route('inventory', $this->inv->id));
        $this->assertSame(1, Medfix::where('inv_id', $this->inv->id)->where('medfix_status', 0)->count());

        // ปิดงานแล้ว แจ้งใหม่ได้
        Medfix::where('inv_id', $this->inv->id)->update(['medfix_status' => 1]);
        $this->actingAs($this->user)->put("/storemedfix/{$this->inv->id}", $this->reportPayload());
        $this->assertSame(1, Medfix::where('inv_id', $this->inv->id)->where('medfix_status', 0)->count());
    }

    // ---------- บั๊ก 6: พิมพ์ QR หลายรายการ ----------
    public function test_multi_qr_handles_missing_ids_and_other_units(): void
    {
        $this->actingAs($this->admin)->get('/inventorys/mulqr')->assertRedirect(route('inventorys.index'));
        $this->actingAs($this->admin)->get('/inventorys/mulqr?ids=99999')->assertRedirect(route('inventorys.index'));
        $this->actingAs($this->admin)->get('/inventorys/mulqr?ids=abc,0')->assertRedirect(route('inventorys.index'));
        $this->actingAs($this->admin)->get("/inventorys/mulqr?ids={$this->invX->id}")->assertRedirect(route('inventorys.index'));

        $own = $this->actingAs($this->admin)->get("/inventorys/mulqr?ids={$this->inv->id},{$this->invX->id}")->assertOk()->getContent();
        $this->assertStringContainsString($this->inv->inv_rtaf_serial, $own);
        $this->assertStringNotContainsString($this->invX->inv_rtaf_serial, $own);

        $all = $this->actingAs($this->super)->get("/inventorys/mulqr?ids={$this->inv->id},{$this->invX->id}")->assertOk()->getContent();
        $this->assertStringContainsString($this->invX->inv_rtaf_serial, $all);
    }

    // ---------- บั๊ก 7: รหัสเครื่องที่ไม่มีอยู่ ----------
    public function test_report_and_register_unknown_inventory_are_rejected(): void
    {
        $this->actingAs($this->user)->put('/storemedfix/99999', $this->reportPayload())->assertNotFound();
        $this->actingAs($this->user)->post('/regismedfix', ['prefix' => 1, 'fname' => 'ก', 'lname' => 'ข', 'inv_id' => 99999])
            ->assertSessionHasErrors('inv_id');
        $this->assertSame(0, DB::table('personal_has_inv')->where('inv_id', 99999)->count());
    }

    // ---------- บั๊ก 8: URL เก่า ----------
    public function test_legacy_project_edit_url_goes_back_to_list(): void
    {
        $this->actingAs($this->super)->get('/projects_edit?id=' . $this->inv->project_id)->assertRedirect(route('projects.index'));
    }

    // ---------- ปีติดตั้ง พ.ศ. ----------
    public function test_setup_date_helpers(): void
    {
        $this->assertSame('2024-03-15', beInputToDate('15/03/2567'));
        $this->assertSame('2024-03-05', beInputToDate('5-3-2567'));
        $this->assertSame('2024-03-15', beInputToDate('2024-03-15'));
        $this->assertNull(beInputToDate(''));
        $this->assertFalse(beInputToDate('15/03/2024'), 'ปี ค.ศ. ในช่อง พ.ศ. ต้องไม่ผ่าน');
        $this->assertFalse(beInputToDate('31/02/2567'));
        $this->assertSame('15/03/2567', dateToBeInput('2024-03-15'));
        $this->assertSame('', dateToBeInput('0000-00-00'));
        $this->assertSame('ไม่ระบุ', thaiDateBE(null));
        $this->assertSame('15 มี.ค. 2567', thaiDateBE('2024-03-15'));
    }

    public function test_setup_date_is_shown_and_saved_as_buddhist_year(): void
    {
        $edit = $this->actingAs($this->admin)->get("/inventorys/{$this->inv->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('วันที่ติดตั้ง (ปี พ.ศ.)', $edit);
        $this->assertStringContainsString('value="15/03/2567"', $edit);

        $list = $this->actingAs($this->admin)->get('/inventorys_index')->getContent();
        $this->assertStringContainsString('data-order="2024-03-15">15/03/2567</td>', $list);
        $this->actingAs($this->user)->get("/inventory/{$this->inv->id}")->assertSee('15 มี.ค. 2567');

        $payload = array_merge($this->inv->only(['project_id', 'inv_type', 'inv_brand', 'inv_model', 'inv_rtaf_serial', 'inv_serial_number', 'inv_name', 'rec_prefix', 'rec_fname', 'rec_lname']), [
            'rec_organize' => (string) $this->sv->id, 'rec_prefix' => '1', 'inv_setup_year' => '01/10/2568',
        ]);
        $this->actingAs($this->admin)->put("/inventorys/{$this->inv->id}", $payload)->assertSessionHasNoErrors();
        $this->assertSame('2025-10-01', substr((string) $this->inv->fresh()->inv_setup_year, 0, 10));

        $this->actingAs($this->admin)->from("/inventorys/{$this->inv->id}/edit")
            ->put("/inventorys/{$this->inv->id}", array_merge($payload, ['inv_setup_year' => '2025-13-40']))
            ->assertSessionHasErrors('inv_setup_year');
        $this->assertSame('2025-10-01', substr((string) $this->inv->fresh()->inv_setup_year, 0, 10));
    }

    // ---------- คำให้ตรงกัน ----------
    public function test_terms_are_consistent_across_pages(): void
    {
        $pages = [
            [$this->admin, '/dashboard'], [$this->admin, '/inventorys_index'], [$this->admin, '/inventorys_create'],
            [$this->admin, "/inventorys/{$this->inv->id}/edit"], [$this->admin, '/medfix'], [$this->user, "/inventory/{$this->inv->id}"],
            [$this->user, '/inventory_search'], [$this->super, '/problem_solving_create'], [$this->super, '/problem_issue_create'],
            [$this->super, '/department.create'], [$this->super, '/inventory_types/regroup'], [$this->admin, "/inventorys/{$this->inv->id}/qr"],
        ];
        $banned = ['ครุภัณฑ์ — MEDFIX+', 'ข้อมูลครุภัณฑ์', 'ค้นหาครุภัณฑ์', 'ประเภทครุภัณฑ์', 'คุรุภัณฑ์', 'เวอร์ชั่น', 'เลข macaddress',
            'ข้อมูลผู้รับ', 'รายชื่อผู้รับ', 'บุคคลอ้างอิง', 'เจ้าของเครื่อง', 'ผู้ใช้(เจ้าของ)', 'หน่วย/สังกัด', 'ลงทะเบียนผู้ถือครอง',
            'ปี ค.ศ.', 'วิธีการแก้ไข', 'วิธีแก้ไขปัญหา', 'ปัญหาการซ่อม', 'ผลการตรวจสอบพบว่า', 'แก้ปัญหาโดย', 'print QR', 'Medfix+',
            'RTAF-Number', 'RTAF SN', 'Serial No', 'นะจ๊ะ', 'เเ'];
        foreach ($pages as [$u, $url]) {
            $html = $this->actingAs($u)->get($url)->assertOk()->getContent();
            $html = preg_replace('/<!--.*?-->/s', '', $html);
            foreach ($banned as $w) {
                $this->assertStringNotContainsString($w, $html, "พบคำเก่า \"$w\" ที่ $url");
            }
        }
        // หน้าเพิ่ม/แก้ไข/รายการ ใช้คำเดียวกัน
        $this->actingAs($this->admin)->get('/inventorys_create')->assertSee('เลขครุภัณฑ์')->assertSee('ข้อมูลผู้ถือครอง')->assertSee('หน่วยผู้ใช้');
        $this->actingAs($this->admin)->get('/inventorys_index')->assertSee('<th>MAC Address</th>', false)->assertSee('ประเภทการใช้งาน')->assertSee('เครือข่ายที่ใช้');
        $this->actingAs($this->user)->get("/inventory/{$this->inv->id}")->assertSee('ผู้ถือครอง')->assertSee('ผู้ใช้เครื่อง')->assertSee('ลงทะเบียนผู้ใช้เครื่อง');
    }
}
