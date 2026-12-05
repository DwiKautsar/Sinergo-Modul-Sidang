<?php

namespace App\Http\Controllers\Kaprodi;

use App\Http\Controllers\Controller;
use App\Services\KaprodiPortalRepository;
use App\Services\KaprodiWorkspaceState;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function beranda(Request $request, KaprodiPortalRepository $repository): Response
    {
        $kaprodi = KaprodiWorkspaceState::resolveKaprodiSummary();
        $plottingItems = $repository->getPlottingItems($request);
        $schedules = $repository->getSchedules($request);
        $yudisiumItems = $repository->getYudisiumItems($request);
        $lecturerLoads = KaprodiWorkspaceState::calculateLecturerLoads(
            $plottingItems,
            $repository->lecturersCatalog($request)
        );

        $pendingVerificationCount = count(array_filter(
            $plottingItems,
            fn (array $item): bool => in_array($item['status'], ['pending_verification', 'revision_needed'], true)
        ));
        $readyPlottingCount = count(array_filter(
            $plottingItems,
            fn (array $item): bool => $item['status'] === 'ready_plotting'
        ));
        $plottedOrScheduledCount = count(array_filter(
            $plottingItems,
            fn (array $item): bool => in_array($item['status'], ['plotted', 'scheduled'], true)
        ));

        $summarizeStage = static function (array $items, string $key, string $label): array {
            $filtered = array_values(array_filter($items, fn (array $item): bool => $item['stage'] === $key));

            return [
                'key' => $key,
                'label' => $label,
                'href' => '/kaprodi/plotting?stage=' . $key,
                'total' => count($filtered),
                'pendingVerificationCount' => count(array_filter(
                    $filtered,
                    fn (array $item): bool => in_array($item['status'], ['pending_verification', 'revision_needed'], true)
                )),
                'readyPlottingCount' => count(array_filter(
                    $filtered,
                    fn (array $item): bool => $item['status'] === 'ready_plotting'
                )),
            ];
        };

        $maxLoadCount = max(
            1,
            ...array_map(fn (array $load): int => (int) $load['examinerCount'], $lecturerLoads)
        );

        $pendingApprovals = [];

        foreach ($plottingItems as $item) {
            if ($item['status'] === 'pending_verification') {
                $pendingApprovals[] = [
                    'id' => 'verify-' . $item['id'],
                    'category' => 'Verifikasi Berkas · ' . $item['stageLabel'],
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'summary' => $item['thesisTitle'],
                    'actionLabel' => 'Periksa Kelengkapan Berkas',
                    'href' => '/kaprodi/plotting?stage=' . $item['stage'],
                ];
            } elseif ($item['status'] === 'ready_plotting') {
                $pendingApprovals[] = [
                    'id' => 'plot-' . $item['id'],
                    'category' => 'Plotting Penguji · ' . $item['stageLabel'],
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'summary' => 'Pembimbing: ' . implode(' & ', $item['supervisors']),
                    'actionLabel' => 'Tetapkan Dewan Penguji',
                    'href' => '/kaprodi/plotting?stage=' . $item['stage'],
                ];
            } elseif ($item['status'] === 'plotted') {
                $pendingApprovals[] = [
                    'id' => 'schedule-' . $item['id'],
                    'category' => 'Jadwal Sidang · ' . $item['stageLabel'],
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'summary' => 'Dewan penguji sudah lengkap; menunggu slot ruang & jam.',
                    'actionLabel' => 'Atur Jadwal Paralel',
                    'href' => '/kaprodi/jadwal',
                ];
            }
        }

        foreach ($yudisiumItems as $item) {
            if ($item['status'] !== 'approved') {
                $pendingApprovals[] = [
                    'id' => 'yudisium-' . $item['nim'],
                    'category' => 'Yudisium & SKL',
                    'studentName' => $item['studentName'],
                    'nim' => $item['nim'],
                    'summary' => "IPK {$item['gpa']} · {$item['totalCredits']} SKS · Menunggu validasi bebas nilai E & SK.",
                    'actionLabel' => 'Proses Yudisium',
                    'href' => '/kaprodi/yudisium',
                ];
            }
        }

        return Inertia::render('Kaprodi/Beranda', [
            'kaprodi' => $kaprodi,
            'charts' => [
                'plotting' => [
                    'totalSubmissions' => count($plottingItems),
                    'segments' => [
                        [
                            'label' => 'Perlu Verifikasi Berkas',
                            'count' => $pendingVerificationCount,
                            'color' => '#f59e0b',
                            'badgeClass' => 'bg-amber-500',
                        ],
                        [
                            'label' => 'Menunggu Plotting Penguji',
                            'count' => $readyPlottingCount,
                            'color' => '#0101b7',
                            'badgeClass' => 'bg-brand-primary',
                        ],
                        [
                            'label' => 'Terplotting / Terjadwal',
                            'count' => $plottedOrScheduledCount,
                            'color' => '#10b981',
                            'badgeClass' => 'bg-emerald-500',
                        ],
                    ],
                    'stages' => [
                        $summarizeStage($plottingItems, 'sempro', 'Seminar Proposal'),
                        $summarizeStage($plottingItems, 'kelayakan', 'Sidang Kelayakan'),
                        $summarizeStage($plottingItems, 'sidang-akhir', 'Sidang Akhir'),
                    ],
                ],
                'lecturerLoads' => $lecturerLoads,
                'maxLoadCount' => $maxLoadCount,
            ],
            'schedules' => array_slice($schedules, 0, 4),
            'pendingApprovals' => array_slice($pendingApprovals, 0, 6),
        ]);
    }
}
