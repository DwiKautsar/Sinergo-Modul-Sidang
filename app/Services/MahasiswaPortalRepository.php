<?php

namespace App\Services;

use App\Models\AttendanceResume;
use App\Models\GuidanceSession;
use App\Models\SidangRegistration;
use App\Models\SidangRevision;
use App\Models\SidangSchedule;
use App\Models\ThesisProject;
use App\Models\User;
use App\Models\YudisiumApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MahasiswaPortalRepository
{
    public const REQUIRED_GUIDANCE_SESSIONS = 8;

    private const STAGE_SESSION_KEYS = [
        'sempro' => 'sempro_registration',
        'kelayakan' => 'kelayakan_registration',
        'sidang-akhir' => 'sidang_akhir_registration',
    ];

    private const REVISION_SESSION_KEYS = [
        'sempro' => 'sempro_revision',
        'kelayakan' => 'kelayakan_revision',
        'sidang-akhir' => 'sidang_akhir_revision',
    ];

    public function isPersistedStudent(?User $user): bool
    {
        return $user !== null && $user->exists && $user->role === 'mahasiswa';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAttendanceResumeItems(Request $request): array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            return AttendanceResume::query()
                ->where('student_id', $user->id)
                ->orderByDesc('uploaded_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (AttendanceResume $item): array => [
                    'id' => (string) $item->id,
                    'defenseSessionId' => $item->sidang_schedule_id ?? (-1 * (int) $item->id),
                    'defenseLabel' => $item->sidang_label,
                    'fileName' => $item->file_name,
                    'fileSizeLabel' => $item->file_size_label,
                    'uploadedAt' => ($item->uploaded_at ?? $item->created_at)?->format('d M Y, H:i').' WIB',
                    'status' => $item->status,
                    'reviewerNote' => $item->reviewer_note,
                ])
                ->values()
                ->all();
        }

        $baseline = [
            [
                'id' => 'sample-approved-1',
                'defenseSessionId' => 2,
                'defenseLabel' => 'Khalisya Gladi - Implementasi Algoritma Machine Learning untuk Deteksi Dini Kualitas Air Sungai',
                'fileName' => 'resume-sidang-khalisya.pdf',
                'fileSizeLabel' => '412 KB',
                'uploadedAt' => '12 Mei 2025, 14:10 WIB',
                'status' => 'approved',
                'reviewerNote' => null,
            ],
        ];

        $uploaded = $request->session()->get('attendance_resumes', []);

        $merged = collect($baseline)->keyBy('defenseSessionId');
        foreach ($uploaded as $item) {
            $merged->put($item['defenseSessionId'], $item);
        }

        return $merged->values()->all();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveAttendanceResume(Request $request, array $payload): void
    {
        $user = $request->user();
        $sessionId = (int) $payload['defenseSessionId'];

        if ($this->isPersistedStudent($user)) {
            $scheduleExists = SidangSchedule::query()->whereKey($sessionId)->exists();

            AttendanceResume::updateOrCreate(
                [
                    'student_id' => $user->id,
                    'sidang_schedule_id' => $scheduleExists ? $sessionId : null,
                    'sidang_label' => (string) $payload['defenseLabel'],
                ],
                [
                    'file_path' => (string) $payload['storedPath'],
                    'file_name' => (string) $payload['fileName'],
                    'file_size_label' => (string) $payload['fileSizeLabel'],
                    'status' => 'approved',
                    'reviewer_note' => null,
                    'uploaded_at' => now(),
                ]
            );

            return;
        }

        $items = $request->session()->get('attendance_resumes', []);
        $filtered = array_values(array_filter(
            $items,
            fn (array $item): bool => (int) ($item['defenseSessionId'] ?? 0) !== $sessionId
        ));
        $filtered[] = $payload;

        $request->session()->put('attendance_resumes', $filtered);
    }

    /**
     * @param array<int, array<string, mixed>> $resumeItems
     * @param array<int, array<string, mixed>> $fallbackBaseGroups
     * @return array<int, array<string, mixed>>
     */
    public function getPublishedScheduleGroups(Request $request, array $resumeItems, array $fallbackBaseGroups): array
    {
        $statusBySession = collect($resumeItems)->pluck('status', 'defenseSessionId');

        if ($this->isPersistedStudent($request->user())) {
            $schedules = SidangSchedule::query()
                ->with([
                    'sidangRegistration.thesisProject.student',
                    'sidangRegistration.thesisProject.supervisor1',
                    'sidangRegistration.thesisProject.supervisor2',
                    'sidangRegistration.examiners.examiner',
                ])
                ->where('is_published', true)
                ->orderBy('sidang_date')
                ->orderBy('time_slot')
                ->get();

            if ($schedules->isNotEmpty()) {
                return $schedules
                    ->groupBy('date_label')
                    ->map(function ($group, string $dateLabel) use ($statusBySession): array {
                        $sessions = $group->map(function (SidangSchedule $schedule) use ($statusBySession): array {
                            $registration = $schedule->sidangRegistration;
                            $project = $registration?->thesisProject;
                            $studentUser = $project?->student;

                            $supervisors = array_values(array_filter([
                                $project?->supervisor1?->name,
                                $project?->supervisor2?->name,
                            ]));

                            $examiners = $registration
                                ? $registration->examiners
                                    ->sortBy('examiner_order')
                                    ->map(fn ($examiner): ?string => $examiner->examiner?->name)
                                    ->filter()
                                    ->values()
                                    ->all()
                                : [];

                            $deadlinePassed = $schedule->sidang_date !== null
                                && now()->greaterThan($schedule->sidang_date->copy()->endOfDay()->addHours(48));

                            return [
                                'id' => $schedule->id,
                                'nim' => $studentUser?->nim ?? '-',
                                'studentName' => $studentUser?->name ?? 'Mahasiswa RPL',
                                'timeSlot' => $schedule->time_slot,
                                'roomName' => $schedule->room_name,
                                'thesisTitle' => $project?->title ?? 'Judul Tugas Akhir',
                                'supervisors' => $supervisors,
                                'examiners' => $examiners,
                                'resumeDeadlinePassed' => $deadlinePassed,
                                'resumeStatus' => $statusBySession->get($schedule->id, 'none'),
                            ];
                        })->values()->all();

                        return [
                            'dateLabel' => $dateLabel,
                            'sessionCountLabel' => count($sessions).' Sesi Sidang',
                            'sessions' => $sessions,
                        ];
                    })
                    ->values()
                    ->all();
            }
        }

        return array_map(function (array $group) use ($statusBySession): array {
            $group['sessions'] = array_map(function (array $session) use ($statusBySession): array {
                $session['resumeStatus'] = $statusBySession->get($session['id'], 'none');

                return $session;
            }, $group['sessions']);

            return $group;
        }, $fallbackBaseGroups);
    }

    /**
     * @param array<int, array<string, mixed>> $fallbackBaseGroups
     * @return array<string, mixed>|null
     */
    public function findScheduleSessionById(Request $request, int $sessionId, array $fallbackBaseGroups): ?array
    {
        if ($this->isPersistedStudent($request->user())) {
            $schedule = SidangSchedule::query()
                ->with(['sidangRegistration.thesisProject.student'])
                ->where('is_published', true)
                ->find($sessionId);

            if ($schedule !== null) {
                $project = $schedule->sidangRegistration?->thesisProject;
                $studentUser = $project?->student;

                return [
                    'id' => $schedule->id,
                    'studentName' => $studentUser?->name ?? 'Mahasiswa RPL',
                    'thesisTitle' => $project?->title ?? 'Judul Tugas Akhir',
                    'resumeDeadlinePassed' => $schedule->sidang_date !== null
                        && now()->greaterThan($schedule->sidang_date->copy()->endOfDay()->addHours(48)),
                ];
            }
        }

        foreach ($fallbackBaseGroups as $group) {
            foreach ($group['sessions'] as $session) {
                if ((int) $session['id'] === $sessionId) {
                    return $session;
                }
            }
        }

        return null;
    }

    public function getThesisProject(User $user): ?ThesisProject
    {
        if (! $this->isPersistedStudent($user)) {
            return null;
        }

        return ThesisProject::query()
            ->with(['supervisor1', 'supervisor2'])
            ->where('student_id', $user->id)
            ->first();
    }

    public function ensureThesisProject(
        User $user,
        ?string $title = null,
        ?string $researchField = null,
        ?string $currentStage = null
    ): ThesisProject {
        $project = ThesisProject::query()->firstOrNew([
            'student_id' => $user->id,
        ]);

        if ($title !== null && trim($title) !== '') {
            $project->title = trim($title);
        } elseif (! $project->exists && empty($project->title)) {
            $project->title = 'Rancangan Judul Tugas Akhir';
        }

        if ($researchField !== null && trim($researchField) !== '') {
            $project->research_field = trim($researchField);
        } elseif (! $project->exists && empty($project->research_field)) {
            $project->research_field = 'Rekayasa Perangkat Lunak & Web';
        }

        if ($currentStage !== null) {
            $project->current_stage = $currentStage;
        } elseif (! $project->exists && empty($project->current_stage)) {
            $project->current_stage = 'sempro';
        }

        $project->save();

        return $project->fresh(['supervisor1', 'supervisor2']) ?? $project;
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
    public function getGuidanceSummary(Request $request, array $fallbackBaseline): array
    {
        $user = $request->user();

        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            $p1Name = $project?->supervisor1?->name ?? 'Belum ditetapkan';
            $p2Name = $project?->supervisor2?->name ?? 'Belum ditetapkan';

            $sessions = $project
                ? GuidanceSession::query()
                    ->with('supervisor')
                    ->where('thesis_project_id', $project->id)
                    ->orderBy('supervisor_slot')
                    ->orderBy('session_number')
                    ->get()
                    ->map(fn (GuidanceSession $session): array => [
                        'id' => (string) $session->id,
                        'supervisorSlot' => $session->supervisor_slot,
                        'supervisorName' => $session->supervisor?->name
                            ?? ($session->supervisor_slot === 1 ? $p1Name : $p2Name),
                        'sessionDate' => $session->session_date?->format('Y-m-d') ?? '-',
                        'topic' => $session->student_material,
                        'notes' => $session->lecturer_note ?: '-',
                        'status' => match ($session->status) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        },
                    ])
                    ->values()
                    ->all()
                : [];

            $approvedSessions = collect($sessions)->where('status', 'Disetujui');
            $p1Count = $approvedSessions->where('supervisorSlot', 1)->count();
            $p2Count = $approvedSessions->where('supervisorSlot', 2)->count();

            return [
                'p1Count' => $p1Count,
                'p2Count' => $p2Count,
                'requiredCount' => self::REQUIRED_GUIDANCE_SESSIONS,
                'isRequirementMet' => $p1Count >= self::REQUIRED_GUIDANCE_SESSIONS
                    && $p2Count >= self::REQUIRED_GUIDANCE_SESSIONS,
                'supervisors' => [
                    [
                        'slot' => 1,
                        'label' => 'Dosen Pembimbing 1 - '.$p1Name,
                        'name' => $p1Name,
                    ],
                    [
                        'slot' => 2,
                        'label' => 'Dosen Pembimbing 2 - '.$p2Name,
                        'name' => $p2Name,
                    ],
                ],
                'sessions' => $sessions,
            ];
        }

        $override = $request->session()->get('guidance_sessions_override');
        $baseline = is_array($override) ? $override : $fallbackBaseline;
        $userSessions = $request->session()->get('guidance_sessions', []);

        $allSessions = array_values(array_merge($baseline, is_array($userSessions) ? $userSessions : []));
        $p1Count = collect($allSessions)->where('supervisorSlot', 1)->count();
        $p2Count = collect($allSessions)->where('supervisorSlot', 2)->count();

        return [
            'p1Count' => $p1Count,
            'p2Count' => $p2Count,
            'requiredCount' => self::REQUIRED_GUIDANCE_SESSIONS,
            'isRequirementMet' => $p1Count >= self::REQUIRED_GUIDANCE_SESSIONS
                && $p2Count >= self::REQUIRED_GUIDANCE_SESSIONS,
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
     * @param array<string, mixed> $validated
     */
    public function addGuidanceSession(Request $request, array $validated): void
    {
        $user = $request->user();
        $slot = (int) $validated['supervisor_slot'];

        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user);
            $supervisorId = $slot === 1 ? $project->supervisor_1_id : $project->supervisor_2_id;

            if ($supervisorId === null) {
                throw ValidationException::withMessages([
                    'supervisor_slot' => 'Dosen pembimbing untuk slot ini belum ditetapkan oleh Kaprodi.',
                ]);
            }

            $nextNumber = (int) GuidanceSession::query()
                ->where('thesis_project_id', $project->id)
                ->where('supervisor_slot', $slot)
                ->max('session_number') + 1;

            GuidanceSession::create([
                'thesis_project_id' => $project->id,
                'supervisor_id' => $supervisorId,
                'supervisor_slot' => $slot,
                'session_number' => $nextNumber,
                'session_date' => $validated['session_date'],
                'student_material' => $validated['topic'],
                'lecturer_note' => $validated['notes'] ?: null,
                'status' => 'pending',
            ]);

            return;
        }

        $sessions = $request->session()->get('guidance_sessions', []);
        $sessions[] = [
            'id' => 'usr-'.Str::uuid()->toString(),
            'supervisorSlot' => $slot,
            'supervisorName' => $slot === 1
                ? 'Yulia Retnowati, M.Kom.'
                : 'Siti Aminah, S.T., M.T.',
            'sessionDate' => $validated['session_date'],
            'topic' => $validated['topic'],
            'notes' => $validated['notes'] ?: '-',
            'status' => 'Disetujui',
        ];

        $request->session()->put('guidance_sessions', $sessions);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStageRegistration(Request $request, string $stage): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', $stage)
                ->first();

            if ($registration === null) {
                return null;
            }

            $docs = is_array($registration->documents) ? $registration->documents : [];

            return array_merge($docs, [
                'id' => $registration->id,
                'title' => $docs['title'] ?? $project->title,
                'researchField' => $docs['researchField'] ?? $project->research_field,
                'submittedAt' => $docs['submittedAt']
                    ?? ($registration->submitted_at?->format('d M Y, H:i').' WIB'),
                'status' => $registration->status,
                'verificationNote' => $registration->verification_note,
                'finalScore' => $registration->final_score !== null
                    ? number_format((float) $registration->final_score, 1, ',', '')
                    : null,
                'gradeLetter' => $registration->grade_letter,
                'decision' => $registration->decision,
                'revisionSubmitted' => (bool) ($docs['revisionSubmitted'] ?? false)
                    || $registration->status === 'awaiting_revision',
            ]);
        }

        $sessionKey = self::STAGE_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey === null) {
            return null;
        }

        $value = $request->session()->get($sessionKey);

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveStageRegistration(
        Request $request,
        string $stage,
        array $payload,
        ?string $title = null,
        ?string $researchField = null
    ): void {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, $title, $researchField, $stage);

            SidangRegistration::updateOrCreate(
                [
                    'thesis_project_id' => $project->id,
                    'stage' => $stage,
                ],
                [
                    'status' => 'pending_verification',
                    'documents' => $payload,
                    'submitted_at' => now(),
                ]
            );

            return;
        }

        $sessionKey = self::STAGE_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey !== null) {
            $request->session()->put($sessionKey, $payload);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStageRevision(Request $request, string $stage): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', $stage)
                ->first();

            if ($registration === null) {
                return null;
            }

            $revision = SidangRevision::query()
                ->where('sidang_registration_id', $registration->id)
                ->latest('uploaded_at')
                ->latest('id')
                ->first();

            if ($revision === null) {
                return null;
            }

            return [
                'fileName' => $revision->file_name,
                'fileSize' => $revision->file_size_label,
                'submittedAt' => ($revision->uploaded_at ?? $revision->created_at)?->format('d M Y, H:i').' WIB',
                'filePath' => $revision->file_path,
                'supervisorStatus' => $revision->supervisor_status,
                'examinerStatus' => $revision->examiner_status,
            ];
        }

        $sessionKey = self::REVISION_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey === null) {
            return null;
        }

        $value = $request->session()->get($sessionKey);

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveStageRevision(Request $request, string $stage, array $payload): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, currentStage: $stage);

            $registration = SidangRegistration::query()->firstOrCreate(
                [
                    'thesis_project_id' => $project->id,
                    'stage' => $stage,
                ],
                [
                    'status' => 'awaiting_revision',
                    'documents' => ['title' => $project->title],
                    'submitted_at' => now(),
                ]
            );

            SidangRevision::create([
                'sidang_registration_id' => $registration->id,
                'file_path' => (string) $payload['filePath'],
                'file_name' => (string) $payload['fileName'],
                'file_size_label' => (string) $payload['fileSize'],
                'supervisor_status' => 'pending',
                'examiner_status' => 'pending',
                'uploaded_at' => now(),
            ]);

            return;
        }

        $sessionKey = self::REVISION_SESSION_KEYS[$stage] ?? null;
        if ($sessionKey !== null) {
            $request->session()->put($sessionKey, $payload);
        }
    }

    public function isSidangAkhirRevisionSubmitted(Request $request): bool
    {
        $registration = $this->getStageRegistration($request, 'sidang-akhir');
        if ($this->isPersistedStudent($request->user())) {
            return (bool) ($registration['revisionSubmitted'] ?? false);
        }

        return (bool) $request->session()->get('sidang_akhir_revision_submitted', false);
    }

    public function markSidangAkhirRevisionSubmitted(Request $request): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return;
            }

            $registration = SidangRegistration::query()
                ->where('thesis_project_id', $project->id)
                ->where('stage', 'sidang-akhir')
                ->first();

            if ($registration !== null) {
                $docs = is_array($registration->documents) ? $registration->documents : [];
                $docs['revisionSubmitted'] = true;

                $registration->forceFill([
                    'documents' => $docs,
                    'status' => $registration->status === 'completed' ? 'completed' : 'awaiting_revision',
                ])->save();
            }

            return;
        }

        $request->session()->put('sidang_akhir_revision_submitted', true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getYudisiumRegistration(Request $request): ?array
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->getThesisProject($user);
            if ($project === null) {
                return null;
            }

            $application = YudisiumApplication::query()
                ->where('thesis_project_id', $project->id)
                ->first();

            if ($application === null) {
                return null;
            }

            $docs = is_array($application->documents) ? $application->documents : [];

            return array_merge($docs, [
                'gitRepoUrl' => $application->git_repo_url,
                'submittedAt' => $docs['submittedAt']
                    ?? ($application->submitted_at?->format('d M Y, H:i').' WIB'),
                'status' => $application->status,
                'predicate' => $application->predicate,
                'skNumber' => $application->sk_number,
                'yudisiumDate' => $application->yudisium_date?->format('d M Y'),
            ]);
        }

        $value = $request->session()->get('yudisium_registration');

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function saveYudisiumRegistration(Request $request, array $payload): void
    {
        $user = $request->user();
        if ($this->isPersistedStudent($user)) {
            $project = $this->ensureThesisProject($user, currentStage: 'yudisium');

            YudisiumApplication::updateOrCreate(
                ['thesis_project_id' => $project->id],
                [
                    'git_repo_url' => (string) $payload['gitRepoUrl'],
                    'documents' => $payload,
                    'status' => 'pending_check',
                    'submitted_at' => now(),
                ]
            );

            return;
        }

        $request->session()->put('yudisium_registration', $payload);
    }
}
