<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function beranda(Request $request): Response
    {
        return Inertia::render('Mahasiswa/Beranda', [
            'student' => $this->resolveStudentSummary($request),
            'featuredScheduleDate' => 'Senin, 12 Mei 2025',
            'featuredSchedules' => array_slice($this->sampleSchedules()[0]['sessions'], 0, 2),
            'stages' => [
                [
                    'orderLabel' => 'Tahap 01',
                    'title' => 'Seminar Proposal',
                    'slug' => 'sempro',
                    'status' => 'locked',
                    'statusMessage' => 'Data akademik belum tersedia, hubungi Kaprodi',
                    'href' => null,
                ],
                [
                    'orderLabel' => 'Tahap 02',
                    'title' => 'Sidang Kelayakan',
                    'slug' => 'kelayakan',
                    'status' => 'locked',
                    'statusMessage' => 'Data akademik belum tersedia, hubungi Kaprodi',
                    'href' => null,
                ],
                [
                    'orderLabel' => 'Tahap 03',
                    'title' => 'Sidang Akhir',
                    'slug' => 'sidang-akhir',
                    'status' => 'locked',
                    'statusMessage' => 'Data akademik belum tersedia, hubungi Kaprodi',
                    'href' => null,
                ],
                [
                    'orderLabel' => 'Tahap 04',
                    'title' => 'Yudisium',
                    'slug' => 'yudisium',
                    'status' => 'locked',
                    'statusMessage' => 'Data akademik belum tersedia, hubungi Kaprodi',
                    'href' => null,
                ],
            ],
        ]);
    }

    public function jadwalSidang(Request $request): Response
    {
        return Inertia::render('Mahasiswa/JadwalSidang', [
            'student' => $this->resolveStudentSummary($request),
            'scheduleGroups' => $this->sampleSchedules(),
            'audienceRules' => [
                'Ponsel dan alat komunikasi diatur dalam mode senyap.',
                'Berpakaian rapi, sopan, dan menjaga ketertiban selama sidang berlangsung.',
            ],
        ]);
    }

    /**
     * @return array{name: string, nim: string, initials: string, roleLabel: string}
     */
    private function resolveStudentSummary(Request $request): array
    {
        $user = $request->user();
        $name = $user?->name ?: 'Karina Fauzia Setiadi';
        $nim = $user?->nim ?: '2402838';

        $words = preg_split('/\s+/', trim($name)) ?: [];
        $initials = collect($words)
            ->take(3)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return [
            'name' => $name,
            'nim' => $nim,
            'initials' => $initials !== '' ? $initials : 'MHS',
            'roleLabel' => 'Mahasiswa',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sampleSchedules(): array
    {
        return [
            [
                'dateLabel' => 'Senin, 12 Mei 2025',
                'sessionCountLabel' => '2 Sesi Sidang',
                'sessions' => [
                    [
                        'id' => 1,
                        'nim' => '2300001',
                        'studentName' => 'Rafa Gyieza',
                        'timeSlot' => '08:30 - 10:00 WIB',
                        'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                        'thesisTitle' => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web',
                        'supervisors' => [
                            'Dr. Budi Santoso, M.Kom.',
                            'Siti Aminah, S.T., M.T.',
                        ],
                        'examiners' => [
                            'Prof. Dr. Ahmad Fauzi, M.Sc.',
                            'Rina Wijaya, M.Kom.',
                            'Dedi Kurniawan, S.Pd., M.T.',
                        ],
                    ],
                    [
                        'id' => 2,
                        'nim' => '2300002',
                        'studentName' => 'Khalisya Gladi',
                        'timeSlot' => '10:30 - 12:00 WIB',
                        'roomName' => 'Ruang Sidang 2 (Gd. C lt. 2)',
                        'thesisTitle' => 'Implementasi Algoritma Machine Learning untuk Deteksi Dini Kualitas Air Sungai',
                        'supervisors' => [
                            'Rina Wijaya, M.Kom.',
                            'Dedi Kurniawan, S.Pd., M.T.',
                        ],
                        'examiners' => [
                            'Dr. Budi Santoso, M.Kom.',
                            'Siti Aminah, S.T., M.T.',
                            'Hendra Gunawan, M.Cs.',
                        ],
                    ],
                ],
            ],
            [
                'dateLabel' => 'Selasa, 13 Mei 2025',
                'sessionCountLabel' => '1 Sesi Sidang',
                'sessions' => [
                    [
                        'id' => 3,
                        'nim' => '2300003',
                        'studentName' => 'Nadia Putri',
                        'timeSlot' => '09:00 - 10:00 WIB',
                        'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                        'thesisTitle' => 'Pengembangan Aplikasi Mobile Pembelajaran Bahasa Sunda Interaktif Menggunakan Gamifikasi',
                        'supervisors' => [
                            'Prof. Dr. Ahmad Fauzi, M.Sc.',
                            'Hendra Gunawan, M.Cs.',
                        ],
                        'examiners' => [
                            'Siti Aminah, S.T., M.T.',
                            'Dr. Budi Santoso, M.Kom.',
                            'Rina Wijaya, M.Kom.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
