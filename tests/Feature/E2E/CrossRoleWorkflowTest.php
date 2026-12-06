<?php

namespace Tests\Feature\E2E;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CrossRoleWorkflowTest extends TestCase
{
    public function test_cold_start_manual_resume_validates_label_length(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 0,
            'defense_label' => 'Pendek',
            'resume_file' => UploadedFile::fake()->create('resume-manual.pdf', 256, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHasErrors('defense_label');
        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_cold_start_multiple_manual_resumes_do_not_overwrite_and_unlock_sempro(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        $firstResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 0,
            'defense_label' => 'Ahmad Fauzi (2101234) - Sistem Monitoring Kehadiran Mahasiswa',
            'resume_file' => UploadedFile::fake()->create('resume-eksternal-1.pdf', 320, 'application/pdf'),
        ]);

        $firstResponse->assertRedirect('/mahasiswa/jadwal-sidang');
        $firstResponse->assertSessionHas('success');

        $secondResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_label' => 'Siti Rahmawati (2105678) - Implementasi Automated Testing REST API',
            'resume_file' => UploadedFile::fake()->create('resume-eksternal-2.pdf', 410, 'application/pdf'),
        ]);

        $secondResponse->assertRedirect('/mahasiswa/jadwal-sidang');
        $secondResponse->assertSessionHas('success');

        $this->assertCount(2, Storage::disk('local')->files('resumes'));

        $jadwalResponse = $this->get('/mahasiswa/jadwal-sidang');
        $jadwalResponse->assertStatus(200);
        $jadwalResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/JadwalSidang')
            ->where('resumeProgress.approvedCount', 3)
            ->where('resumeProgress.isRequirementMet', true)
            ->has('resumeProgress.items', 3)
        );

        $semproPage = $this->get('/mahasiswa/seminar-proposal');
        $semproPage->assertStatus(200);
    }

    public function test_mahasiswa_stage_guards_redirect_locked_stages_and_unlock_after_sempro(): void
    {
        Storage::fake('local');
        $this->actingAsMahasiswa();

        foreach ([
            '/mahasiswa/seminar-proposal',
            '/mahasiswa/bimbingan',
            '/mahasiswa/sidang-kelayakan',
            '/mahasiswa/sidang-akhir',
            '/mahasiswa/yudisium',
        ] as $lockedRoute) {
            $lockedResponse = $this->get($lockedRoute);
            $lockedResponse->assertRedirect('/mahasiswa/beranda');
            $lockedResponse->assertSessionHas('warning');
        }

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');

        $this->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 0,
            'defense_label' => 'Ahmad Fauzi (2101234) - Sistem Monitoring Kehadiran Mahasiswa',
            'resume_file' => UploadedFile::fake()->create('resume-eksternal.pdf', 256, 'application/pdf'),
        ])->assertRedirect();

        $this->post('/mahasiswa/seminar-proposal', [
            'title' => 'Rancang Bangun Sistem Informasi Pengelolaan Sidang RPL UPI',
            'research_field' => 'Rekayasa Perangkat Lunak & Web',
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 1024, 'application/pdf'),
            'turnitin_file' => UploadedFile::fake()->create('turnitin.pdf', 512, 'application/pdf'),
            'sias_screenshot' => UploadedFile::fake()->createWithContent('sias.png', $pngBytes),
        ])->assertRedirect('/mahasiswa/seminar-proposal?tab=status');

        $this->get('/mahasiswa/seminar-proposal')->assertStatus(200);
        $this->get('/mahasiswa/bimbingan')->assertStatus(200);
        $this->get('/mahasiswa/sidang-kelayakan')->assertStatus(200);
        $this->get('/mahasiswa/sidang-akhir')->assertRedirect('/mahasiswa/beranda');
        $this->get('/mahasiswa/yudisium')->assertRedirect('/mahasiswa/beranda');
    }

    public function test_cross_role_rbac_enforces_strict_portal_isolation(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/dosen/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->post('/kaprodi/jadwal', [])->assertStatus(403);

        $this->actingAsDosen();
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->get('/dosen/beranda')->assertStatus(200);

        $this->actingAsKaprodi();
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(200);
    }
}
