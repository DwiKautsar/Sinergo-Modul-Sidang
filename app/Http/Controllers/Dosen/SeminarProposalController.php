<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\DosenWorkspaceState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class SeminarProposalController extends Controller
{
    public function index(Request $request): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $isEmptyPreview = $request->boolean('empty');
        $search = trim((string) $request->query('q', ''));

        $assignments = $isEmptyPreview
            ? []
            : DosenWorkspaceState::getSemproAssignments($request);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $assignments = array_values(array_filter(
                $assignments,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Dosen/Pengujian/SeminarProposal/Index', [
            'lecturer' => $lecturer,
            'assignments' => $assignments,
            'search' => $search,
            'isEmptyState' => $isEmptyPreview,
        ]);
    }

    public function show(Request $request, string $nim): Response
    {
        $lecturer = DosenWorkspaceState::resolveLecturerSummary();
        $assignment = $this->findAssignmentOrFail($request, $nim);

        return Inertia::render('Dosen/Pengujian/SeminarProposal/Show', [
            'lecturer' => $lecturer,
            'assignment' => $assignment,
        ]);
    }

    public function storeEvaluation(Request $request, string $nim): RedirectResponse
    {
        $this->findAssignmentOrFail($request, $nim);

        $validated = $request->validate([
            'relevance' => ['required', 'numeric', 'min:0', 'max:100'],
            'problem_analysis' => ['required', 'numeric', 'min:0', 'max:100'],
            'literature_gap' => ['required', 'numeric', 'min:0', 'max:100'],
            'methodology' => ['required', 'numeric', 'min:0', 'max:100'],
            'writing_quality' => ['required', 'numeric', 'min:0', 'max:100'],
            'note' => ['required', 'string', 'min:10', 'max:3500'],
            'decision' => ['required', 'in:pass_no_revision,pass_with_revision,fail_reapply'],
        ], [
            'note.required' => 'Catatan kritis & rekomendasi perbaikan wajib diisi.',
            'decision.required' => 'Keputusan rekomendasi kelayakan wajib dipilih.',
        ]);

        $scores = [
            'relevance' => round((float) $validated['relevance'], 2),
            'problemAnalysis' => round((float) $validated['problem_analysis'], 2),
            'literatureGap' => round((float) $validated['literature_gap'], 2),
            'methodology' => round((float) $validated['methodology'], 2),
            'writingQuality' => round((float) $validated['writing_quality'], 2),
        ];
        $finalScore = DosenWorkspaceState::calculateSemproScore($scores);

        $assignments = DosenWorkspaceState::getSemproAssignments($request);
        foreach ($assignments as &$item) {
            if ($item['nim'] !== $nim) {
                continue;
            }

            $item['scores'] = $scores;
            $item['finalScore'] = $finalScore;
            $item['note'] = $validated['note'];
            $item['decision'] = $validated['decision'];
            $item['submittedAt'] = now()->format('d M Y · H.i') . ' WIB';
            $item['examiners'] = array_map(function (array $examiner): array {
                if (! empty($examiner['isCurrentUser'])) {
                    $examiner['statusLabel'] = 'Penilaian Terkunci';
                }

                return $examiner;
            }, $item['examiners']);

            if ($validated['decision'] === 'pass_with_revision') {
                $item['status'] = 'awaiting_revision';
                if ($item['revision'] === null) {
                    $item['revision'] = [
                        'fileName' => 'Perbaikan_Proposal_' . $item['nim'] . '.rtf',
                        'fileSize' => '2.2 MB · PDF',
                        'uploadedAt' => now()->format('d M Y · H.i') . ' WIB',
                        'studentNote' => 'Berkas revisi proposal telah disesuaikan dengan masukan penguji Desk Evaluation.',
                        'verificationStatus' => 'pending',
                        'lecturerFeedback' => '',
                    ];
                }
            } else {
                $item['status'] = 'completed';
            }
            break;
        }
        unset($item);

        DosenWorkspaceState::saveSemproAssignments($request, $assignments);

        return redirect()
            ->route('dosen.pengujian.sempro.show', ['nim' => $nim])
            ->with('success', 'Penilaian Desk Evaluation Seminar Proposal berhasil disimpan dan dikunci.');
    }

    public function verifyRevision(Request $request, string $nim): RedirectResponse
    {
        $assignment = $this->findAssignmentOrFail($request, $nim);

        if ($assignment['revision'] === null) {
            abort(404);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'lecturer_feedback' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $assignments = DosenWorkspaceState::getSemproAssignments($request);
        foreach ($assignments as &$item) {
            if ($item['nim'] !== $nim) {
                continue;
            }

            $item['revision']['verificationStatus'] = $validated['decision'];
            $item['revision']['lecturerFeedback'] = $validated['lecturer_feedback'];
            $item['status'] = $validated['decision'] === 'approved' ? 'completed' : 'awaiting_revision';
            break;
        }
        unset($item);

        DosenWorkspaceState::saveSemproAssignments($request, $assignments);

        $message = $validated['decision'] === 'approved'
            ? 'Berkas perbaikan proposal disetujui. Tahap Bimbingan & Sidang Kelayakan mahasiswa siap dibuka.'
            : 'Permintaan perbaikan ulang proposal telah dikirim ke mahasiswa.';

        return redirect()
            ->route('dosen.pengujian.sempro.show', ['nim' => $nim])
            ->with('success', $message);
    }

    public function downloadDocument(Request $request, string $nim, string $type): HttpResponse
    {
        $assignment = $this->findAssignmentOrFail($request, $nim);

        $allowed = [
            'proposal' => [
                'filename' => $assignment['proposalFileName'],
                'title' => 'NASKAH PROPOSAL SKRIPSI — SEMINAR PROPOSAL',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Judul : {$assignment['thesisTitle']}",
                    "Bidang : {$assignment['researchField']}",
                ],
            ],
            'turnitin' => [
                'filename' => $assignment['turnitinFileName'],
                'title' => 'LAPORAN SIMILARITY TURNITIN — SEMINAR PROPOSAL',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    "Berkas : {$assignment['turnitinFileName']} ({$assignment['turnitinFileSize']})",
                ],
            ],
            'revisi' => [
                'filename' => $assignment['revision']['fileName'] ?? ('Perbaikan_Proposal_' . $nim . '.rtf'),
                'title' => 'BERKAS PERBAIKAN PROPOSAL SKRIPSI',
                'lines' => [
                    "Mahasiswa : {$assignment['studentName']} ({$assignment['nim']})",
                    'Catatan Mahasiswa : ' . ($assignment['revision']['studentNote'] ?? 'Telah melakukan revisi sesuai catatan penguji.'),
                ],
            ],
        ];

        if (! isset($allowed[$type])) {
            abort(404);
        }

        if ($type === 'revisi' && $assignment['revision'] === null) {
            abort(404);
        }

        $doc = $allowed[$type];
        $content = DosenWorkspaceState::buildRtfDocument($doc['title'], $doc['lines']);

        return response($content, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="' . $doc['filename'] . '"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function findAssignmentOrFail(Request $request, string $nim): array
    {
        foreach (DosenWorkspaceState::getSemproAssignments($request) as $item) {
            if ($item['nim'] === $nim) {
                return $item;
            }
        }

        abort(404);
    }
}
