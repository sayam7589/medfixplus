<?php

namespace Tests\Feature;

use App\Models\NetworkDiagram;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ + คุริมันจู — ผังเครือข่าย: admin จัดการเฉพาะหน่วยตัวเอง, superadmin ทุกหน่วย · ข้อมูลสมมติทั้งหมด
 */
class NetworkDiagramTest extends TestCase
{
    use MedfixDatabase;

    private const PNG_1PX = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private $depA;
    private $depB;
    private $adminA;
    private $adminB;
    private $sa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->depA = $this->makeDepartment('AAA');
        $this->depB = $this->makeDepartment('BBB');
        $this->adminA = $this->makeUser(['user', 'admin', 'AAA']);
        $this->adminB = $this->makeUser(['user', 'admin', 'BBB']);
        $this->sa = $this->makeUser(['user', 'admin', 'superadmin']);
    }

    private function png(string $name = 'ผัง.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_1PX));
    }

    private function pdf(string $name = 'network.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    private function upload($user, $dep, UploadedFile $file, string $note = 'ทดสอบ')
    {
        return $this->actingAs($user)->post('/network_diagrams', ['department_id' => $dep->id, 'file' => $file, 'note' => $note]);
    }

    public function test_admin_uploads_png_and_pdf_for_own_unit(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png())->assertSessionHasNoErrors()->assertRedirect(route('network_diagrams.index'));
        $this->upload($this->adminA, $this->depA, $this->pdf())->assertSessionHasNoErrors();

        $this->assertSame(2, NetworkDiagram::where('department_id', $this->depA->id)->count());
        $d = NetworkDiagram::where('mime', 'image/png')->firstOrFail();
        Storage::disk('local')->assertExists($d->file_path);
        $this->assertStringStartsWith('network-diagrams/', $d->file_path);
        $this->assertStringNotContainsString('ผัง', $d->file_path, 'ชื่อไฟล์ที่เก็บต้องสุ่มใหม่');
        $this->assertSame('ผัง.png', $d->original_name);

        $this->actingAs($this->adminA)->get('/network_diagrams/' . $d->id . '/file')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->adminA)->get('/network_diagrams')->assertOk()->assertSee('ทดสอบ')->assertSee('PDF');
    }

    public function test_admin_cannot_upload_for_other_unit(): void
    {
        $this->upload($this->adminA, $this->depB, $this->png())->assertSessionHasErrors('department_id');
        $this->assertSame(0, NetworkDiagram::count());
    }

    /** คุริมันจู — IDOR: admin หน่วย B เห็น/แก้/ลบ/เปิดไฟล์ของหน่วย A ไม่ได้ */
    public function test_admin_cannot_see_edit_delete_or_open_other_units_diagram(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png(), 'ผังลับของหน่วยเอ');
        $d = NetworkDiagram::firstOrFail();

        $this->actingAs($this->adminB)->get('/network_diagrams')->assertOk()->assertDontSee('ผังลับของหน่วยเอ');
        $this->actingAs($this->adminB)->get("/network_diagrams/{$d->id}/file")->assertNotFound();
        $this->actingAs($this->adminB)->get("/network_diagrams/{$d->id}/file?download=1")->assertNotFound();
        $this->actingAs($this->adminB)->get("/network_diagrams/{$d->id}/edit")->assertRedirect(route('network_diagrams.index'));
        $this->actingAs($this->adminB)->put("/network_diagrams/{$d->id}", ['department_id' => $this->depB->id, 'note' => 'ยึด']);
        $this->actingAs($this->adminB)->delete("/network_diagrams/{$d->id}");

        $fresh = $d->fresh();
        $this->assertNotNull($fresh, 'ต้องลบไม่ได้');
        $this->assertSame('ผังลับของหน่วยเอ', $fresh->note);
        $this->assertSame($this->depA->id, (int) $fresh->department_id);
        Storage::disk('local')->assertExists($d->file_path);
    }

    /** คุริมันจู — admin ย้ายผังของตัวเองไปหน่วยอื่น (เพื่อซ่อน/ยัดให้หน่วยอื่น) ไม่ได้ */
    public function test_admin_cannot_move_own_diagram_to_other_unit(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png());
        $d = NetworkDiagram::firstOrFail();
        $this->actingAs($this->adminA)->put("/network_diagrams/{$d->id}", ['department_id' => $this->depB->id])
            ->assertSessionHasErrors('department_id');
        $this->assertSame($this->depA->id, (int) $d->fresh()->department_id);
    }

    public function test_admin_edits_replaces_file_and_deletes_own(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png());
        $d = NetworkDiagram::firstOrFail();
        $oldPath = $d->file_path;

        $this->actingAs($this->adminA)->get("/network_diagrams/{$d->id}/edit")->assertOk()->assertSee('ไฟล์ปัจจุบัน');
        $this->actingAs($this->adminA)->put("/network_diagrams/{$d->id}", [
            'department_id' => $this->depA->id, 'note' => 'ฉบับใหม่', 'file' => $this->pdf('v2.pdf'),
        ])->assertSessionHasNoErrors();
        $d->refresh();
        $this->assertSame('ฉบับใหม่', $d->note);
        $this->assertSame('application/pdf', $d->mime);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($d->file_path);

        $this->actingAs($this->adminA)->delete("/network_diagrams/{$d->id}")->assertRedirect(route('network_diagrams.index'));
        $this->assertSame(0, NetworkDiagram::count());
        Storage::disk('local')->assertMissing($d->file_path);
    }

    public function test_superadmin_sees_and_manages_all_units(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png(), 'ของเอ');
        $this->upload($this->adminB, $this->depB, $this->pdf(), 'ของบี');
        $this->actingAs($this->sa)->get('/network_diagrams')->assertOk()->assertSee('ของเอ')->assertSee('ของบี');

        $a = NetworkDiagram::where('note', 'ของเอ')->firstOrFail();
        $this->actingAs($this->sa)->get("/network_diagrams/{$a->id}/file")->assertOk();
        $this->actingAs($this->sa)->put("/network_diagrams/{$a->id}", ['department_id' => $this->depB->id, 'note' => 'ย้ายโดย SA'])->assertSessionHasNoErrors();
        $this->assertSame($this->depB->id, (int) $a->fresh()->department_id);
        $this->upload($this->sa, $this->depA, $this->png())->assertSessionHasNoErrors();
        $this->actingAs($this->sa)->delete("/network_diagrams/{$a->id}");
        $this->assertNull($a->fresh());

        // superadmin ที่ไม่มี role admin ก็ใช้เมนูนี้ได้
        $onlySa = $this->makeUser(['user', 'superadmin']);
        $this->actingAs($onlySa)->get('/network_diagrams')->assertOk()->assertSee('ของบี');
    }

    /** คุริมันจู — ไฟล์ปลอม/อันตราย */
    public function test_rejects_fake_or_dangerous_files(): void
    {
        $cases = [
            UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);'),
            UploadedFile::fake()->createWithContent('x.png', '<?php echo 1; ?>'),                       // นามสกุลรูปแต่เนื้อเป็น PHP
            UploadedFile::fake()->createWithContent('x.pdf', base64_decode(self::PNG_1PX)),              // นามสกุลไม่ตรงเนื้อ
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>'),
            UploadedFile::fake()->createWithContent('x.png.php', base64_decode(self::PNG_1PX)),
        ];
        foreach ($cases as $f) {
            $this->upload($this->adminA, $this->depA, $f)->assertSessionHasErrors('file');
        }
        $this->assertSame(0, NetworkDiagram::count());
    }

    /** คุริมันจู — user ทั่วไปเข้าเมนูนี้ไม่ได้ และไม่เห็นเมนู */
    public function test_plain_user_is_blocked(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png());
        $d = NetworkDiagram::firstOrFail();
        $user = $this->makeUser(['user', 'AAA']);
        foreach (['/network_diagrams', '/network_diagrams/create', "/network_diagrams/{$d->id}/file"] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('users.notpermission'));
        }
        $this->actingAs($this->adminA)->get('/dashboard')->assertSee('ผังเครือข่าย');
    }

    /** คุริมันจู — XSS ผ่านหมายเหตุ/ชื่อไฟล์ */
    public function test_note_and_filename_are_escaped(): void
    {
        $this->upload($this->adminA, $this->depA, $this->pdf('<img src=x onerror=alert(1)>.pdf'), '<script>alert(2)</script>');
        $html = $this->actingAs($this->adminA)->get('/network_diagrams')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(2)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
    }

    public function test_department_with_diagram_cannot_be_deleted(): void
    {
        $this->upload($this->adminA, $this->depA, $this->png());
        $this->actingAs($this->sa)->delete('/department_destroy/' . $this->depA->id);
        $this->assertNotNull($this->depA->fresh());
    }

    // ---------------------------------------------------------------- 2.14.1: admin ไม่ต้องเลือกหน่วย

    public function test_admin_form_shows_own_unit_without_select_and_superadmin_gets_select(): void
    {
        $html = $this->actingAs($this->adminA)->get('/network_diagrams/create')->assertOk()->getContent();
        $this->assertStringNotContainsString('name="department_id"', $html, 'admin ผูกหน่วยเดียวต้องไม่มีช่องเลือกหน่วย');
        $this->assertStringContainsString('กองAAA', $html);
        $this->assertStringContainsString('ตามบัญชีที่เข้าสู่ระบบ', $html);
        $this->assertStringNotContainsString('กองBBB', $html);

        $html = $this->actingAs($this->sa)->get('/network_diagrams/create')->assertOk()->getContent();
        $this->assertStringContainsString('name="department_id"', $html);
        $this->assertStringContainsString('-- เลือกหน่วยงาน --', $html);
        $this->assertStringContainsString('กองAAA', $html);
        $this->assertStringContainsString('กองBBB', $html);
    }

    public function test_admin_upload_without_department_goes_to_own_unit(): void
    {
        $this->actingAs($this->adminA)->post('/network_diagrams', ['file' => $this->png(), 'note' => 'ไม่ได้เลือกหน่วย'])
            ->assertSessionHasNoErrors()->assertRedirect(route('network_diagrams.index'));
        $d = NetworkDiagram::firstOrFail();
        $this->assertSame($this->depA->id, (int) $d->department_id);

        // แก้ไขโดยไม่ส่งหน่วย → คงหน่วยเดิม
        $this->actingAs($this->adminA)->put("/network_diagrams/{$d->id}", ['note' => 'แก้หมายเหตุ'])->assertSessionHasNoErrors();
        $this->assertSame($this->depA->id, (int) $d->fresh()->department_id);
        $this->assertSame('แก้หมายเหตุ', $d->fresh()->note);
        $this->actingAs($this->adminA)->get("/network_diagrams/{$d->id}/edit")->assertOk()->assertDontSee('name="department_id"', false);
    }

    public function test_superadmin_must_choose_department(): void
    {
        $this->actingAs($this->sa)->post('/network_diagrams', ['file' => $this->png()])->assertSessionHasErrors('department_id');
        $this->assertSame(0, NetworkDiagram::count());
    }

    public function test_admin_with_two_units_chooses_only_among_own(): void
    {
        $depC = $this->makeDepartment('CCC');
        $multi = $this->makeUser(['user', 'admin', 'AAA', 'CCC']);
        $html = $this->actingAs($multi)->get('/network_diagrams/create')->assertOk()->getContent();
        $this->assertStringContainsString('name="department_id"', $html);
        $this->assertStringContainsString('กองCCC', $html);
        $this->assertStringNotContainsString('กองBBB', $html);

        $this->actingAs($multi)->post('/network_diagrams', ['file' => $this->png()])->assertSessionHasErrors('department_id');
        $this->upload($multi, $this->depB, $this->png())->assertSessionHasErrors('department_id');
        $this->upload($multi, $depC, $this->png())->assertSessionHasNoErrors();
        $this->assertSame([$depC->id], NetworkDiagram::pluck('department_id')->map(fn ($v) => (int) $v)->all());
    }

    public function test_admin_without_unit_cannot_upload(): void
    {
        $orphan = $this->makeUser(['user', 'admin']);
        $this->actingAs($orphan)->get('/network_diagrams/create')->assertOk()->assertSee('ยังไม่ได้ผูกกับหน่วยงาน');
        $this->actingAs($orphan)->post('/network_diagrams', ['file' => $this->png()])->assertSessionHasErrors('department_id');
        $this->assertSame(0, NetworkDiagram::count());
    }
}
