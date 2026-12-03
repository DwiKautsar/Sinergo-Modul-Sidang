<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_mahasiswa_beranda_page_renders_successfully(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->has('student')
            ->has('featuredSchedules', 2)
            ->has('stages', 4)
            ->where('resumeProgress.approvedCount', 1)
            ->where('resumeProgress.requiredCount', 2)
            ->where('resumeProgress.isRequirementMet', false)
        );
    }

    public function test_mahasiswa_jadwal_sidang_page_renders_successfully(): void
    {
        $response = $this->get('/mahasiswa/jadwal-sidang');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/JadwalSidang')
            ->has('student')
            ->has('scheduleGroups', 2)
            ->has('audienceRules', 2)
        );
    }

    public function test_mahasiswa_can_upload_valid_attendance_resume(): void
    {
        Storage::fake('local');

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza - Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
            'resume_file' => UploadedFile::fake()->create('resume-rafa.pdf', 512, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHas('success');

        $storedFiles = Storage::disk('local')->files('resumes');
        $this->assertCount(1, $storedFiles);

        $berandaResponse = $this->get('/');
        $berandaResponse->assertStatus(200);
        $berandaResponse->assertInertia(fn (Assert $page) => $page
            ->component('Mahasiswa/Beranda')
            ->where('resumeProgress.approvedCount', 2)
            ->where('resumeProgress.isRequirementMet', true)
            ->where('stages.0.status', 'available')
        );
    }

    public function test_mahasiswa_cannot_upload_invalid_or_oversized_resume(): void
    {
        Storage::fake('local');

        $invalidTypeResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('malware.txt', 50, 'text/plain'),
        ]);
        $invalidTypeResponse->assertSessionHasErrors('resume_file');

        $oversizedResponse = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 1,
            'defense_label' => 'Rafa Gyieza',
            'resume_file' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
        ]);
        $oversizedResponse->assertSessionHasErrors('resume_file');

        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_cannot_upload_resume_past_2x24_hour_deadline(): void
    {
        Storage::fake('local');

        $response = $this->from('/mahasiswa/jadwal-sidang')->post('/mahasiswa/resume-kehadiran', [
            'defense_session_id' => 3,
            'defense_label' => 'Nadia Putri',
            'resume_file' => UploadedFile::fake()->create('resume-telat.pdf', 200, 'application/pdf'),
        ]);

        $response->assertRedirect('/mahasiswa/jadwal-sidang');
        $response->assertSessionHasErrors('defense_session_id');
        $this->assertCount(0, Storage::disk('local')->files('resumes'));
    }

    public function test_mahasiswa_can_download_resume_template(): void
    {
        $response = $this->get('/mahasiswa/resume-kehadiran/template');

        $response->assertStatus(200);
        $response->assertHeader('Content-Disposition', 'attachment; filename="Template-Resume-Kehadiran-Sidang-RPL.rtf"');
    }
}
