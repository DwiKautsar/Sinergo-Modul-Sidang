<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenPortalRepository;
use App\Services\DosenWorkspaceState;
use App\Support\FilenameSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BimbinganController extends Controller
{
    public function index(Request $request, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $students = $isEmptyPreview
            ? []
            : $repository->getBimbinganStudents($request);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $students = array_values(array_filter(
                $students,
                fn (array $student): bool => str_contains(mb_strtolower($student['studentName']), $needle)
                    || str_contains(mb_strtolower($student['nim']), $needle)
                    || str_contains(mb_strtolower($student['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Bimbingan/Index', [
            'lecturer' => $lecturer,
            'students' => $students,
            'search' => $search,
            'isEmptyState' => $isEmptyPreview,
        ]);
    }

    public function show(Request $request, string $nim, DosenPortalRepository $repository): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $student = $this->findStudentOrFail($request, $nim, $repository);

        return Inertia::render('Dosen/Bimbingan/Show', [
            'lecturer' => $lecturer,
            'student' => $student,
        ]);
    }

    public function reviewSession(Request $request, string $nim, int $sessionNumber, DosenPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'lecturer_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'decision.required' => 'Keputusan verifikasi sesi wajib dipilih.',
            'lecturer_note.required' => 'Saran atau catatan dosen wajib diisi.',
            'lecturer_note.min' => 'Saran atau catatan dosen minimal 5 karakter.',
        ]);

        $repository->reviewGuidanceSession(
            $request,
            $nim,
            $sessionNumber,
            (string) $validated['decision'],
            (string) $validated['lecturer_note']
        );

        $message = $validated['decision'] === 'approved'
            ? "Sesi bimbingan #{$sessionNumber} berhasil disahkan."
            : "Sesi bimbingan #{$sessionNumber} ditandai perlu revisi mahasiswa.";

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function storeEvaluation(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $student = $this->findStudentOrFail($request, $nim, $repository);

        if ((int) $student['approvedCount'] < (int) $student['requiredSessions']) {
            throw ValidationException::withMessages([
                'sessions' => "Minimal {$student['requiredSessions']} sesi bimbingan harus disahkan sebelum mengisi Nilai Pembimbing.",
            ]);
        }

        $validated = $request->validate([
            'discipline_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'methodology_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'product_quality_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'discipline_score.required' => 'Nilai kedisiplinan & proses bimbingan wajib diisi.',
            'methodology_score.required' => 'Nilai penguasaan materi & metodologi wajib diisi.',
            'product_quality_score.required' => 'Nilai kualitas naskah & produk wajib diisi.',
            'note.required' => 'Catatan evaluasi pembimbing wajib diisi.',
        ]);

        $studentName = $repository->storeSupervisorEvaluation($request, $nim, $validated);

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', "Nilai Akhir Pembimbing untuk {$studentName} berhasil disimpan dan dikunci.");
    }

    public function downloadCard(Request $request, string $nim, DosenPortalRepository $repository): HttpResponse
    {
        $student = $this->findStudentOrFail($request, $nim, $repository);

        $lines = [
            "Nama Mahasiswa : {$student['studentName']}",
            "NIM : {$student['nim']}",
            "{$student['supervisorRole']} : " . DosenWorkspaceState::resolveLecturerSummary()['name'],
            $student['skNumber'],
            "Judul Skripsi : {$student['thesisTitle']}",
            "Progres Pengesahan : {$student['approvedCount']}/{$student['requiredSessions']} Sesi Sah",
            '',
            'Riwayat Sesi Bimbingan:',
        ];

        foreach ($student['sessions'] as $session) {
            $lines[] = "#{$session['sessionNumber']} ({$session['sessionDate']}) [{$session['status']}] - {$session['studentMaterial']}";
            $lines[] = "   Catatan Dosen: {$session['lecturerNote']}";
        }

        $content = DosenWorkspaceState::buildRtfDocument('KARTU BIMBINGAN SKRIPSI — SI RPL UPI', $lines);

        $safeCardName = FilenameSanitizer::sanitize((string) $student['guidanceCardFileName'], 'Kartu_Bimbingan.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeCardName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reviewKelayakanRevision(Request $request, string $nim, DosenPortalRepository $repository): RedirectResponse
    {
        $student = $this->findStudentOrFail($request, $nim, $repository);
        if (empty($student['kelayakanRevision'])) {
            abort(404);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'supervisor_feedback' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'supervisor_feedback.required' => 'Catatan pembimbing wajib diisi.',
        ]);

        $repository->reviewKelayakanRevision(
            $request,
            $nim,
            (string) $validated['decision'],
            (string) $validated['supervisor_feedback']
        );

        $message = $validated['decision'] === 'approved'
            ? 'Revisi Sidang Kelayakan disetujui Pembimbing dan diteruskan untuk konfirmasi Dewan Penguji.'
            : 'Permintaan perbaikan ulang revisi Sidang Kelayakan telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadKelayakanRevision(Request $request, string $nim, DosenPortalRepository $repository): SymfonyResponse
    {
        $student = $this->findStudentOrFail($request, $nim, $repository);
        if (empty($student['kelayakanRevision'])) {
            abort(404);
        }

        $uploadedFile = $repository->resolveUploadedFilePath($request, 'kelayakan-revision-bimbingan', $nim, 'revisi');
        if ($uploadedFile !== null) {
            return Storage::disk('local')->download(
                $uploadedFile['path'],
                $uploadedFile['downloadName'],
                ['X-Content-Type-Options' => 'nosniff']
            );
        }

        $revision = $student['kelayakanRevision'];
        $content = DosenWorkspaceState::buildRtfDocument('BERKAS PERBAIKAN SIDANG KELAYAKAN (PARAF PEMBIMBING)', [
            "Mahasiswa : {$student['studentName']} ({$student['nim']})",
            "Pembimbing : " . DosenWorkspaceState::resolveLecturerSummary()['name'] . " ({$student['supervisorRole']})",
            "Berkas : {$revision['fileName']} ({$revision['fileSize']})",
            "Catatan Mahasiswa : {$revision['studentNote']}",
        ]);

        $safeRevisionName = FilenameSanitizer::sanitize((string) $revision['fileName'], 'Perbaikan_Kelayakan.rtf');

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="'.$safeRevisionName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findStudentOrFail(Request $request, string $nim, DosenPortalRepository $repository): array
    {
        foreach ($repository->getBimbinganStudents($request) as $student) {
            if ($student['nim'] === $nim) {
                return $student;
            }
        }

        abort(404);
    }
}
