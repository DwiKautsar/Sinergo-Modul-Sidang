<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DefenseSchedule extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'defense_registration_id',
        'defense_date',
        'date_label',
        'time_slot',
        'room_name',
        'duration_minutes',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'defense_date' => 'date',
            'duration_minutes' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function defenseRegistration(): BelongsTo
    {
        return $this->belongsTo(DefenseRegistration::class);
    }
}
