<?php

namespace Tests\Feature\Kaprodi;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiPlottingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsKaprodi();
    }

    public function test_kaprodi_plotting_page_renders_and_filters_by_stage(): void
    {
        $response = $this->get('/kaprodi/plotting');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Plotting/Index')
            ->has('items', 6)
            ->has('lecturerLoads', 6)
        );

        $semproOnly = $this->get('/kaprodi/plotting?stage=sempro');
        $semproOnly->assertStatus(200);
        $semproOnly->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Plotting/Index')
            ->has('items', 2)
            ->where('stage', 'sempro')
        );
    }

    public function test_kaprodi_prevents_supervisor_or_duplicate_examiner_and_allows_valid_plotting(): void
    {
        // Nadia (sempro-2300101) has supervisors: Dr. Hendra Wijaya, M.T. & Rina Fitriyani, M.Kom.
        $verifyResponse = $this->post('/kaprodi/plotting/sempro/2300101/verifikasi', [
            'decision' => 'approved',
            'note' => 'Dokumen lengkap dan Turnitin 11% memenuhi syarat.',
        ]);
        $verifyResponse->assertRedirect('/kaprodi/plotting?stage=sempro');

        $supervisorConflict = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Dr. Hendra Wijaya, M.T.',
                'examiner_2' => 'Yulia Retnowati, S.Pd., M.T.',
            ]);
        $supervisorConflict->assertRedirect('/kaprodi/plotting?stage=sempro');
        $supervisorConflict->assertSessionHasErrors('examiners');

        $duplicateConflict = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300101/penguji', [
                'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
                'examiner_2' => 'Yulia Retnowati, S.Pd., M.T.',
            ]);
        $duplicateConflict->assertRedirect('/kaprodi/plotting?stage=sempro');
        $duplicateConflict->assertSessionHasErrors('examiners');

        $validAssign = $this->post('/kaprodi/plotting/sempro/2300101/penguji', [
            'examiner_1' => 'Yulia Retnowati, S.Pd., M.T.',
            'examiner_2' => 'Fajar Nugroho, M.Kom.',
        ]);
        $validAssign->assertRedirect('/kaprodi/plotting?stage=sempro');
        $validAssign->assertSessionHas('success');

        $afterAssign = $this->get('/kaprodi/plotting?stage=sempro');
        $afterAssign->assertInertia(fn (Assert $page) => $page
            ->where('items.0.status', 'plotted')
            ->where('items.0.examiners.0', 'Yulia Retnowati, S.Pd., M.T.')
            ->where('items.0.examiners.1', 'Fajar Nugroho, M.Kom.')
        );
    }

    public function test_kaprodi_can_assign_distinct_supervisors_and_sk_number_for_sempro(): void
    {
        $duplicateSupervisors = $this->from('/kaprodi/plotting?stage=sempro')
            ->post('/kaprodi/plotting/sempro/2300108/pembimbing', [
                'supervisor_1' => 'Andreas, S.Pd., M.T.',
                'supervisor_2' => 'Andreas, S.Pd., M.T.',
                'sk_number' => 'SK/468/UN40.C7/KM/2025',
            ]);
        $duplicateSupervisors->assertRedirect('/kaprodi/plotting?stage=sempro');
        $duplicateSupervisors->assertSessionHasErrors('supervisors');

        $validAssign = $this->post('/kaprodi/plotting/sempro/2300108/pembimbing', [
            'supervisor_1' => 'Dr. Hendra Wijaya, M.T.',
            'supervisor_2' => 'Siti Aminah, S.T., M.T.',
            'sk_number' => 'SK/468/UN40.C7/KM/2025',
        ]);
        $validAssign->assertRedirect('/kaprodi/plotting?stage=sempro');
        $validAssign->assertSessionHas('success');

        $afterAssign = $this->get('/kaprodi/plotting?stage=sempro');
        $afterAssign->assertInertia(fn (Assert $page) => $page
            ->where('items.1.supervisors.0', 'Dr. Hendra Wijaya, M.T.')
            ->where('items.1.supervisors.1', 'Siti Aminah, S.T., M.T.')
            ->where('items.1.supervisorSkNumber', 'SK/468/UN40.C7/KM/2025')
        );
    }
}
