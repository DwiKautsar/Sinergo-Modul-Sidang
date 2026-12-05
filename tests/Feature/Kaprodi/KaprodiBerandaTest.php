<?php

namespace Tests\Feature\Kaprodi;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaprodiBerandaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsKaprodi();
    }

    public function test_kaprodi_root_redirects_to_beranda(): void
    {
        $response = $this->get('/kaprodi');

        $response->assertRedirect('/kaprodi/beranda');
    }

    public function test_kaprodi_beranda_page_renders_with_charts_and_lecturer_loads(): void
    {
        $response = $this->get('/kaprodi/beranda');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Kaprodi/Beranda')
            ->where('kaprodi.firstName', 'Dr. Iqbal Al-Farisi')
            ->where('charts.plotting.totalSubmissions', 6)
            ->has('charts.plotting.segments', 3)
            ->has('charts.plotting.stages', 3)
            ->has('charts.lecturerLoads', 6)
            ->has('schedules', 3)
            ->has('pendingApprovals')
        );
    }
}
