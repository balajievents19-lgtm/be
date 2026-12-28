<?php

namespace App\Models;

use App\Enums\StaffAttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    protected $fillable = [
        'staff_member_id',
        'work_date',
        'status',
        'in_time',
        'out_time',
        'notes',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'status' => StaffAttendanceStatus::class,
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
