<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SsoAcademicSeeder extends Seeder
{
    /**
     * Isi data akun SSO resmi untuk 3 role Modul Sidang secara idempoten.
     */
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'iqbal@upi.edu',
                'name' => 'Dr. Iqbal Al-Farisi, M.T.',
                'role' => 'kaprodi',
                'nip' => '198204152008121002',
                'expertise' => 'Tata Kelola Sistem Informasi & Rekayasa Kebutuhan',
            ],
            [
                'email' => 'indira@upi.edu',
                'name' => 'Indira Nareswari Syawani, M.T.',
                'role' => 'dosen',
                'nip' => '199008212018032001',
                'expertise' => 'Rekayasa Perangkat Lunak & Arsitektur Sistem',
            ],
            [
                'email' => 'siti.rahma@upi.edu',
                'name' => 'Siti Rahma, M.T.',
                'role' => 'dosen',
                'nip' => '199401222022032001',
                'expertise' => 'Interaksi Manusia & Komputer',
            ],
            [
                'email' => 'dewi.lestari@upi.edu',
                'name' => 'Dewi Lestari, M.T.',
                'role' => 'dosen',
                'nip' => '199205282020122004',
                'expertise' => 'Penjaminan Mutu Perangkat Lunak',
            ],
            [
                'email' => 'dian.anggraini@upi.edu',
                'name' => 'Dian Anggraini, M.T.',
                'role' => 'dosen',
                'nip' => '198803122015042001',
                'expertise' => 'Basis Data & Rekayasa Data',
            ],
            [
                'email' => 'budi.santoso@upi.edu',
                'name' => 'Budi Santoso, M.Kom.',
                'role' => 'dosen',
                'nip' => '199102142019031003',
                'expertise' => 'Komputasi Awan & DevOps',
            ],
            [
                'email' => 'yulia.retnowati@upi.edu',
                'name' => 'Yulia Retnowati, S.Pd., M.T.',
                'role' => 'dosen',
                'nip' => '198711042014042001',
                'expertise' => 'Teknologi Pendidikan & Sistem Adaptif',
            ],
            [
                'email' => 'raditya@upi.edu',
                'name' => 'Raditya Muhammad, S.T., M.T.',
                'role' => 'dosen',
                'nip' => '198907192016031002',
                'expertise' => 'Keamanan Informasi & Jaringan',
            ],
            [
                'email' => 'asyifa@upi.edu',
                'name' => 'Asyifa Imanda Septiani, M.T.',
                'role' => 'dosen',
                'nip' => '199309152021032002',
                'expertise' => 'Kecerdasan Buatan & Analitika Data',
            ],
            [
                'email' => 'mahasiswa.rpl@students.upi.edu',
                'name' => 'Mahasiswa RPL',
                'role' => 'mahasiswa',
                'nim' => '2105001',
                'angkatan' => 2021,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'nim' => $account['nim'] ?? null,
                    'nip' => $account['nip'] ?? null,
                    'angkatan' => $account['angkatan'] ?? null,
                    'expertise' => $account['expertise'] ?? null,
                    'faculty' => 'Kampus UPI di Cibiru',
                    'study_program' => 'Rekayasa Perangkat Lunak S1',
                    'email_verified_at' => Carbon::parse('2026-01-10 08:00:00'),
                ]
            );
        }
    }
}
