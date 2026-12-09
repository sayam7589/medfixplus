<?php

namespace Tests\Feature;

use App\Support\AppVersion;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.12.0 — เลขเวอร์ชันในหน้าเว็บ + คำสั่ง medfix:version (ใช้โดย scripts/deploy.sh)
 * ทีมใช้ meta นี้ตรวจว่า production ขึ้นเวอร์ชันไหนแล้วหลังพี่ deploy
 */
class AppVersionTest extends TestCase
{
    use MedfixDatabase;

    private string $record;
    private ?string $saved = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->record = storage_path('app/' . AppVersion::RECORD);
        $this->saved = is_file($this->record) ? file_get_contents($this->record) : null;
        @unlink($this->record);
    }

    protected function tearDown(): void
    {
        @unlink($this->record);
        if ($this->saved !== null) {
            file_put_contents($this->record, $this->saved);
        }
        parent::tearDown();
    }

    public function test_version_meta_on_public_and_admin_pages(): void
    {
        $v = config('medfix.version');
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $v);
        $this->get('/login')->assertOk()->assertSee('<meta name="medfix-version" content="' . $v . '">', false);

        $this->makeDepartment('SV');
        $html = $this->actingAs($this->makeUser(['user', 'admin', 'SV']))->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="medfix-version" content="' . $v . '">', $html);
        $this->assertStringContainsString('MEDFIX+ v' . $v . '</span>', $html, 'ท้ายหน้า');
    }

    public function test_record_adds_commit_to_meta_and_rejects_bad_input(): void
    {
        $this->artisan('medfix:version', ['--record' => 'not-a-hash'])->assertExitCode(1);
        $this->assertFileDoesNotExist($this->record);

        $this->artisan('medfix:version', ['--record' => 'abc1234def5678'])->assertExitCode(0);
        $data = json_decode(file_get_contents($this->record), true);
        $this->assertSame('abc1234def5678', $data['commit']);
        $this->assertSame(config('medfix.version'), $data['version']);
        $this->get('/login')->assertSee('content="' . config('medfix.version') . '" data-commit="abc1234"', false);
    }

    public function test_field_output_for_the_deploy_script(): void
    {
        $this->artisan('medfix:version', ['--field' => 'version'])->expectsOutput(config('medfix.version'))->assertExitCode(0);
        $this->artisan('medfix:version', ['--field' => 'url'])->expectsOutput(rtrim(config('app.url'), '/'))->assertExitCode(0);
        $this->artisan('medfix:version', ['--field' => 'password'])->assertExitCode(1);
    }

    public function test_tampered_record_is_not_echoed(): void
    {
        file_put_contents($this->record, json_encode(['commit' => '"><script>alert(1)</script>']));
        $this->get('/login')->assertOk()->assertDontSee('data-commit', false)->assertDontSee('<script>alert(1)', false);
    }

    public function test_deploy_script_is_in_the_repo(): void
    {
        $s = file_get_contents(base_path('scripts/deploy.sh'));
        $this->assertStringContainsString('set -Eeuo pipefail', $s);
        $this->assertStringContainsString('backup:run --only-db', $s);
        $this->assertStringContainsString('git pull --ff-only', $s);
        $this->assertStringContainsString('medfix:version --record=', $s);
        $this->assertLessThan(strpos($s, 'git pull --ff-only'), strpos($s, 'backup:run --only-db'), 'สำรองก่อน pull เสมอ');
    }
}
