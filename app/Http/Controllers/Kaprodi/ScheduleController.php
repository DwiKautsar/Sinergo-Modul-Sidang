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

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $schedules = KaprodiWorkspaceState::getSchedules($request);
        $plottingItems = KaprodiWorkspaceState::getPlottingItems($request);

        $unscheduledItems = array_values(array_filter(
            $plottingItems,
            fn (array $item): bool => $item['status'] === 'plotted'
        ));

        $stageFilter = (string) $request->query('stage', 'all');
        $roomFilter = (string) $request->query('room', 'all');

        $filteredSchedules = $schedules;
        if (in_array($stageFilter, ['sempro', 'kelayakan', 'sidang-akhir'], true)) {
            $filteredSchedules = array_values(array_filter(
                $filteredSchedules,
                fn (array $item): bool => $item['stage'] === $stageFilter
            ));
        }
        if ($roomFilter !== 'all' && in_array($roomFilter, KaprodiWorkspaceState::ROOMS, true)) {
            $filteredSchedules = array_values(array_filter(
                $filteredSchedules,
                fn (array $item): bool => $item['roomName'] === $roomFilter
            ));
        }

        return Inertia::render('Kaprodi/Jadwal/Index', [
            'kaprodi' => $kaprodi,
            'schedules' => $filteredSchedules,
            'unscheduledItems' => $unscheduledItems,
            'rooms' => KaprodiWorkspaceState::ROOMS,
            'timeSlotsKelayakan' => KaprodiWorkspaceState::TIME_SLOTS_KELAYAKAN,
            'timeSlotsAkhir' => KaprodiWorkspaceState::TIME_SLOTS_AKHIR,
            'stageFilter' => $stageFilter,
            'roomFilter' => $roomFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'string'],
            'date_label' => ['required', 'string', 'min:5', 'max:80'],
            'time_slot' => ['required', 'string', 'max:80'],
            'room_name' => ['required', Rule::in(KaprodiWorkspaceState::ROOMS)],
        ], [
            'item_id.required' => 'Mahasiswa yang akan dijadwalkan wajib dipilih.',
            'date_label.required' => 'Tanggal pelaksanaan sidang wajib diisi.',
            'time_slot.required' => 'Sesi jam sidang wajib dipilih.',
            'room_name.required' => 'Ruang sidang wajib dipilih.',
        ]);

        $plottingItems = KaprodiWorkspaceState::getPlottingItems($request);
        $targetIndex = null;
        foreach ($plottingItems as $idx => $item) {
            if ($item['id'] === $validated['item_id']) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            abort(404);
        }

        $target = $plottingItems[$targetIndex];
        if (count($target['examiners'] ?? []) < 2) {
            throw ValidationException::withMessages([
                'item_id' => 'Dewan Penguji harus ditetapkan terlebih dahulu sebelum mengatur jadwal.',
            ]);
        }

        $schedules = KaprodiWorkspaceState::getSchedules($request);

        foreach ($schedules as $existing) {
            if (
                $existing['dateLabel'] === $validated['date_label'] &&
                $existing['timeSlot'] === $validated['time_slot']
            ) {
                if ($existing['roomName'] === $validated['room_name']) {
                    throw ValidationException::withMessages([
                        'room_name' => "Ruang {$validated['room_name']} sudah terpakai oleh {$existing['studentName']} pada {$validated['date_label']} ({$validated['time_slot']}).",
                    ]);
                }

                $examinerConflicts = array_values(array_intersect(
                    $target['examiners'],
                    $existing['examiners'] ?? []
                ));

                if (count($examinerConflicts) > 0) {
                    $conflictList = implode(', ', $examinerConflicts);
                    throw ValidationException::withMessages([
                        'schedule' => "Bentrok jadwal penguji: {$conflictList} sudah dijadwalkan menguji {$existing['studentName']} di {$existing['roomName']} pada jam yang sama.",
                    ]);
                }
            }
        }

        $scheduleId = 'sch-' . $target['id'] . '-' . count($schedules);
        $durationLabel = match ($target['stage']) {
            'sidang-akhir' => '60 Menit',
            'kelayakan' => '90 Menit',
            default => 'Asinkron',
        };

        $newSchedule = [
            'id' => $scheduleId,
            'itemId' => $target['id'],
            'stage' => $target['stage'],
            'stageLabel' => $target['stageLabel'],
            'durationLabel' => $durationLabel,
            'nim' => $target['nim'],
            'studentName' => $target['studentName'],
            'thesisTitle' => $target['thesisTitle'],
            'dateLabel' => $validated['date_label'],
            'timeSlot' => $validated['time_slot'],
            'roomName' => $validated['room_name'],
            'supervisors' => $target['supervisors'],
            'examiners' => $target['examiners'],
            'isPublished' => false,
        ];

        array_unshift($schedules, $newSchedule);
        $plottingItems[$targetIndex]['status'] = 'scheduled';
        $plottingItems[$targetIndex]['scheduleId'] = $scheduleId;

        KaprodiWorkspaceState::saveSchedules($request, $schedules);
        KaprodiWorkspaceState::savePlottingItems($request, $plottingItems);

        return redirect()
            ->route('kaprodi.jadwal.index')
            ->with('success', "Jadwal {$target['stageLabel']} untuk {$target['studentName']} berhasil disimpan (Draft).");
    }

    public function togglePublish(Request $request, string $id): RedirectResponse
    {
        $schedules = KaprodiWorkspaceState::getSchedules($request);
        $found = false;
        $publishedState = false;

        foreach ($schedules as &$schedule) {
            if ($schedule['id'] === $id) {
                $schedule['isPublished'] = ! $schedule['isPublished'];
                $publishedState = $schedule['isPublished'];
                $found = true;
                break;
            }
        }
        unset($schedule);

        if (! $found) {
            abort(404);
        }

        KaprodiWorkspaceState::saveSchedules($request, $schedules);

        $message = $publishedState
            ? 'Jadwal berhasil dipublikasikan ke Portal Mahasiswa & Angkatan -1.'
            : 'Jadwal dikembalikan ke status Draft.';

        return redirect()
            ->route('kaprodi.jadwal.index')
            ->with('success', $message);
    }
}
