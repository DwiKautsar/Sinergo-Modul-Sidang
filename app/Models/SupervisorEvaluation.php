<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisorEvaluation extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'thesis_project_id',
        'supervisor_id',
        'discipline_score',
        'methodology_score',
        'product_quality_score',
        'final_score',
        'weighted_contribution',
        'note',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'discipline_score' => 'decimal:2',
            'methodology_score' => 'decimal:2',
            'product_quality_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'weighted_contribution' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function thesisProject(): BelongsTo
    {
        return $this->belongsTo(ThesisProject::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }
}
