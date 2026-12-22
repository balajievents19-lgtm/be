<?php

namespace App\Models;

use App\Enums\RoomEventStatus;
use App\Support\RoomAllocation\RoomAllocationAccess;
use Database\Factories\RoomEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomEvent extends Model
{
    /** @use HasFactory<RoomEventFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'name',
        'reference_number',
        'arrival_date',
        'departure_date',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomEventStatus::class,
            'arrival_date' => 'date',
            'departure_date' => 'date',
        ];
    }

    public function hotelAssignments(): HasMany
    {
        return $this->hasMany(RoomEventHotel::class, 'event_id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(RoomEventStaff::class, 'event_id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(RoomEventGuest::class, 'event_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RoomAllocation::class, 'event_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('room_allocation.view') === false) {
            return $query->whereRaw('1 = 0');
        }

        if (app(RoomAllocationAccess::class)->seesAllEvents($user)) {
            return $query;
        }

        $ids = RoomEventStaff::query()
            ->where('user_id', $user->id)
            ->pluck('event_id');

        return $query->whereIn('id', $ids);
    }
}
