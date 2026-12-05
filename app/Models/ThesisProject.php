<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ThesisProject extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'title',
        'research_field',
        'thesis_track',
        'supervisor_1_id',
        'supervisor_2_id',
        'supervisor_sk_number',
        'current_stage',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function supervisor1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_1_id');
    }

    public function supervisor2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_2_id');
    }

    public function guidanceSessions(): HasMany
    {
        return $this->hasMany(GuidanceSession::class);
    }

    public function supervisorEvaluations(): HasMany
    {
        return $this->hasMany(SupervisorEvaluation::class);
    }

    public function defenseRegistrations(): HasMany
    {
        return $this->hasMany(DefenseRegistration::class);
    }

    public function yudisiumApplication(): HasOne
    {
        return $this->hasOne(YudisiumApplication::class);
    }
}
