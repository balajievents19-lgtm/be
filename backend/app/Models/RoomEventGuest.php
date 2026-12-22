<?php

namespace App\Models;

use App\Enums\RoomAllocationRecordStatus;
use App\Enums\RoomGuestAllocationStatus;
use App\Enums\RoomGuestType;
use App\Enums\RoomSharingPreference;
use Database\Factories\RoomEventGuestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomEventGuest extends Model
{
    /** @use HasFactory<RoomEventGuestFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $hidden = [
        'id_proof_path',
    ];

    protected $appends = [
        'has_id_proof',
    ];

    protected $fillable = [
        'event_id',
        'name',
        'mobile',
        'address',
        'family_group_name',
        'guest_reference_id',
        'guest_type',
        'male_count',
        'female_count',
        'adult_count',
        'child_count',
        'total_persons',
        'sharing_preference',
        'arrival_date',
        'departure_date',
        'special_instructions',
        'notes',
        'allocation_status',
        'key_handed_over',
        'id_checked',
        'id_proof_type',
        'id_proof_last4',
        'id_proof_path',
        'checked_in_at',
        'checked_out_at',
        'import_fingerprint',
        'missing_mobile_warning',
        'count_inconsistency',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'guest_type' => RoomGuestType::class,
            'sharing_preference' => RoomSharingPreference::class,
            'allocation_status' => RoomGuestAllocationStatus::class,
            'male_count' => 'integer',
            'female_count' => 'integer',
            'adult_count' => 'integer',
            'child_count' => 'integer',
            'total_persons' => 'integer',
            'arrival_date' => 'date',
            'departure_date' => 'date',
            'key_handed_over' => 'boolean',
            'id_checked' => 'boolean',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'missing_mobile_warning' => 'boolean',
            'count_inconsistency' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoomEvent::class, 'event_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RoomAllocation::class, 'guest_id');
    }

    public function activeAllocation(): ?RoomAllocation
    {
        return $this->allocations()
            ->where('status', RoomAllocationRecordStatus::Active->value)
            ->with(['rooms.hotel', 'rooms.room', 'receipts'])
            ->first();
    }

    public function allocatedPersons(): int
    {
        $allocation = $this->activeAllocation();

        if ($allocation === null) {
            return 0;
        }

        return (int) $allocation->rooms()->sum('persons_assigned');
    }

    public function unallocatedPersons(): int
    {
        return max(0, (int) $this->total_persons - $this->allocatedPersons());
    }

    public function familyKey(): ?string
    {
        $name = trim((string) $this->family_group_name);

        return $name === '' ? null : mb_strtolower($name);
    }

    public function getHasIdProofAttribute(): bool
    {
        return filled($this->attributes['id_proof_path'] ?? null);
    }
}
