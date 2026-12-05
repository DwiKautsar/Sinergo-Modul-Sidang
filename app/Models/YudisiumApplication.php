<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YudisiumApplication extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'thesis_project_id',
        'git_repo_url',
        'gpa',
        'total_credits',
        'has_grade_e',
        'transcript_verified',
        'documents',
        'status',
        'predicate',
        'yudisium_date',
        'sk_number',
        'submitted_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'gpa' => 'decimal:2',
            'total_credits' => 'integer',
            'has_grade_e' => 'boolean',
            'transcript_verified' => 'boolean',
            'documents' => 'array',
            'yudisium_date' => 'date',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function thesisProject(): BelongsTo
    {
        return $this->belongsTo(ThesisProject::class);
    }
}
