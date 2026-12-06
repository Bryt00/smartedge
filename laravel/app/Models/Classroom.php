<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidIdentifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    use HasUuidIdentifier;

    protected $fillable = [
        'uuid',
        'code',
        'name',
        'building',
        'capacity',
        'room_type',
        'facilities',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function timetableSlots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->room_type) {
            'lecture_hall' => 'Lecture Hall',
            'computer_lab' => 'Computer Lab',
            'network_lab' => 'Network & Cisco Lab',
            'hardware_workshop' => 'Hardware Workshop',
            'virtual_room' => 'Virtual / Hybrid Studio',
            default => ucwords(str_replace('_', ' ', (string) $this->room_type)),
        };
    }
}

