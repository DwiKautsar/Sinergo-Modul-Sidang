<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefenseExaminer extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'defense_registration_id',
        'examiner_id',
        'examiner_order',
        'scores',
        'final_score',
        'notes',
        'decision',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'examiner_order' => 'integer',
            'scores' => 'array',
            'final_score' => 'decimal:2',
            'notes' => 'array',
            'locked_at' => 'datetime',
        ];
    }

    public function defenseRegistration(): BelongsTo
    {
        return $this->belongsTo(DefenseRegistration::class);
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }
}
