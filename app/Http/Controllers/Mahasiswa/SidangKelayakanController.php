<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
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
    public function index(Request $request): Response
    {
        $student = DashboardController::resolveStudentSummary($request);
        $semproRegistration = $request->session()->get('sempro_registration');
        $semproCompleted = $semproRegistration !== null;
        $registration = $request->session()->get('kelayakan_registration');

        $requestedView = $request->query('tab');
        $initialView = ($requestedView === 'status' || ($requestedView !== 'form' && $registration !== null))
            ? 'status'
            : 'form';

        return Inertia::render('Mahasiswa/SidangKelayakan/Index', [
            'student' => $student,
            'semproCompleted' => $semproCompleted,
            'semproTitle' => is_array($semproRegistration) ? ($semproRegistration['title'] ?? null) : null,
            'registration' => $registration,
            'initialView' => $initialView,
            'requirements' => [
                ['label' => 'Sempro lulus', 'met' => $semproCompleted],
                ['label' => 'SK pembimbing terbit', 'met' => true],
                ['label' => 'Bimbingan P1 8/8', 'met' => true],
                ['label' => 'Bimbingan P2 8/8', 'met' => true],
                ['label' => 'Periode dibuka', 'met' => true],
            ],
            'statusData' => [
                'steps' => [
                    ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 4, 'label' => 'Jadwal ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 5, 'label' => 'Pelaksanaan dan Penilaian', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 6, 'label' => 'Hasil dan revisi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 7, 'label' => 'Perbaikan', 'statusLabel' => 'Sedang Berjalan', 'state' => 'current'],
                    ['number' => 8, 'label' => 'Konfirmasi Pembimbing', 'statusLabel' => 'Belum', 'state' => 'pending'],
                    ['number' => 9, 'label' => 'Konfirmasi Penguji', 'statusLabel' => 'Belum', 'state' => 'pending'],
                ],
                'finalScore' => '78,5',
                'conclusionLabel' => 'Layak dengan Perbaikan Minor',
                'conclusionTone' => 'revision',
                'canReapply' => false,
                'schedule' => [
                    'dateLabel' => 'Kamis, 19 Juni 2025',
                    'timeSlot' => '09:00 - 10:30 WIB (90 Menit)',
                    'roomName' => 'Ruang Sidang 1 (Gd. C Lt. 2)',
                    'mode' => 'Tatap Muka (Offline)',
                ],
                'supervisors' => [
                    'Dr. Budi Santoso, M.Kom.',
                    'Siti Aminah, S.T., M.T.',
                ],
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
                        'sectionTitle' => 'Form Catatan Perbaikan Sidang Kelayakan',
                        'fileName' => 'Form_Catatan_Perbaikan_Sidang_Kelayakan.rtf',
                        'subtitle' => 'Dokumen resmi catatan perbaikan 3 penguji',
                        'downloadUrl' => '/mahasiswa/sidang-kelayakan/dokumen/form-revisi',
                    ],
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->session()->get('sempro_registration') === null) {
            throw ValidationException::withMessages([
                'sempro' => 'Pendaftaran Seminar Proposal harus diselesaikan sebelum mendaftar Sidang Kelayakan.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'guidance_card_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'transcript_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'title.required' => 'Judul skripsi wajib diisi.',
            'title.min' => 'Judul skripsi minimal 10 karakter.',
            'draft_file.required' => 'Softfile Draft Skripsi & Persetujuan Pembimbing (PDF) wajib diunggah.',
            'draft_file.mimes' => 'Draft Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Laporan Turnitin Skripsi (< 20%) wajib diunggah.',
            'turnitin_file.mimes' => 'Laporan Turnitin harus berformat PDF.',
            'guidance_card_file.required' => 'Scan Kartu Bimbingan (min. 8x P1 & 8x P2) wajib diunggah.',
            'guidance_card_file.mimes' => 'Scan Kartu Bimbingan harus berformat PDF.',
            'transcript_file.required' => 'Softfile Transkrip Nilai SIAK (PDF) wajib diunggah.',
            'transcript_file.mimes' => 'Transkrip Nilai harus berformat PDF.',
        ]);

        $draftFile = $request->file('draft_file');
        $turnitinFile = $request->file('turnitin_file');
        $guidanceCardFile = $request->file('guidance_card_file');
        $transcriptFile = $request->file('transcript_file');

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
        $guidanceCardPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $guidanceCardFile,
            Str::uuid()->toString().'.'.($guidanceCardFile->extension() ?: 'pdf')
        );
        $transcriptPath = Storage::disk('local')->putFileAs(
            'kelayakan',
            $transcriptFile,
            Str::uuid()->toString().'.'.($transcriptFile->extension() ?: 'pdf')
        );

        $request->session()->put('kelayakan_registration', [
            'title' => $validated['title'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'draftFileName' => $draftFile->getClientOriginalName(),
            'draftFileSize' => $this->formatBytes((int) $draftFile->getSize()),
            'draftPath' => $draftPath,
            'turnitinFileName' => $turnitinFile->getClientOriginalName(),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'guidanceCardFileName' => $guidanceCardFile->getClientOriginalName(),
            'guidanceCardFileSize' => $this->formatBytes((int) $guidanceCardFile->getSize()),
            'guidanceCardPath' => $guidanceCardPath,
            'transcriptFileName' => $transcriptFile->getClientOriginalName(),
            'transcriptFileSize' => $this->formatBytes((int) $transcriptFile->getSize()),
            'transcriptPath' => $transcriptPath,
        ]);

        return redirect()
            ->route('mahasiswa.kelayakan.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Sidang Kelayakan berhasil dikirim.');
    }

    public function downloadDocument(Request $request, string $type): HttpResponse
    {
        if ($type !== 'form-revisi') {
            abort(404);
        }

        $student = DashboardController::resolveStudentSummary($request);
        $registration = $request->session()->get('kelayakan_registration');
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
\\qc\\b FORM CATATAN PERBAIKAN SIDANG KELAYAKAN\\b0\\par
\\qc Program Studi Rekayasa Perangkat Lunak - UPI Kampus Cibiru\\par
\\par
\\ql Nama  : {$safeName}\\par
NIM   : {$safeNim}\\par
Judul : {$safeTitle}\\par
\\par
\\b Aspek Tata Tulis:\\b0\\par
- Perbaiki penomoran tabel pada Bab III dan sesuaikan format sitasi daftar pustaka dengan pedoman terbaru.\\par
- Konsistensi istilah teknis bahasa asing perlu dimiringkan di seluruh naskah Bab I hingga Bab III.\\par
\\par
\\b Aspek Penguasaan Konsep/Teori Dasar:\\b0\\par
- Pertegas kembali landasan teori pemilihan metode pengujian pada Bab II dan Bab III.\\par
\\par
\\b Aspek Substansi Penelitian:\\b0\\par
- Tambahkan batasan skenario uji pada metodologi dan perjelas metrik evaluasi performa implementasi.\\par
}
RTF;

        return response($rtf, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="Form_Catatan_Perbaikan_Sidang_Kelayakan.rtf"',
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
