<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangSchedule extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'sidang_registration_id',
        'sidang_date',
        'date_label',
        'time_slot',
        'room_name',
        'duration_minutes',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'sidang_date' => 'date',
            'duration_minutes' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function sidangRegistration(): BelongsTo
    {
        return $this->belongsTo(SidangRegistration::class);
    }
}
