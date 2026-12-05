<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefenseRevision extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'defense_registration_id',
        'file_path',
        'file_name',
        'file_size_label',
        'student_note',
        'supervisor_status',
        'supervisor_feedback',
        'supervisor_verified_at',
        'examiner_status',
        'examiner_feedback',
        'examiner_verified_at',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'supervisor_verified_at' => 'datetime',
            'examiner_verified_at' => 'datetime',
            'uploaded_at' => 'datetime',
        ];
    }

    public function defenseRegistration(): BelongsTo
    {
        return $this->belongsTo(DefenseRegistration::class);
    }
}
