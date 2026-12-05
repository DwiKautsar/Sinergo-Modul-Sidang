<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BimbinganController extends Controller
{
    public function index(Request $request): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $students = $isEmptyPreview
            ? []
            : DosenWorkspaceState::getBimbinganStudents($request);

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

    public function show(Request $request, string $nim): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $student = $this->findStudentOrFail($request, $nim);

        return Inertia::render('Dosen/Bimbingan/Show', [
            'lecturer' => $lecturer,
            'student' => $student,
        ]);
    }

    public function reviewSession(Request $request, string $nim, int $sessionNumber): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'lecturer_note' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'decision.required' => 'Keputusan verifikasi sesi wajib dipilih.',
            'lecturer_note.required' => 'Saran atau catatan dosen wajib diisi.',
            'lecturer_note.min' => 'Saran atau catatan dosen minimal 5 karakter.',
        ]);

        $students = DosenWorkspaceState::getBimbinganStudents($request);
        $updated = false;

        foreach ($students as &$student) {
            if ($student['nim'] !== $nim) {
                continue;
            }

            foreach ($student['sessions'] as &$session) {
                if ((int) $session['sessionNumber'] === $sessionNumber) {
                    $session['status'] = $validated['decision'];
                    $session['lecturerNote'] = $validated['lecturer_note'];
                    $updated = true;
                    break 2;
                }
            }
        }
        unset($student, $session);

        if (! $updated) {
            abort(404);
        }

        DosenWorkspaceState::saveBimbinganStudents($request, $students);

        $message = $validated['decision'] === 'approved'
            ? "Sesi bimbingan #{$sessionNumber} berhasil disahkan."
            : "Sesi bimbingan #{$sessionNumber} ditandai perlu revisi mahasiswa.";

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function storeEvaluation(Request $request, string $nim): RedirectResponse
    {
        $student = $this->findStudentOrFail($request, $nim);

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

        $discipline = round((float) $validated['discipline_score'], 2);
        $methodology = round((float) $validated['methodology_score'], 2);
        $product = round((float) $validated['product_quality_score'], 2);
        $finalScore = round(($discipline * 0.30) + ($methodology * 0.35) + ($product * 0.35), 2);
        $weightedContribution = round($finalScore * 0.40, 2);

        $students = DosenWorkspaceState::getBimbinganStudents($request);
        foreach ($students as &$item) {
            if ($item['nim'] === $nim) {
                $item['d04Evaluation'] = [
                    'disciplineScore' => $discipline,
                    'methodologyScore' => $methodology,
                    'productQualityScore' => $product,
                    'finalScore' => $finalScore,
                    'weightedContribution' => $weightedContribution,
                    'note' => $validated['note'],
                    'submittedAt' => now()->format('d M Y · H.i') . ' WIB',
                ];
                break;
            }
        }
        unset($item);

        DosenWorkspaceState::saveBimbinganStudents($request, $students);

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', "Nilai Akhir Pembimbing untuk {$student['studentName']} berhasil disimpan dan dikunci.");
    }

    public function downloadCard(Request $request, string $nim): HttpResponse
    {
        $student = $this->findStudentOrFail($request, $nim);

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

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="' . $student['guidanceCardFileName'] . '"',
        ]);
    }

    public function reviewKelayakanRevision(Request $request, string $nim): RedirectResponse
    {
        $student = $this->findStudentOrFail($request, $nim);
        if (empty($student['kelayakanRevision'])) {
            abort(404);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'supervisor_feedback' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'supervisor_feedback.required' => 'Catatan pembimbing wajib diisi.',
        ]);

        $students = DosenWorkspaceState::getBimbinganStudents($request);
        foreach ($students as &$item) {
            if ($item['nim'] === $nim) {
                $item['kelayakanRevision']['status'] = $validated['decision'];
                $item['kelayakanRevision']['supervisorFeedback'] = $validated['supervisor_feedback'];
                break;
            }
        }
        unset($item);

        DosenWorkspaceState::saveBimbinganStudents($request, $students);

        $message = $validated['decision'] === 'approved'
            ? 'Revisi Sidang Kelayakan disetujui Pembimbing dan diteruskan untuk konfirmasi Dewan Penguji.'
            : 'Permintaan perbaikan ulang revisi Sidang Kelayakan telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.bimbingan.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadKelayakanRevision(Request $request, string $nim): HttpResponse
    {
        $student = $this->findStudentOrFail($request, $nim);
        if (empty($student['kelayakanRevision'])) {
            abort(404);
        }

        $revision = $student['kelayakanRevision'];
        $content = DosenWorkspaceState::buildRtfDocument('BERKAS PERBAIKAN SIDANG KELAYAKAN (PARAF PEMBIMBING)', [
            "Mahasiswa : {$student['studentName']} ({$student['nim']})",
            "Pembimbing : " . DosenWorkspaceState::resolveLecturerSummary()['name'] . " ({$student['supervisorRole']})",
            "Berkas : {$revision['fileName']} ({$revision['fileSize']})",
            "Catatan Mahasiswa : {$revision['studentNote']}",
        ]);

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="' . $revision['fileName'] . '"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findStudentOrFail(Request $request, string $nim): array
    {
        foreach (DosenWorkspaceState::getBimbinganStudents($request) as $student) {
            if ($student['nim'] === $nim) {
                return $student;
            }
        }

        abort(404);
    }
}
