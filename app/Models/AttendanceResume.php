<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceResume extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'defense_schedule_id',
        'defense_label',
        'file_path',
        'file_name',
        'file_size_label',
        'status',
        'reviewer_note',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function defenseSchedule(): BelongsTo
    {
        return $this->belongsTo(DefenseSchedule::class, 'defense_schedule_id');
    }
}
