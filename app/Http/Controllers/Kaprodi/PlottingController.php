<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\KaprodiWorkspaceState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlottingController extends Controller
{
    public function index(Request $request): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $stage = (string) $request->query('stage', 'all');
        if (! in_array($stage, ['all', 'sempro', 'kelayakan', 'sidang-akhir'], true)) {
            $stage = 'all';
        }
        $search = trim((string) $request->query('q', ''));

        $allItems = KaprodiWorkspaceState::getPlottingItems($request);
        $lecturerLoads = KaprodiWorkspaceState::calculateLecturerLoads($allItems);

        $filtered = $allItems;
        if ($stage !== 'all') {
            $filtered = array_values(array_filter(
                $filtered,
                fn (array $item): bool => $item['stage'] === $stage
            ));
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = array_values(array_filter(
                $filtered,
                fn (array $item): bool => str_contains(mb_strtolower($item['studentName']), $needle)
                    || str_contains(mb_strtolower($item['nim']), $needle)
                    || str_contains(mb_strtolower($item['thesisTitle']), $needle)
            ));
        }

        return Inertia::render('Kaprodi/Plotting/Index', [
            'kaprodi' => $kaprodi,
            'items' => $filtered,
            'lecturerLoads' => $lecturerLoads,
            'stage' => $stage,
            'search' => $search,
        ]);
    }

    public function verify(Request $request, string $stage, string $nim): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'note.required' => 'Catatan verifikasi berkas wajib diisi.',
        ]);

        $items = KaprodiWorkspaceState::getPlottingItems($request);
        $found = false;

        foreach ($items as &$item) {
            if ($item['stage'] === $stage && $item['nim'] === $nim) {
                $item['status'] = $validated['decision'] === 'approved'
                    ? 'ready_plotting'
                    : 'revision_needed';
                $item['verificationNote'] = $validated['note'];
                $found = true;
                break;
            }
        }
        unset($item);

        if (! $found) {
            abort(404);
        }

        KaprodiWorkspaceState::savePlottingItems($request, $items);

        $message = $validated['decision'] === 'approved'
            ? 'Berkas pendaftaran terverifikasi dan siap untuk plotting dewan penguji.'
            : 'Pendaftaran dikembalikan kepada mahasiswa untuk melengkapi berkas.';

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => $stage])
            ->with('success', $message);
    }

    public function assignBoard(Request $request, string $stage, string $nim): RedirectResponse
    {
        $lecturerNames = array_map(
            fn (array $lecturer): string => $lecturer['name'],
            KaprodiWorkspaceState::lecturersCatalog()
        );

        $rules = [
            'examiner_1' => ['required', Rule::in($lecturerNames)],
            'examiner_2' => ['required', Rule::in($lecturerNames)],
            'supervisor_1' => ['nullable', Rule::in($lecturerNames)],
            'supervisor_2' => ['nullable', Rule::in($lecturerNames)],
        ];

        if ($stage !== 'sempro') {
            $rules['examiner_3'] = ['required', Rule::in($lecturerNames)];
        }

        $validated = $request->validate($rules, [
            'examiner_1.required' => 'Dewan Penguji I wajib dipilih.',
            'examiner_2.required' => 'Dewan Penguji II wajib dipilih.',
            'examiner_3.required' => 'Dewan Penguji III wajib dipilih.',
        ]);

        $items = KaprodiWorkspaceState::getPlottingItems($request);
        $targetIndex = null;
        foreach ($items as $idx => $item) {
            if ($item['stage'] === $stage && $item['nim'] === $nim) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            abort(404);
        }

        $target = $items[$targetIndex];
        $supervisors = $target['supervisors'];

        if (! empty($validated['supervisor_1']) && ! empty($validated['supervisor_2'])) {
            if ($validated['supervisor_1'] === $validated['supervisor_2']) {
                throw ValidationException::withMessages([
                    'supervisors' => 'Pembimbing I dan Pembimbing II harus dua dosen yang berbeda.',
                ]);
            }
            $supervisors = [$validated['supervisor_1'], $validated['supervisor_2']];
        }

        $examiners = $stage === 'sempro'
            ? [$validated['examiner_1'], $validated['examiner_2']]
            : [$validated['examiner_1'], $validated['examiner_2'], $validated['examiner_3']];

        if (count(array_unique($examiners)) !== count($examiners)) {
            throw ValidationException::withMessages([
                'examiners' => 'Setiap kursi Dewan Penguji wajib diisi oleh dosen yang berbeda (tidak boleh duplikat).',
            ]);
        }

        $conflicts = array_values(array_intersect($examiners, $supervisors));
        if (count($conflicts) > 0) {
            $conflictNames = implode(', ', $conflicts);
            throw ValidationException::withMessages([
                'examiners' => "Dosen Pembimbing ({$conflictNames}) tidak diperbolehkan menjadi Dewan Penguji untuk mahasiswa yang sama.",
            ]);
        }

        $items[$targetIndex]['supervisors'] = $supervisors;
        $items[$targetIndex]['examiners'] = $examiners;
        $items[$targetIndex]['status'] = $items[$targetIndex]['scheduleId'] !== null ? 'scheduled' : 'plotted';

        KaprodiWorkspaceState::savePlottingItems($request, $items);

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => $stage])
            ->with('success', "Dewan Penguji untuk {$target['studentName']} berhasil ditetapkan.");
    }

    public function assignSupervisors(Request $request, string $nim): RedirectResponse
    {
        $lecturerNames = array_map(
            fn (array $lecturer): string => $lecturer['name'],
            KaprodiWorkspaceState::lecturersCatalog()
        );

        $validated = $request->validate([
            'supervisor_1' => ['required', Rule::in($lecturerNames)],
            'supervisor_2' => ['required', Rule::in($lecturerNames)],
            'sk_number' => ['required', 'string', 'min:5', 'max:100'],
        ], [
            'supervisor_1.required' => 'Pembimbing I wajib dipilih.',
            'supervisor_2.required' => 'Pembimbing II wajib dipilih.',
            'sk_number.required' => 'Nomor SK Pembimbing wajib diisi.',
        ]);

        if ($validated['supervisor_1'] === $validated['supervisor_2']) {
            throw ValidationException::withMessages([
                'supervisors' => 'Pembimbing I dan Pembimbing II harus dua dosen yang berbeda.',
            ]);
        }

        $items = KaprodiWorkspaceState::getPlottingItems($request);
        $targetIndex = null;
        foreach ($items as $idx => $item) {
            if ($item['stage'] === 'sempro' && $item['nim'] === $nim) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            abort(404);
        }

        $supervisors = [$validated['supervisor_1'], $validated['supervisor_2']];
        $existingExaminers = $items[$targetIndex]['examiners'] ?? [];
        $conflicts = array_values(array_intersect($supervisors, $existingExaminers));
        if (count($conflicts) > 0) {
            $conflictNames = implode(', ', $conflicts);
            throw ValidationException::withMessages([
                'supervisors' => "Dosen ({$conflictNames}) sudah terplot sebagai Dewan Penguji mahasiswa ini; pilih pembimbing lain atau ubah penguji terlebih dahulu.",
            ]);
        }

        $items[$targetIndex]['supervisors'] = $supervisors;
        $items[$targetIndex]['supervisorSkNumber'] = $validated['sk_number'];

        KaprodiWorkspaceState::savePlottingItems($request, $items);

        return redirect()
            ->route('kaprodi.plotting.index', ['stage' => 'sempro'])
            ->with('success', "Pembimbing I & II beserta {$validated['sk_number']} untuk {$items[$targetIndex]['studentName']} berhasil diterbitkan.");
    }
}
