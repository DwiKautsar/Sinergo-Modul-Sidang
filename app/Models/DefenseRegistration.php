<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DefenseRegistration extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'thesis_project_id',
        'stage',
        'status',
        'verification_note',
        'documents',
        'final_score',
        'grade_letter',
        'decision',
        'submitted_at',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'documents' => 'array',
            'final_score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
        ];
    }

    public function thesisProject(): BelongsTo
    {
        return $this->belongsTo(ThesisProject::class);
    }

    public function examiners(): HasMany
    {
        return $this->hasMany(DefenseExaminer::class);
    }

    public function schedule(): HasOne
    {
        return $this->hasOne(DefenseSchedule::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(DefenseRevision::class);
    }
}
