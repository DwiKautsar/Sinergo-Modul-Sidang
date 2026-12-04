<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BimbinganController extends Controller
{
    public const REQUIRED_SESSIONS_PER_SUPERVISOR = 8;

    public function index(Request $request): Response
    {
        $student = DashboardController::resolveStudentSummary($request);
        $semproCompleted = $request->session()->get('sempro_registration') !== null;
        $guidanceSummary = self::buildGuidanceSummary($request);

        return Inertia::render('Mahasiswa/Bimbingan/Index', [
            'student' => $student,
            'semproCompleted' => $semproCompleted,
            'guidanceSummary' => $guidanceSummary,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supervisor_slot' => ['required', 'integer', 'in:1,2'],
            'session_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'min:5', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'supervisor_slot.required' => 'Pembimbing wajib dipilih.',
            'session_date.required' => 'Tanggal bimbingan wajib diisi.',
            'topic.required' => 'Topik bimbingan wajib diisi.',
            'topic.min' => 'Topik bimbingan minimal 5 karakter.',
        ]);

        $sessions = $request->session()->get('guidance_sessions', []);
        $sessions[] = [
            'id' => 'usr-'.Str::uuid()->toString(),
            'supervisorSlot' => (int) $validated['supervisor_slot'],
            'supervisorName' => (int) $validated['supervisor_slot'] === 1
                ? 'Yulia Retnowati, M.Kom.'
                : 'Siti Aminah, S.T., M.T.',
            'sessionDate' => $validated['session_date'],
            'topic' => $validated['topic'],
            'notes' => $validated['notes'] ?: '-',
            'status' => 'Disetujui',
        ];

        $request->session()->put('guidance_sessions', $sessions);

        return redirect()
            ->route('mahasiswa.bimbingan.index')
            ->with('success', 'Sesi bimbingan berhasil ditambahkan.');
    }

    /**
     * @return array{
     *     p1Count: int,
     *     p2Count: int,
     *     requiredCount: int,
     *     isRequirementMet: bool,
     *     supervisors: array<int, array{slot: int, label: string, name: string}>,
     *     sessions: array<int, array<string, mixed>>
     * }
     */
    public static function buildGuidanceSummary(Request $request): array
    {
        $override = $request->session()->get('guidance_sessions_override');
        $baseline = is_array($override) ? $override : self::baselineSessions();
        $userSessions = $request->session()->get('guidance_sessions', []);

        $allSessions = array_values(array_merge($baseline, is_array($userSessions) ? $userSessions : []));
        $p1Count = collect($allSessions)->where('supervisorSlot', 1)->count();
        $p2Count = collect($allSessions)->where('supervisorSlot', 2)->count();

        return [
            'p1Count' => $p1Count,
            'p2Count' => $p2Count,
            'requiredCount' => self::REQUIRED_SESSIONS_PER_SUPERVISOR,
            'isRequirementMet' => $p1Count >= self::REQUIRED_SESSIONS_PER_SUPERVISOR
                && $p2Count >= self::REQUIRED_SESSIONS_PER_SUPERVISOR,
            'supervisors' => [
                [
                    'slot' => 1,
                    'label' => 'Dosen Pembimbing 1 - Yulia Retnowati, M.Kom.',
                    'name' => 'Yulia Retnowati, M.Kom.',
                ],
                [
                    'slot' => 2,
                    'label' => 'Dosen Pembimbing 2 - Siti Aminah, S.T., M.T.',
                    'name' => 'Siti Aminah, S.T., M.T.',
                ],
            ],
            'sessions' => $allSessions,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function baselineSessions(): array
    {
        $p1Topics = [
            'Penyelarasan revisi Seminar Proposal Bab I–II',
            'Validasi kebutuhan sistem & use case diagram',
            'Perancangan arsitektur aplikasi & ERD MySQL',
            'Review rancangan antarmuka & desain responsif',
            'Evaluasi implementasi modul autentikasi SSO',
            'Peninjauan modul pendaftaran & unggah dokumen',
            'Review Bab III metodologi penelitian & pengujian',
            'Finalisasi draf skripsi & persetujuan Sidang Kelayakan',
        ];

        $p2Topics = [
            'Diskusi perbaikan instrumen penelitian Sempro',
            'Standardisasi penulisan akademik & sitasi IEEE',
            'Peninjauan struktur basis data & validasi input',
            'Uji coba fungsionalitas alur utama mahasiswa',
            'Review skenario uji kelayakan perangkat lunak',
            'Pengecekan hasil uji kemiripan Turnitin awal',
            'Revisi penulisan Bab IV hasil implementasi',
            'Persetujuan maju Sidang Kelayakan',
        ];

        $sessions = [];
        foreach ($p1Topics as $idx => $topic) {
            $sessions[] = [
                'id' => 'p1-'.($idx + 1),
                'supervisorSlot' => 1,
                'supervisorName' => 'Yulia Retnowati, M.Kom.',
                'sessionDate' => sprintf('2025-05-%02d', 5 + ($idx * 3)),
                'topic' => $topic,
                'notes' => 'Disetujui pada sesi bimbingan ke-'.($idx + 1).'.',
                'status' => 'Disetujui',
            ];
        }

        foreach ($p2Topics as $idx => $topic) {
            $sessions[] = [
                'id' => 'p2-'.($idx + 1),
                'supervisorSlot' => 2,
                'supervisorName' => 'Siti Aminah, S.T., M.T.',
                'sessionDate' => sprintf('2025-05-%02d', 6 + ($idx * 3)),
                'topic' => $topic,
                'notes' => 'Disetujui pada sesi bimbingan ke-'.($idx + 1).'.',
                'status' => 'Disetujui',
            ];
        }

        return $sessions;
    }
}
