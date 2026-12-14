<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\PersonalHasInv;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.12.6 แก้ทุกข้อที่อุซางิเจอตอนทดสอบทุก module บน production (2026-12-14)
 * ข้อมูลทั้งหมดเป็นข้อมูลสมมติบน sqlite :memory:
 */
class QaRoundFixesTest extends TestCase
{
    use MedfixDatabase;

    private Department $dep;
    private $super;
    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMedfixDatabase();
        $this->dep = $this->makeDepartment('AAA');
        $this->super = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
        $this->admin = $this->makeUser(['user', 'admin', 'AAA']);
    }

    private function assetPayload(array $over = []): array
    {
        return array_merge([
            'inv_name' => 'เครื่องที่พิมพ์ใหม่', 'project_id' => (string) $this->makeProject(), 'inv_type' => '1', 'inv_brand' => '1',
            'inv_model' => 'รุ่นที่พิมพ์', 'inv_rtaf_serial' => 'RTAF-TYPED', 'inv_serial_number' => 'SN-TYPED',
            'rec_prefix' => '1', 'rec_fname' => 'สมชาย', 'rec_lname' => 'ใจดี', 'rec_personal_tel' => '081-111-1111',
            'rec_organize' => (string) $this->dep->id, 'inv_setup_year' => '15/03/2567',
        ], $over);
    }

    // ---------- ข้อ 17: อัปโหลดไฟล์โครงการ ----------
    public function test_project_file_is_stored_privately_and_downloadable(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('สัญญา โครงการ.pdf', 20, 'application/pdf');

        $this->actingAs($this->super)->post('/projects', [
            'project_name' => 'โครงการมีไฟล์', 'project_company' => 'บ.ทดสอบ', 'project_company_contact' => '000',
            'project_date' => '2026-12-14', 'project_file' => $file,
        ])->assertRedirect(route('projects.index'))->assertSessionHasNoErrors();

        $project = Project::where('project_name', 'โครงการมีไฟล์')->firstOrFail();
        $this->assertStringStartsWith('project_files/', $project->project_file);
        $this->assertStringEndsWith('_สัญญา-โครงการ.pdf', $project->project_file);
        Storage::disk('local')->assertExists($project->project_file);

        $this->actingAs($this->admin)->get("/projects/{$project->id}/file")
            ->assertOk();
        $this->assertStringContainsString("filename*=utf-8''" . rawurlencode('สัญญา-โครงการ.pdf'), (string) $this->actingAs($this->admin)->get("/projects/{$project->id}/file")->headers->get('Content-Disposition'));
        $this->actingAs($this->super)->get("/projects/{$project->id}/edit")
            ->assertSee("/projects/{$project->id}/file", false)->assertSee('สัญญา-โครงการ.pdf');
    }

    public function test_project_edit_replaces_file_and_keeps_it_when_none_uploaded(): void
    {
        Storage::fake('local');
        $id = $this->makeProject('โครงการแก้ไฟล์');
        $base = ['project_name' => 'โครงการแก้ไฟล์', 'project_company' => 'บ.', 'project_company_contact' => '0', 'project_date' => '2026-01-01'];

        $this->actingAs($this->super)->put("/projects/{$id}", $base + ['project_file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $first = Project::find($id)->project_file;
        Storage::disk('local')->assertExists($first);

        $this->actingAs($this->super)->put("/projects/{$id}", $base + ['project_detail' => 'แก้แค่ข้อความ'])->assertSessionHasNoErrors();
        $this->assertSame($first, Project::find($id)->project_file);
        $this->assertSame('แก้แค่ข้อความ', Project::find($id)->project_detail);

        $this->actingAs($this->super)->put("/projects/{$id}", $base + ['project_file' => UploadedFile::fake()->create('b.pdf', 5, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $second = Project::find($id)->project_file;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
    }

    public function test_project_rejects_wrong_file_type_with_thai_message(): void
    {
        Storage::fake('local');
        $id = $this->makeProject('โครงการไฟล์ผิด');

        $this->actingAs($this->super)->from("/projects/{$id}/edit")->put("/projects/{$id}", [
            'project_name' => 'ชื่อใหม่', 'project_company' => 'บ.', 'project_company_contact' => '0',
            'project_file' => UploadedFile::fake()->create('evil.php', 1, 'text/x-php'),
        ])->assertRedirect("/projects/{$id}/edit")->assertSessionHasErrors(['project_file' => 'ไฟล์โครงการ ต้องเป็นไฟล์ชนิด pdf, jpg, jpeg, png, doc, docx, xls, xlsx']);

        $this->assertSame('โครงการไฟล์ผิด', Project::find($id)->project_name);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_old_plain_filename_shows_note_and_download_redirects(): void
    {
        $id = $this->makeProject('โครงการเก่า');
        DB::table('project')->where('id', $id)->update(['project_file' => 'เอกสารเก่า.pdf']);

        $this->actingAs($this->super)->get("/projects/{$id}/edit")->assertSee('บันทึกไว้แค่ชื่อ ไม่มีไฟล์ในระบบ');
        $this->actingAs($this->super)->get("/projects/{$id}/file")->assertRedirect(route('projects.edit', $id));
    }

    public function test_project_file_download_is_admin_only(): void
    {
        $id = $this->makeProject();
        $this->actingAs($this->makeUser(['user']))->get("/projects/{$id}/file")->assertRedirect(route('users.notpermission'));
    }

    // ---------- ข้อ 15, 20: แจ้งทุกข้อที่ผิดเป็นภาษาไทย ----------
    public function test_asset_form_lists_every_missing_field_in_thai(): void
    {
        $this->actingAs($this->admin)->from('/inventorys_create')->post('/inventorys', ['inv_name' => 'มีแค่ชื่อ'])
            ->assertRedirect('/inventorys_create')
            ->assertSessionHasErrors([
                'project_id' => 'กรุณากรอกชื่อโครงการ',
                'inv_brand' => 'กรุณากรอกยี่ห้อ',
                'inv_model' => 'กรุณากรอกรุ่น',
                'inv_rtaf_serial' => 'กรุณากรอกหมายเลขพัสดุ/ครุภัณฑ์',
            ]);

        $page = $this->actingAs($this->admin)->get('/inventorys_create')->getContent();
        $this->assertMatchesRegularExpression('/data-form-errors="([5-9]|\d\d)"/', $page);
        $this->assertStringContainsString('บันทึกไม่สำเร็จ', $page);
        $this->assertStringNotContainsString('field is required', $page);
    }

    public function test_short_forms_now_show_errors(): void
    {
        $long = str_repeat('ก', 300);
        foreach ([
            ['/inventory_brands', '/inventory_brands_create', ['brand' => $long]],
            ['/problem_issue_store', '/problem_issue_create', ['issue_name' => $long]],
            ['/problem_solving_store', '/problem_solving_create', ['solving_title' => $long]],
            ['/department.store', '/department.create', ['gong' => str_repeat('ก', 300), 'panag' => 'แผนก']],
            ['/projects', '/projects_create', ['project_name' => '']],
        ] as [$post, $page, $data]) {
            $r = $this->actingAs($this->super)->from($page)->post($post, $data);
            $this->assertTrue($r->isRedirect(url($page)) && session()->has('errors'), $page . ' → ' . $r->status() . ' ' . $r->headers->get('Location'));
            $html = $this->actingAs($this->super)->get($page)->getContent();
            $this->assertStringContainsString('data-form-errors=', $html, $page);
        }
    }

    public function test_pages_with_inline_errors_do_not_popup_twice(): void
    {
        $this->actingAs($this->admin)->from('/network_diagrams/create')->post('/network_diagrams', [])->assertSessionHasErrors();
        $this->actingAs($this->admin)->get('/network_diagrams/create')->assertDontSee('data-form-errors=', false);
    }

    // ---------- ข้อ 22: ค่าที่พิมพ์ต้องอยู่หลังบันทึกไม่ผ่าน ----------
    public function test_create_form_keeps_typed_values_not_last_saved_record(): void
    {
        $this->actingAs($this->admin)->withSession(['formData' => ['inv_rtaf_serial' => 'RTAF-OF-LAST-SAVED', 'inv_model' => 'รุ่นเก่า']])
            ->from('/inventorys_create')->post('/inventorys', $this->assetPayload(['inv_setup_year' => '31/02/2569']))
            ->assertSessionHasErrors('inv_setup_year');

        $html = $this->actingAs($this->admin)->get('/inventorys_create')->getContent();
        foreach (['เครื่องที่พิมพ์ใหม่', 'RTAF-TYPED', 'SN-TYPED', 'รุ่นที่พิมพ์', 'สมชาย', 'ใจดี', '081-111-1111', '31/02/2569'] as $typed) {
            $this->assertStringContainsString('value="' . $typed . '"', $html, $typed);
        }
        $this->assertStringNotContainsString('RTAF-OF-LAST-SAVED', $html);
    }

    public function test_create_form_still_prefills_from_last_saved_record_when_no_error(): void
    {
        $html = $this->actingAs($this->admin)->withSession(['formData' => ['inv_model' => 'รุ่นล่าสุด']])->get('/inventorys_create')->getContent();
        $this->assertStringContainsString('value="รุ่นล่าสุด"', $html);
        $this->assertStringContainsString('id="inv_name" value=""', $html);
    }

    public function test_edit_form_keeps_typed_values_after_error(): void
    {
        $inv = $this->makeInventory($this->dep, ['inv_name' => 'ชื่อในฐานข้อมูล']);
        $this->actingAs($this->admin)->from("/inventorys/{$inv->id}/edit")
            ->put("/inventorys/{$inv->id}", $this->assetPayload(['inv_name' => 'ชื่อที่แก้ค้างไว้', 'inv_setup_year' => '99/99/9999']))
            ->assertSessionHasErrors('inv_setup_year');

        $this->actingAs($this->admin)->get("/inventorys/{$inv->id}/edit")
            ->assertSee('value="ชื่อที่แก้ค้างไว้"', false)->assertSee('value="99/99/9999"', false);
        $this->assertSame('ชื่อในฐานข้อมูล', $inv->fresh()->inv_name);
    }

    // ---------- ข้อ 14 / red team R2: หน้าพิมพ์ QR ต้องตรวจหน่วย ----------
    public function test_single_qr_pages_are_unit_scoped(): void
    {
        $other = $this->makeInventory($this->makeDepartment('BBB'), ['inv_rtaf_serial' => 'RTAF-OF-BBB']);
        $mine = $this->makeInventory($this->dep);

        foreach (['qr', 'qr2'] as $page) {
            $this->actingAs($this->admin)->get("/inventorys/{$other->id}/{$page}")
                ->assertRedirect(route('inventorys.index'));
            $this->actingAs($this->admin)->get("/inventorys/{$mine->id}/{$page}")->assertOk();
        }
    }

    // ---------- ข้อ 2: หน้าพิมพ์มีเลขเวอร์ชัน ----------
    public function test_qr_print_pages_have_version_meta(): void
    {
        $inv = $this->makeInventory($this->dep);
        foreach (["/inventorys/{$inv->id}/qr", "/inventorys/{$inv->id}/qr2", "/inventorys/mulqr?ids={$inv->id}"] as $u) {
            $this->actingAs($this->admin)->get($u)->assertOk()->assertSee('<meta name="medfix-version"', false);
        }
    }

    // ---------- ข้อ 41: ลบสินทรัพย์แล้วผู้ใช้เครื่องไม่ค้าง ----------
    public function test_deleting_asset_removes_its_machine_users(): void
    {
        $inv = $this->makeInventory($this->dep);
        $keep = $this->makeInventory($this->dep);
        foreach ([$inv, $keep] as $i) {
            PersonalHasInv::create(['prefix' => 1, 'fname' => 'ผู้ใช้', 'lname' => 'เครื่อง', 'org' => (string) $this->dep->id, 'tel' => '0', 'inv_id' => $i->id]);
        }

        $this->actingAs($this->admin)->delete("/inventorys/{$inv->id}")->assertRedirect(route('inventorys.index'));
        $this->assertNull($inv->fresh());
        $this->assertSame(0, PersonalHasInv::where('inv_id', $inv->id)->count());
        $this->assertSame(1, PersonalHasInv::where('inv_id', $keep->id)->count());
    }

    public function test_qa_teardown_removes_orphan_machine_users_in_qa_units_only(): void
    {
        $this->artisan('medfix:qa', ['action' => 'setup'])->assertSuccessful();
        $qaUnit = Department::where('short_name', 'QATESTA')->first();
        DB::table('personal_has_inv')->insert([
            ['prefix' => 1, 'fname' => 'QA-TEST', 'lname' => 'ค้าง', 'org' => (string) $qaUnit->id, 'tel' => '0', 'inv_id' => 999999],
            ['prefix' => 1, 'fname' => 'จริง', 'lname' => 'ค้าง', 'org' => (string) $this->dep->id, 'tel' => '0', 'inv_id' => 999998],
        ]);

        $this->artisan('medfix:qa', ['action' => 'status'])->expectsOutputToContain('teardown จะลบให้เอง')->assertSuccessful();
        $this->artisan('medfix:qa', ['action' => 'teardown'])->assertSuccessful();

        $this->assertSame(0, DB::table('personal_has_inv')->where('org', (string) $qaUnit->id)->count());
        $this->assertSame(1, DB::table('personal_has_inv')->where('inv_id', 999998)->count(), 'ห้ามแตะข้อมูลหน่วยจริง');
    }
}
