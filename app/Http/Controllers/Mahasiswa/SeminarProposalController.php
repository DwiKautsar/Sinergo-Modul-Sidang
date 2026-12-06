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

class SeminarProposalController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const RESEARCH_FIELDS = [
        'Rekayasa Perangkat Lunak & Web',
        'Kecerdasan Buatan & Sains Data',
        'Sistem Informasi & Rekayasa Kebutuhan',
        'Jaringan Komputer & Keamanan Informasi',
        'Teknologi Tepat Guna & Multimedia',
    ];

    public function index(Request $request, MahasiswaPortalRepository $repository): Response|RedirectResponse
    {
        if (! DashboardController::resolveStageAccess($request)['sempro']) {
            return redirect()
                ->route('mahasiswa.beranda.alias')
                ->with('warning', 'Tahap Seminar Proposal masih terkunci. Penuhi minimal 2 resume kehadiran sidang sah terlebih dahulu.');
        }

        $student = DashboardController::resolveStudentSummary($request);
        $resumeProgress = DashboardController::buildResumeProgress($request);
        $registration = $repository->getStageRegistration($request, 'sempro');
        $revisionSubmission = $repository->getStageRevision($request, 'sempro');

        $initialView = ($registration !== null && ($registration['status'] ?? '') !== 'failed')
            ? 'status'
            : 'form';

        $fallbackStatusData = [
            'steps' => [
                ['number' => 1, 'label' => 'Berkas terkirim', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 2, 'label' => 'Verifikasi Prodi', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 3, 'label' => 'Penguji ditetapkan', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 4, 'label' => 'Desk Evaluation', 'statusLabel' => 'Selesai', 'completed' => true],
                ['number' => 5, 'label' => 'Hasil', 'statusLabel' => 'Selesai', 'completed' => true],
            ],
            'resultLabel' => 'Layak dengan perbaikan kecil/minor',
            'isPassed' => true,
            'averageScore' => '85,3',
            'examiners' => [
                [
                    'order' => 1,
                    'name' => 'Nama Dosen 1',
                    'notes' => [
                        'Perjelas metodologi pengujian perangkat lunak pada Bab 3.',
                        'Tambahkan studi pustaka terkait arsitektur microservices.',
                    ],
                ],
                [
                    'order' => 2,
                    'name' => 'Nama Dosen 2',
                    'notes' => [
                        'Ruang lingkup batasan masalah perlu ditegaskan.',
                        'Perbaiki format kutipan sitasi IEEE.',
                    ],
                ],
            ],
            'downloads' => [
                [
                    'sectionTitle' => 'Hasil Revisi Penguji I',
                    'fileName' => 'Revisi_Sempro_Penguji_1.rtf',
                    'subtitle' => 'Form Evaluasi & Catatan Perbaikan',
                    'downloadUrl' => '/mahasiswa/seminar-proposal/dokumen/revisi-penguji-1',
                ],
                [
                    'sectionTitle' => 'Hasil Revisi Penguji II',
                    'fileName' => 'Revisi_Sempro_Penguji_2.rtf',
                    'subtitle' => 'Form Evaluasi & Catatan Perbaikan',
                    'downloadUrl' => '/mahasiswa/seminar-proposal/dokumen/revisi-penguji-2',
                ],
                [
                    'sectionTitle' => 'Template Kartu Bimbingan',
                    'fileName' => 'Template_Kartu_Bimbingan.rtf',
                    'subtitle' => 'Minimal 8x bimbingan per pembimbing',
                    'downloadUrl' => '/mahasiswa/seminar-proposal/dokumen/kartu-bimbingan',
                ],
            ],
        ];

        return Inertia::render('Mahasiswa/SeminarProposal/Index', [
            'student' => $student,
            'resumeProgress' => $resumeProgress,
            'researchFields' => self::RESEARCH_FIELDS,
            'registration' => $registration,
            'revisionSubmission' => $revisionSubmission,
            'initialView' => $initialView,
            'statusData' => $repository->buildSemproStatusData($request, $fallbackStatusData),
        ]);
    }

    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        $resumeProgress = DashboardController::buildResumeProgress($request);
        if (! $resumeProgress['isRequirementMet']) {
            throw ValidationException::withMessages([
                'resume' => 'Minimal 2 resume kehadiran sidang sah diperlukan sebelum mendaftar Seminar Proposal.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'research_field' => ['required', 'string', 'max:120'],
            'proposal_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
            'turnitin_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'sias_screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'title.required' => 'Judul proposal wajib diisi.',
            'title.min' => 'Judul proposal minimal 10 karakter.',
            'proposal_file.required' => 'Softfile Proposal Skripsi (PDF) wajib diunggah.',
            'proposal_file.mimes' => 'Softfile proposal harus berformat PDF.',
            'turnitin_file.required' => 'Laporan Turnitin (PDF) wajib diunggah.',
            'turnitin_file.mimes' => 'Laporan Turnitin harus berformat PDF.',
            'sias_screenshot.required' => 'Screenshot Daftar SIAS wajib diunggah.',
            'sias_screenshot.mimes' => 'Screenshot SIAS harus berformat JPG, JPEG, atau PNG.',
        ]);

        $proposalFile = $request->file('proposal_file');
        $turnitinFile = $request->file('turnitin_file');
        $siasFile = $request->file('sias_screenshot');

        $proposalPath = Storage::disk('local')->putFileAs(
            'sempro',
            $proposalFile,
            Str::uuid()->toString().'.'.($proposalFile->extension() ?: 'pdf')
        );
        $turnitinPath = Storage::disk('local')->putFileAs(
            'sempro',
            $turnitinFile,
            Str::uuid()->toString().'.'.($turnitinFile->extension() ?: 'pdf')
        );
        $siasPath = Storage::disk('local')->putFileAs(
            'sempro',
            $siasFile,
            Str::uuid()->toString().'.'.($siasFile->extension() ?: 'jpg')
        );

        $repository->saveStageRegistration($request, 'sempro', [
            'title' => $validated['title'],
            'researchField' => $validated['research_field'],
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'proposalFileName' => FilenameSanitizer::sanitize($proposalFile->getClientOriginalName(), 'proposal.pdf'),
            'proposalFileSize' => $this->formatBytes((int) $proposalFile->getSize()),
            'proposalPath' => $proposalPath,
            'turnitinFileName' => FilenameSanitizer::sanitize($turnitinFile->getClientOriginalName(), 'turnitin.pdf'),
            'turnitinFileSize' => $this->formatBytes((int) $turnitinFile->getSize()),
            'turnitinPath' => $turnitinPath,
            'siasFileName' => FilenameSanitizer::sanitize($siasFile->getClientOriginalName(), 'sias.png'),
            'siasFileSize' => $this->formatBytes((int) $siasFile->getSize()),
            'siasPath' => $siasPath,
        ], $validated['title'], $validated['research_field']);

        return redirect()
            ->route('mahasiswa.sempro.index', ['tab' => 'status'])
            ->with('success', 'Pendaftaran Seminar Proposal berhasil dikirim.');
    }

    public function storeRevision(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        if ($repository->isPersistedStudent($request->user()) && $repository->getStageRegistration($request, 'sempro') === null) {
            throw ValidationException::withMessages([
                'revision_file' => 'Anda belum memiliki pendaftaran Seminar Proposal yang aktif.',
            ]);
        }

        $request->validate([
            'revision_file' => ['required', 'file', 'mimes:pdf', 'max:15360'],
        ], [
            'revision_file.required' => 'File perbaikan proposal (PDF) wajib diunggah.',
            'revision_file.mimes' => 'File perbaikan proposal harus berformat PDF.',
        ]);

        $revisionFile = $request->file('revision_file');
        $revisionPath = Storage::disk('local')->putFileAs(
            'sempro/revisions',
            $revisionFile,
            Str::uuid()->toString().'.'.($revisionFile->extension() ?: 'pdf')
        );

        $repository->saveStageRevision($request, 'sempro', [
            'fileName' => FilenameSanitizer::sanitize($revisionFile->getClientOriginalName(), 'perbaikan_sempro.pdf'),
            'fileSize' => $this->formatBytes((int) $revisionFile->getSize()),
            'submittedAt' => now()->format('d M Y, H:i').' WIB',
            'filePath' => $revisionPath,
        ]);

        return redirect()
            ->route('mahasiswa.sempro.index', ['tab' => 'status'])
            ->with('success', 'Berkas perbaikan proposal berhasil dikirim.');
    }

    public function downloadDocument(Request $request, string $type, MahasiswaPortalRepository $repository): HttpResponse
    {
        $student = DashboardController::resolveStudentSummary($request);
        $registration = $repository->getStageRegistration($request, 'sempro');
        $title = $registration['title'] ?? 'Rancangan Judul Proposal Tugas Akhir';

        $contentMap = [
            'revisi-penguji-1' => [
                'filename' => 'Revisi_Sempro_Penguji_1.rtf',
                'heading' => 'FORMULIR HASIL EVALUASI SEMINAR PROPOSAL - PENGUJI 1',
                'body' => "1. Perjelas metodologi pengujian perangkat lunak pada Bab 3.\\par\n2. Tambahkan studi pustaka terkait arsitektur microservices.",
            ],
            'revisi-penguji-2' => [
                'filename' => 'Revisi_Sempro_Penguji_2.rtf',
                'heading' => 'FORMULIR HASIL EVALUASI SEMINAR PROPOSAL - PENGUJI 2',
                'body' => "1. Ruang lingkup batasan masalah perlu ditegaskan.\\par\n2. Perbaiki format kutipan sitasi IEEE.",
            ],
            'kartu-bimbingan' => [
                'filename' => 'Template_Kartu_Bimbingan.rtf',
                'heading' => 'KARTU KEGIATAN BIMBINGAN TUGAS AKHIR (S1)',
                'body' => "Minimal 8x bimbingan dengan Pembimbing I dan 8x bimbingan dengan Pembimbing II sebelum Sidang Kelayakan.",
            ],
        ];

        if (! array_key_exists($type, $contentMap)) {
            abort(404);
        }

        $doc = $contentMap[$type];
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
\\ql Nama : {$safeName}\\par
NIM  : {$safeNim}\\par
Judul: {$safeTitle}\\par
\\par
\\b Catatan / Keterangan:\\b0\\par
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
