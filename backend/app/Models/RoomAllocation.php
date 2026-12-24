<?php

namespace App\Models;

use App\Enums\RoomAllocationRecordStatus;
use App\Enums\RoomReceiptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomAllocation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'allocation_reference',
        'event_id',
        'guest_id',
        'stay_from',
        'stay_to',
        'total_persons',
        'status',
        'sharing_confirmed',
        'manager_approval_required',
        'manager_approved_at',
        'manager_approved_by',
        'approval_reason',
        'change_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomAllocationRecordStatus::class,
            'stay_from' => 'date',
            'stay_to' => 'date',
            'total_persons' => 'integer',
            'sharing_confirmed' => 'boolean',
            'manager_approval_required' => 'boolean',
            'manager_approved_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoomEvent::class, 'event_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(RoomEventGuest::class, 'guest_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(RoomAllocationRoom::class, 'allocation_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(RoomAllocationReceipt::class, 'allocation_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(RoomAllocationAudit::class, 'allocation_id')->orderBy('id');
    }

    public function currentReceipt(): ?RoomAllocationReceipt
    {
        return $this->receipts()
            ->where('status', RoomReceiptStatus::Current->value)
            ->orderByDesc('version')
            ->first();
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }
}
