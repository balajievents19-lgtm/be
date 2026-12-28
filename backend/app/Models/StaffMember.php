<?php

namespace App\Models;

use App\Enums\StaffWageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffMember extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'role_title',
        'wage_type',
        'wage_amount',
        'joined_on',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'wage_type' => StaffWageType::class,
            'wage_amount' => 'decimal:2',
            'joined_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(StaffSalaryPayment::class);
    }
}
