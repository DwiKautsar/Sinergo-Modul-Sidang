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

class SidangAkhirController extends Controller
{
    public function index(Request $request): Response
    {
        $student = DashboardController::resolveStudentSummary($request);
        $kelayakanRegistration = $request->session()->get('kelayakan_registration');
        $semproRegistration = $request->session()->get('sempro_registration');
        $registration = $request->session()->get('sidang_akhir_registration');
        $revisionSubmitted = (bool) $request->session()->get('sidang_akhir_revision_submitted', false);

        $kelayakanCompleted = $kelayakanRegistration !== null;
        $requestedView = $request->query('tab');
        $initialView = ($requestedView === 'status' || ($requestedView !== 'form' && $registration !== null))
            ? 'status'
            : 'form';

        $prefilledTitle = 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir Berbasis Web';
        if (is_array($registration) && ! empty($registration['title'])) {
            $prefilledTitle = $registration['title'];
        } elseif (is_array($kelayakanRegistration) && ! empty($kelayakanRegistration['title'])) {
            $prefilledTitle = $kelayakanRegistration['title'];
        } elseif (is_array($semproRegistration) && ! empty($semproRegistration['title'])) {
            $prefilledTitle = $semproRegistration['title'];
        }

        return Inertia::render('Mahasiswa/SidangAkhir/Index', [
            'student' => $student,
            'kelayakanCompleted' => $kelayakanCompleted,
            'prefilledTitle' => $prefilledTitle,
            'supervisors' => [
                'Dr. Budi Santoso, M.Kom.',
                'Siti Aminah, S.T., M.T.',
            ],
            'registration' => $registration,
            'initialView' => $initialView,
            'requirements' => [
                ['label' => 'Sidang Kelayakan lulus', 'met' => $kelayakanCompleted],
                ['label' => 'Periode Pendaftaran dibuka', 'met' => true],
                ['label' => 'Konfirmasi Pembimbing Selesai', 'met' => $kelayakanCompleted],
                ['label' => 'Konfirmasi Penguji Selesai', 'met' => $kelayakanCompleted],
            ],
            'statusData' => [
                'steps' => [
                    ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 4, 'label' => 'Jadwal ditetapkan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 5, 'label' => 'Pelaksanaan dan Penilaian', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 6, 'label' => 'Hasil dan revisi', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 7, 'label' => 'Perbaikan', 'statusLabel' => 'Selesai', 'state' => 'completed'],
                    ['number' => 8, 'label' => 'Konfirmasi Pembimbing', 'statusLabel' => 'Menunggu', 'state' => 'current'],
                    ['number' => 9, 'label' => 'Konfirmasi Penguji', 'statusLabel' => 'Belum', 'state' => 'pending'],
                ],
                'finalScore' => '89,2',
                'gradeLetter' => 'A-',
                'conclusionLabel' => 'Lulus dengan perbaikan kecil/minor',
                'conclusionTone' => 'passed',
                'canReapply' => false,
                'revisionBadge' => $revisionSubmitted ? 'Konfirmasi perbaikan diajukan' : 'Revisi minor, sisa 9 hari',
                'revisionSubmitted' => $revisionSubmitted,
                'schedule' => [
                    'dateLabel' => 'Kamis, 15 Mei 2025',
                    'timeSlot' => '09.00 – 10.30 WIB',
                    'roomName' => 'Ruang Sidang 204 · Gedung A',
                ],
                'confirmations' => [
                    ['roleLabel' => 'Pembimbing 1', 'status' => 'done', 'statusLabel' => 'Selesai'],
                    ['roleLabel' => 'Pembimbing 2', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
                    ['roleLabel' => 'Penguji 1', 'status' => 'done', 'statusLabel' => 'Selesai'],
                    ['roleLabel' => 'Penguji 2', 'status' => 'done', 'statusLabel' => 'Selesai'],
                    ['roleLabel' => 'Penguji 3', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
                    ['roleLabel' => 'Ketua TPPS', 'status' => 'waiting', 'statusLabel' => 'Menunggu'],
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
                        'sectionTitle' => 'Form Catatan Perbaikan Sidang Akhir',
                        'fileName' => 'Form_Catatan_Perbaikan_Sidang_Akhir.rtf',
                        'subtitle' => 'Dokumen resmi catatan perbaikan 3 penguji',
                        'downloadUrl' => '/mahasiswa/sidang-akhir/dokumen/form-revisi',
                    ],
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->session()->get('kelayakan_registration') === null) {
            throw ValidationException::withMessages([
                'kelayakan' => 'Sidang Kelayakan harus diselesaikan sebelum mendaftar Sidang Akhir.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'draft_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'sias_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ptesol_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'competency_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'title.required' => 'Judul skripsi wajib diisi.',
            'title.min' => 'Judul skripsi minimal 10 karakter.',
            'draft_file.required' => 'Softfile Skripsi (PDF) wajib diunggah.',
            'draft_file.mimes' => 'Softfile Skripsi harus berformat PDF.',
            'turnitin_file.required' => 'Laporan Turnitin (PDF) wajib diunggah.',
            'turnitin_file.mimes' => 'Laporan Turnitin harus berformat PDF.',
            'sias_file.required' => 'Screenshot Pendaftaran SIAS wajib diunggah.',
            'sias_file.mimes' => 'Screenshot SIAS harus berformat PDF, JPG, JPEG, atau PNG.',
            'ptesol_file.required' => 'Sertifikat PTESOL/TOEFL (PDF) wajib diunggah.',
            'ptesol_file.mimes' => 'Sertifikat PTESOL/TOEFL harus berformat PDF.',
            'competency_file.required' => 'Sertifikat Kompetensi wajib diunggah.',
            'competency_file.mimes' => 'Sertifikat Kompetensi harus berformat PDF, JPG, JPEG, atau PNG.',
        ]);

        $draftFile = $request->file('draft_file');
        $turnitinFile = $request->file('turnitin_file');
        $siasFile = $request->file('sias_file');
        $ptesolFile = $request->file('ptesol_file');
        $competencyFile = $request->file('competency_file');

        $draftPath = Storage::disk('local')->putFileAs(
            'sidang-akhir',
            $draftFile,
            Str::uuid()->toString().'.'.($draftFile->extension() ?: 'pdf')
        );
        $turnitinPath = Storage::disk('local')->putFileAs(
            'sidang-akhir',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $siasPath = Storage::disk('local')->putFileAs(
            'sidang-akhir',
            $siasFile,
            Str::uuid()->toString().'.'.($siasFile->extension() ?: 'pdf')
        );
        $ptesolPath = Storage::disk('local')->putFileAs(
            'sidang-akhir',
            $ptesolFile,
            Str::uuid()->toString().'.'.($ptesolFile->extension() ?: 'pdf')
        );
        $competencyPath = Storage::disk('local')->putFileAs(
            'sidang-akhir',
            $competencyFile,
            Str::uuid()->toString().'.'.($competencyFile->extension() ?: 'pdf')
        );

        $request->session()->put('sidang_akhir_registration', [
            'title' => $validated['title'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'draftFileName' => $draftFile->getClientOriginalName(),
            'draftFileSize' => $this->formatBytes((int) $draftFile->getSize()),
            'draftPath' => $draftPath,
            'turnitinFileName' => $turnitinFile->getClientOriginalName(),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'siasFileName' => $siasFile->getClientOriginalName(),
            'siasFileSize' => $this->formatBytes((int) $siasFile->getSize()),
            'siasPath' => $siasPath,
            'ptesolFileName' => $ptesolFile->getClientOriginalName(),
            'ptesolFileSize' => $this->formatBytes((int) $ptesolFile->getSize()),
            'ptesolPath' => $ptesolPath,
            'competencyFileName' => $competencyFile->getClientOriginalName(),
            'competencyFileSize' => $this->formatBytes((int) $competencyFile->getSize()),
            'competencyPath' => $competencyPath,
        ]);

        return redirect()
            ->route('mahasiswa.sidang-akhir.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Sidang Akhir berhasil dikirim.');
    }

    public function submitRevisionConfirmation(Request $request): RedirectResponse
    {
        $request->session()->put('sidang_akhir_revision_submitted', true);

        return redirect()
            ->route('mahasiswa.sidang-akhir.index', ['tab' => 'status'])
            ->with('success', 'Pengajuan konfirmasi perbaikan berhasil dikirim ke pembimbing dan penguji.');
    }

    public function downloadDocument(Request $request, string $type): HttpResponse
    {
        if ($type !== 'form-revisi') {
            abort(404);
        }

        $student = DashboardController::resolveStudentSummary($request);
        $registration = $request->session()->get('sidang_akhir_registration');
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
\\qc\\b FORM CATATAN PERBAIKAN SIDANG AKHIR\\b0\\par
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
            'Content-Disposition' => 'attachment; filename="Form_Catatan_Perbaikan_Sidang_Akhir.rtf"',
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
