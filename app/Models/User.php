<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'sso_sub',
    'name',
    'email',
    'password',
    'role',
    'nim',
    'nip',
    'angkatan',
    'expertise',
    'faculty',
    'study_program',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'angkatan' => 'integer',
        ];
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isKaprodi(): bool
    {
        return $this->role === 'kaprodi';
    }

    public function thesisProject(): HasOne
    {
        return $this->hasOne(ThesisProject::class, 'student_id');
    }

    public function supervisedProjectsAsFirst(): HasMany
    {
        return $this->hasMany(ThesisProject::class, 'supervisor_1_id');
    }

    public function supervisedProjectsAsSecond(): HasMany
    {
        return $this->hasMany(ThesisProject::class, 'supervisor_2_id');
    }

    public function attendanceResumes(): HasMany
    {
        return $this->hasMany(AttendanceResume::class, 'student_id');
    }

    public function guidanceSessions(): HasMany
    {
        return $this->hasMany(GuidanceSession::class, 'supervisor_id');
    }

    public function supervisorEvaluations(): HasMany
    {
        return $this->hasMany(SupervisorEvaluation::class, 'supervisor_id');
    }

    public function defenseExaminerAssignments(): HasMany
    {
        return $this->hasMany(DefenseExaminer::class, 'examiner_id');
    }
}
