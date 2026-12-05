<?php

namespace Database\Seeders;

use App\Models\AttendanceResume;
use App\Models\DefenseExaminer;
use App\Models\DefenseRegistration;
use App\Models\DefenseRevision;
use App\Models\DefenseSchedule;
use App\Models\GuidanceSession;
use App\Models\SupervisorEvaluation;
use App\Models\ThesisProject;
use App\Models\User;
use App\Models\YudisiumApplication;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SsoAcademicSeeder extends Seeder
{
    /**
     * Isi data akun SSO serta data sampel Tugas Akhir secara idempoten.
     */
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'admin.rpl@upi.edu',
                'name' => 'Admin Prodi RPL',
                'role' => 'admin',
                'nip' => '199501102020121003',
                'expertise' => 'Administrasi Akademik Prodi RPL',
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
                'email' => 'iqbal@upi.edu',
                'name' => 'Dr. Iqbal Al-Farisi, M.T.',
                'role' => 'kaprodi',
                'nip' => '198204152008121002',
                'expertise' => 'Tata Kelola Sistem Informasi & Rekayasa Kebutuhan',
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
                'email' => 'staff.kaprodi@upi.edu',
                'name' => 'Staff Kaprodi RPL',
                'role' => 'staff_kaprodi',
                'nip' => '199406182021032005',
                'expertise' => 'Sekretariat Program Studi RPL',
            ],
            [
                'email' => 'budi.santoso@upi.edu',
                'name' => 'Budi Santoso, M.Kom.',
                'role' => 'dosen',
                'nip' => '199102142019031003',
                'expertise' => 'Komputasi Awan & DevOps',
            ],
            [
                'email' => 'mahasiswa.rpl@students.upi.edu',
                'name' => 'Mahasiswa RPL',
                'role' => 'mahasiswa',
                'nim' => '2105001',
                'angkatan' => 2021,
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
                'email' => 'bagas.aditya@students.upi.edu',
                'name' => 'Bagas Aditya Pratama',
                'role' => 'mahasiswa',
                'nim' => '2104882',
                'angkatan' => 2021,
            ],
            [
                'email' => 'clarissa.putri@students.upi.edu',
                'name' => 'Clarissa Putri',
                'role' => 'mahasiswa',
                'nim' => '2103214',
                'angkatan' => 2021,
            ],
            [
                'email' => 'dimas.setiawan@students.upi.edu',
                'name' => 'Dimas Setiawan',
                'role' => 'mahasiswa',
                'nim' => '2106109',
                'angkatan' => 2021,
            ],
        ];

        $users = [];

        foreach ($accounts as $account) {
            $users[$account['email']] = User::updateOrCreate(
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

        $indira = $users['indira@upi.edu'];
        $sitiRahma = $users['siti.rahma@upi.edu'];
        $iqbal = $users['iqbal@upi.edu'];
        $dewi = $users['dewi.lestari@upi.edu'];
        $raditya = $users['raditya@upi.edu'];
        $asyifa = $users['asyifa@upi.edu'];

        $mahasiswaRpl = $users['mahasiswa.rpl@students.upi.edu'];
        $bagas = $users['bagas.aditya@students.upi.edu'];
        $clarissa = $users['clarissa.putri@students.upi.edu'];
        $dimas = $users['dimas.setiawan@students.upi.edu'];

        $projectMahasiswaRpl = ThesisProject::updateOrCreate(
            ['student_id' => $mahasiswaRpl->id],
            [
                'title' => 'Integrasi Single Sign-On OIDC pada Portal Sidang Tugas Akhir Prodi RPL',
                'research_field' => 'Rekayasa Perangkat Lunak & Keamanan Autentikasi',
                'thesis_track' => 'Jalur Skripsi',
                'supervisor_1_id' => $indira->id,
                'supervisor_2_id' => $raditya->id,
                'supervisor_sk_number' => 'SK-RPL/2026/009',
                'current_stage' => 'sempro',
            ]
        );

        $projectBagas = ThesisProject::updateOrCreate(
            ['student_id' => $bagas->id],
            [
                'title' => 'Rancang Bangun Sistem Verifikasi Sidang Berbasis Arsitektur Micro-Frontend di Prodi RPL',
                'research_field' => 'Rekayasa Perangkat Lunak & Arsitektur Web',
                'thesis_track' => 'Jalur Skripsi',
                'supervisor_1_id' => $indira->id,
                'supervisor_2_id' => $sitiRahma->id,
                'supervisor_sk_number' => 'SK-RPL/2026/014',
                'current_stage' => 'sidang-akhir',
            ]
        );

        $projectClarissa = ThesisProject::updateOrCreate(
            ['student_id' => $clarissa->id],
            [
                'title' => 'Evaluasi Kinerja Layanan Penjadwalan Sidang Terintegrasi Menggunakan Event-Driven Queue',
                'research_field' => 'Sistem Terdistribusi & Komputasi Awan',
                'thesis_track' => 'Jalur Skripsi',
                'supervisor_1_id' => $dewi->id,
                'supervisor_2_id' => $asyifa->id,
                'supervisor_sk_number' => 'SK-RPL/2026/018',
                'current_stage' => 'yudisium',
            ]
        );

        $projectDimas = ThesisProject::updateOrCreate(
            ['student_id' => $dimas->id],
            [
                'title' => 'Implementasi Deteksi Anomali Akses API Akademik Menggunakan Machine Learning Ringan',
                'research_field' => 'Keamanan Informasi & Analitika Data',
                'thesis_track' => 'Jalur Skripsi',
                'supervisor_1_id' => $raditya->id,
                'supervisor_2_id' => $asyifa->id,
                'supervisor_sk_number' => 'SK-RPL/2026/021',
                'current_stage' => 'kelayakan',
            ]
        );

        AttendanceResume::firstOrCreate(
            [
                'student_id' => $mahasiswaRpl->id,
                'defense_label' => 'Seminar Proposal — Implementasi Arsitektur Modular untuk Layanan Akademik RPL',
            ],
            [
                'file_path' => 'resumes/mahasiswa-rpl-sempro-01.pdf',
                'file_name' => 'resume_hadir_sempro_2105001.pdf',
                'file_size_label' => '412 KB',
                'status' => 'approved',
                'reviewer_note' => 'Ringkasan alur metodologi dan catatan penguji sudah sesuai.',
                'uploaded_at' => Carbon::parse('2026-04-10 14:20:00'),
            ]
        );

        GuidanceSession::updateOrCreate(
            [
                'thesis_project_id' => $projectBagas->id,
                'supervisor_id' => $indira->id,
                'session_number' => 1,
            ],
            [
                'supervisor_slot' => 1,
                'session_date' => '2026-03-12',
                'student_material' => 'Review BAB I-III dan diagram konteks integrasi SSO serta RBAC dosen.',
                'lecturer_note' => 'Struktur rumusan masalah jelas. Lanjutkan validasi skema otorisasi.',
                'status' => 'approved',
                'approved_at' => Carbon::parse('2026-03-13 09:30:00'),
            ]
        );

        GuidanceSession::updateOrCreate(
            [
                'thesis_project_id' => $projectDimas->id,
                'supervisor_id' => $raditya->id,
                'session_number' => 1,
            ],
            [
                'supervisor_slot' => 1,
                'session_date' => '2026-04-18',
                'student_material' => 'Konsultasi dataset log akses API dan fitur ekstraksi latensi permintaan.',
                'lecturer_note' => null,
                'status' => 'pending',
                'approved_at' => null,
            ]
        );

        SupervisorEvaluation::updateOrCreate(
            [
                'thesis_project_id' => $projectBagas->id,
                'supervisor_id' => $indira->id,
            ],
            [
                'discipline_score' => 88.00,
                'methodology_score' => 86.50,
                'product_quality_score' => 90.00,
                'final_score' => 88.17,
                'weighted_contribution' => 35.27,
                'note' => 'Konsisten melakukan bimbingan mingguan dan pengujian aplikasi berjalan baik.',
                'submitted_at' => Carbon::parse('2026-04-28 11:00:00'),
            ]
        );

        $semproDimas = DefenseRegistration::updateOrCreate(
            [
                'thesis_project_id' => $projectDimas->id,
                'stage' => 'sempro',
            ],
            [
                'status' => 'completed',
                'verification_note' => 'Berkas proposal lengkap dan telah disetujui pembimbing.',
                'documents' => [
                    ['label' => 'Naskah Proposal TA', 'file_name' => 'proposal_dimas_2106109.pdf', 'verified' => true],
                    ['label' => 'Kartu Bimbingan', 'file_name' => 'log_bimbingan_dimas.pdf', 'verified' => true],
                ],
                'final_score' => 85.50,
                'grade_letter' => 'A-',
                'decision' => 'Lulus dengan Revisi Minor',
                'submitted_at' => Carbon::parse('2026-03-20 10:15:00'),
                'graded_at' => Carbon::parse('2026-04-02 15:30:00'),
            ]
        );

        $sidangBagas = DefenseRegistration::updateOrCreate(
            [
                'thesis_project_id' => $projectBagas->id,
                'stage' => 'sidang-akhir',
            ],
            [
                'status' => 'scheduled',
                'verification_note' => 'Berkas syarat sidang akhir lengkap dan telah diplot penguji.',
                'documents' => [
                    ['label' => 'Draft Skripsi Lengkap', 'file_name' => 'skripsi_bagas_2104882.pdf', 'verified' => true],
                    ['label' => 'Bukti Uji Plagiarisme', 'file_name' => 'turnitin_bagas_12pct.pdf', 'verified' => true],
                ],
                'final_score' => null,
                'grade_letter' => null,
                'decision' => null,
                'submitted_at' => Carbon::parse('2026-04-29 09:00:00'),
                'graded_at' => null,
            ]
        );

        $sidangClarissa = DefenseRegistration::updateOrCreate(
            [
                'thesis_project_id' => $projectClarissa->id,
                'stage' => 'sidang-akhir',
            ],
            [
                'status' => 'completed',
                'verification_note' => 'Seluruh dokumen revisi pasca sidang telah disahkan.',
                'documents' => [
                    ['label' => 'Naskah Skripsi Final', 'file_name' => 'skripsi_clarissa_final.pdf', 'verified' => true],
                ],
                'final_score' => 91.25,
                'grade_letter' => 'A',
                'decision' => 'Lulus Tanpa Revisi Mayor',
                'submitted_at' => Carbon::parse('2026-04-12 08:45:00'),
                'graded_at' => Carbon::parse('2026-04-21 13:15:00'),
            ]
        );

        DefenseExaminer::updateOrCreate(
            [
                'defense_registration_id' => $sidangBagas->id,
                'examiner_id' => $iqbal->id,
            ],
            [
                'examiner_order' => 1,
                'scores' => null,
                'final_score' => null,
                'notes' => null,
                'decision' => null,
                'locked_at' => null,
            ]
        );

        DefenseExaminer::updateOrCreate(
            [
                'defense_registration_id' => $sidangBagas->id,
                'examiner_id' => $dewi->id,
            ],
            [
                'examiner_order' => 2,
                'scores' => null,
                'final_score' => null,
                'notes' => null,
                'decision' => null,
                'locked_at' => null,
            ]
        );

        DefenseExaminer::updateOrCreate(
            [
                'defense_registration_id' => $sidangClarissa->id,
                'examiner_id' => $raditya->id,
            ],
            [
                'examiner_order' => 1,
                'scores' => ['sistematika' => 90, 'penguasaan' => 92, 'implementasi' => 91],
                'final_score' => 91.00,
                'notes' => ['summary' => 'Arsitektur event-driven tervalidasi melalui skenario beban.'],
                'decision' => 'Lulus',
                'locked_at' => Carbon::parse('2026-04-21 13:00:00'),
            ]
        );

        DefenseSchedule::updateOrCreate(
            ['defense_registration_id' => $semproDimas->id],
            [
                'defense_date' => '2026-04-02',
                'date_label' => 'Kamis, 02 April 2026',
                'time_slot' => '13:00 - 14:30 WIB',
                'room_name' => 'Ruang Sidang RPL 02',
                'duration_minutes' => 90,
                'is_published' => true,
            ]
        );

        DefenseSchedule::updateOrCreate(
            ['defense_registration_id' => $sidangBagas->id],
            [
                'defense_date' => '2026-05-06',
                'date_label' => 'Rabu, 06 Mei 2026',
                'time_slot' => '09:00 - 10:30 WIB',
                'room_name' => 'Ruang Sidang RPL 01',
                'duration_minutes' => 90,
                'is_published' => true,
            ]
        );

        DefenseRevision::updateOrCreate(
            [
                'defense_registration_id' => $sidangClarissa->id,
                'file_name' => 'revisi_final_clarissa_2103214.pdf',
            ],
            [
                'file_path' => 'revisions/revisi_final_clarissa_2103214.pdf',
                'file_size_label' => '2.4 MB',
                'student_note' => 'Sudah melampirkan hasil benchmark latency dan perbaikan diagram sequence.',
                'supervisor_status' => 'approved',
                'supervisor_feedback' => 'Revisi telah sesuai catatan pembimbing.',
                'supervisor_verified_at' => Carbon::parse('2026-04-24 10:00:00'),
                'examiner_status' => 'approved',
                'examiner_feedback' => 'Disetujui penguji, siap lanjut yudisium.',
                'examiner_verified_at' => Carbon::parse('2026-04-25 14:15:00'),
                'uploaded_at' => Carbon::parse('2026-04-23 16:40:00'),
            ]
        );

        YudisiumApplication::updateOrCreate(
            ['thesis_project_id' => $projectClarissa->id],
            [
                'git_repo_url' => 'https://github.com/rpl-upi/event-defense-scheduler',
                'gpa' => 3.84,
                'total_credits' => 146,
                'has_grade_e' => false,
                'transcript_verified' => true,
                'documents' => [
                    ['label' => 'Transkrip Nilai Sementara', 'file_name' => 'transkrip_clarissa.pdf', 'verified' => true],
                    ['label' => 'Bebas Pustaka & Lab', 'file_name' => 'bebas_pustaka_clarissa.pdf', 'verified' => true],
                ],
                'status' => 'ready_sk',
                'predicate' => 'Dengan Pujian (Cum Laude)',
                'yudisium_date' => '2026-05-15',
                'sk_number' => 'SK-YUD/RPL/2026/004',
                'submitted_at' => Carbon::parse('2026-04-26 11:20:00'),
                'approved_at' => Carbon::parse('2026-04-28 09:45:00'),
            ]
        );
    }
}
