<?php

namespace Tests\Feature;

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
}
