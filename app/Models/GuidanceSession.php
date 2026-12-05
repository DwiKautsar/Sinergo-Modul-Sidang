<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuidanceSession extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'thesis_project_id',
        'supervisor_id',
        'supervisor_slot',
        'session_number',
        'session_date',
        'student_material',
        'lecturer_note',
        'status',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'supervisor_slot' => 'integer',
            'session_number' => 'integer',
            'session_date' => 'date',
            'approved_at' => 'datetime',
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
