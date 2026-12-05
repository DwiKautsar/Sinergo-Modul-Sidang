<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceResume extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'sidang_schedule_id',
        'sidang_label',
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

    public function sidangSchedule(): BelongsTo
    {
        return $this->belongsTo(SidangSchedule::class, 'sidang_schedule_id');
    }
}
