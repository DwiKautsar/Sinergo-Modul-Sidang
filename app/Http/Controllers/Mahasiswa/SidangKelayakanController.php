<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SidangKelayakanController extends Controller
{
    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['kelayakan']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Sidang Kelayakan masih terkunci. Selesaikan Seminar Proposal terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $semproRegistration = $repository->getStageRegistration($request, 'sempro');
        $semproCompleted = $semproRegistration !== null;
        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        $registration = $repository->getStageRegistration($request, 'kelayakan');
        $revisionSubmission = $repository->getStageRevision($request, 'kelayakan');

        $initialView = ($registration !== null && ($registration['status'] ?? '') !== 'failed')
            ? 'status'
            : 'form';

        $supervisors = array_map(
            fn (array $sup): string => $sup['name'],
            $guidanceSummary['supervisors']
        );

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 4, 'label' => 'Jadwal Sidang', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                ['number' => 5, 'label' => 'Hasil & Perbaikan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
            ],
            'finalScore' => '85,3',
            'conclusionLabel' => 'Layak dengan perbaikan kecil/minor',
            'conclusionTone' => 'passed',
            'canReapply' => false,
            'schedule' => [
                'dateLabel' => 'Senin, 12 Mei 2025',
                'timeSlot' => '08:30 - 10:00 WIB',
                'roomName' => 'Ruang Sidang 1 (Gd. C lt. 2)',
                'mode' => 'Tatap Muka (Offline)',
            ],
            'supervisors' => $supervisors,
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Nama Dosen 1',
                    'tataTulis' => 'Perbaiki penomoran tabel pada Bab III dan sesuaikan format sitasi daftar pustaka dengan pedoman terbaru.',
                    'penguasaanKonsep' => 'Pemahaman arsitektur sistem sudah baik, pertegas kembali landasan teori pemilihan metode pengujian.',
                    'substansiPenelitian' => 'Rumusan masalah dan tujuan penelitian selaras. Tambahkan batasan skenario uji pada bagian metodologi.',
                ],
                [
                    'order' => 2,
                    'name' => 'Nama Dosen 2',
                    'tataTulis' => 'Konsistensi istilah teknis bahasa asing perlu dimiringkan di seluruh naskah Bab I hingga Bab III.',
                    'penguasaanKonsep' => 'Mampu menjelaskan alur data dengan jelas saat sesi tanya jawab berlangsung.',
                    'substansiPenelitian' => 'Perjelas metrik evaluasi performa yang akan digunakan untuk mengukur keberhasilan implementasi.',
                ],
                [
                    'order' => 3,
                    'name' => 'Nama Dosen 3',
                    'tataTulis' => 'Struktur penulisan rapi, hanya perlu merapikan resolusi diagram alir agar lebih terbaca.',
                    'penguasaanKonsep' => 'Cukup menguasai konsep dasar rekayasa perangkat lunak yang diterapkan pada rancangan sistem.',
                    'substansiPenelitian' => 'Lampirkan contoh instrumen validasi pengguna secara ringkas pada bagian lampiran proposal.',
                ],
            ],
            'downloads' => [
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 1',
                    'fileName' => 'Revisi_Kelayakan_Penguji_1.rtf',
                    'subtitle' => '1.1 MB · Laporan resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-1',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 2',
                    'fileName' => 'Revisi_Kelayakan_Penguji_2.rtf',
                    'subtitle' => '1.1 MB · Laporan resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-2',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji 3',
                    'fileName' => 'Revisi_Kelayakan_Penguji_3.rtf',
                    'subtitle' => '1.1 MB · Laporan resmi',
                    'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/revisi-penguji-3',
                ],
            ],
        ];

        return Inertia::render('Mahasiswa/SidangKelayakan/Index', [
            'student' => $student,
            'semproCompleted' => $semproCompleted,
            'semproTitle' => is_array($semproRegistration) ? ($semproRegistration['title'] ?? null) : null,
            'guidanceSummary' => $guidanceSummary,
            'supervisors' => $supervisors,
            'registration' => $registration,
            'revisionSubmission' => $revisionSubmission,
            'initialView' => $initialView,
            'requirements' => [
                ['label' => 'Periode Pendaftaran dibuka', 'met' => true],
                ['label' => 'Seminar Proposal lulus', 'met' => $semproCompleted],
                [
                    'label' => sprintf('Bimbingan Pembimbing 1: %d dari %d', $guidanceSummary['p1Count'], $guidanceSummary['requiredCount']),
                    'met' => $guidanceSummary['p1Count'] >= $guidanceSummary['requiredCount'],
                ],
                [
                    'label' => sprintf('Bimbingan Pembimbing 2: %d dari %d', $guidanceSummary['p2Count'], $guidanceSummary['requiredCount']),
                    'met' => $guidanceSummary['p2Count'] >= $guidanceSummary['requiredCount'],
                ],
            ],
            'statusData' => $repository->buildKelayakanStatusData($request, $supervisors, $fallbackStatusData),
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->getStageRegistration($request, 'sempro') === null) {
            throw ValidationException::withMessages([
                'sempro' => 'Pendaftaran Seminar Proposal harus diselesaikan sebelum mendaftar Sidang Kelayakan.',
            ]);
        }

        $guidanceSummary = BimbinganController::buildGuidanceSummary($request);
        if (! $guidanceSummary['isRequirementMet']) {
            throw ValidationException::withMessages([
                'bimbingan' => 'Minimal 8 sesi bimbingan bersama Pembimbing 1 dan Pembimbing 2 wajib dipenuhi.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'transcript_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'guidance_card_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'title.required' => 'Judul skripsi wajib diisi.',
            'title.min' => 'Judul skripsi minimal 10 karakter.',
            'draft_file.required' => 'Softfile Skripsi (PDF) wajib diunggah.',
            'draft_file.mimes' => 'Softfile Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Laporan Turnitin (PDF) wajib diunggah.',
            'turnitin_file.mimes' => 'Laporan Turnitin harus berformat PDF.',
            'transcript_file.required' => 'Transkrip Nilai SIAK (PDF) wajib diunggah.',
            'transcript_file.mimes' => 'Transkrip Nilai harus berformat PDF.',
            'guidance_card_file.required' => 'Scan Kartu Bimbingan Lengkap wajib diunggah.',
            'guidance_card_file.mimes' => 'Scan Kartu Bimbingan harus berformat PDF, JPG, JPEG, atau PNG.',
        ]);

        $draftFile = $request->file('draft_file');
        $turnitinFile = $request->file('turnitin_file');
        $transcriptFile = $request->file('transcript_file');
        $guidanceCardFile = $request->file('guidance_card_file');

        $draftPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $draftFile,
            Str::uuid()->toString().'.'.($draftFile->extension() ?: 'pdf')
        );
        $turnitinPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $transcriptPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $transcriptFile,
            Str::uuid()->toString().'.'.($transcriptFile->extension() ?: 'pdf')
        );
        $guidanceCardPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $guidanceCardFile,
            Str::uuid()->toString().'.'.($guidanceCardFile->extension() ?: 'pdf')
        );

        $repository->saveStageRegistration($request, 'kelayakan', [
            'title' => $validated['title'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'draftFileName' => FilenameSanitizer::sanitize($draftFile->getClientOriginalName(), 'draft_kelayakan.pdf'),
            'draftFileSize' => $this->formatBytes((int) $draftFile->getSize()),
            'draftPath' => $draftPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin_kelayakan.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'guidanceCardFileName' => FilenameSanitizer::sanitize($guidanceCardFile->getClientOriginalName(), 'kartu_bimbingan.pdf'),
            'guidanceCardFileSize' => $this->formatBytes((int) $guidanceCardFile->getSize()),
            'guidanceCardPath' => $guidanceCardPath,
            'transcriptFileName' => FilenameSanitizer::sanitize($transcriptFile->getClientOriginalName(), 'transkrip.pdf'),
            'transcriptFileSize' => $this->formatBytes((int) $transcriptFile->getSize()),
            'transcriptPath' => $transcriptPath,
        ], $validated['title']);

        return redirect()
            ->route('mahasiswa.kelayakan.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Sidang Kelayakan berhasil dikirim.');
    }

    public function storeRevision(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'kelayakan') === null) {
            throw ValidationException::withMessages([
                'revision_file' => 'Anda belum memiliki pendaftaran Sidang Kelayakan yang aktif.',
            ]);
        }

        $request->validate([
            'revision_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'revision_file.required' => 'File perbaikan skripsi (PDF) wajib diunggah.',
            'revision_file.mimes' => 'File perbaikan skripsi harus berformat PDF.',
        ]);

        $revisionFile = $request->file('revision_file');
        $revisionPath = Storage::disk('local')->putFileAs(
            'kelayakan/revisions',
            $revisionFile,
            Str::uuid()->toString().'.'.($revisionFile->extension() ?: 'pdf')
        );

        $repository->saveStageRevision($request, 'kelayakan', [
            'fileName' => FilenameSanitizer::sanitize($revisionFile->getClientOriginalName(), 'perbaikan_kelayakan.pdf'),
            'fileSize' => $this->formatBytes((int) $revisionFile->getSize()),
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'filePath' => $revisionPath,
        ]);

        return redirect()
            ->route('mahasiswa.kelayakan.index', ['tab' => 'status'])
            ->with('success', 'Berkas perbaikan skripsi Sidang Kelayakan berhasil dikirim.');
    }

    public function downloadDocument(Request $request, string $type, MahasiswaPortalRepository $repository): HttpResponse
    {
        $contentMap = [
            'revisi-penguji-1' => [
                'filename' => 'Revisi_Kelayakan_Penguji_1.rtf',
                'heading' => 'FORM CATATAN PERBAIKAN SIDANG KELAYAKAN - PENGUJI 1',
                'body' => 'Tata Tulis: Perbaiki penomoran tabel Bab III. Penguasaan Konsep: Pertegas landasan teori pengujian. Substansi: Tambahkan batasan skenario uji.',
            ],
            'revisi-penguji-2' => [
                'filename' => 'Revisi_Kelayakan_Penguji_2.rtf',
                'heading' => 'FORM CATATAN PERBAIKAN SIDANG KELAYAKAN - PENGUJI 2',
                'body' => 'Tata Tulis: Konsistensi istilah asing. Penguasaan Konsep: Alur data jelas. Substansi: Perjelas metrik evaluasi performa.',
            ],
            'revisi-penguji-3' => [
                'filename' => 'Revisi_Kelayakan_Penguji_3.rtf',
                'heading' => 'FORM CATATAN PERBAIKAN SIDANG KELAYAKAN - PENGUJI 3',
                'body' => 'Tata Tulis: Rapikan resolusi diagram alir. Penguasaan Konsep: Baik. Substansi: Lampirkan instrumen validasi pengguna.',
            ],
            'form-revisi' => [
                'filename' => 'Form_Catatan_Perbaikan_Sidang_Kelayakan.rtf',
                'heading' => 'REKAP CATATAN PERBAIKAN SIDANG KELAYAKAN (3 PENGUJI)',
                'body' => 'Meliputi aspek Tata Tulis, Penguasaan Konsep/Teori Dasar, dan Substansi Penelitian.',
            ],
        ];

        if (! array_key_exists($type, $contentMap)) {
            abort(404);
        }

        $doc = $contentMap[$type];
        $student = DashboardController::resolveStudentSummary($request);
        $registration = $repository->getStageRegistration($request, 'kelayakan');
        $title = is_array($registration) && isset($registration['title'])
            ? $registration['title']
            : 'Rancangan Judul Skripsi Tugas Akhir';

        $safeName = str_replace(['\\', '{', '}'], '', $student['name']);
        $safeNim = str_replace(['\\', '{', '}'], '', $student['nim']);
        $safeTitle = str_replace(['\\', '{', '}'], '', $title);

        $rtf = <<<RTF
{\\rtf1\\ansi\\deff0
{\\fonttbl{\\f0 Times New Roman;}}
\\fs24
\\qc\\b {$doc['heading']}\\b0\\par
\\qc Program Studi Rekayasa Perangkat Lunak - UPI Kampus Cibiru\\par
\\par
\\ql Nama  : {$safeName}\\par
NIM   : {$safeNim}\\par
Judul : {$safeTitle}\\par
\\par
\\b Catatan:\\b0\\par
{$doc['body']}\\par
}
RTF;

        return response($rtf, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$doc['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format(max(1, (int) round($bytes / 1024))).' KB';
    }
}
