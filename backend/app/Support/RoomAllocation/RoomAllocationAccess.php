<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomEvent;
use App\Models\RoomEventStaff;
use App\Models\RoomHotel;
use App\Models\User;
use App\Support\Rbac\AdminModules;
use App\Support\Rbac\AdminUserSecurity;

final class RoomAllocationAccess
{
    public function can(User $user, string $action): bool
    {
        return $user->can(AdminModules::permission('room_allocation', $action));
    }

    public function isManager(User $user): bool
    {
        return AdminUserSecurity::isSuperAdmin($user)
            || $user->hasRole(AdminModules::ROLE_ROOM_ALLOCATION_MANAGER);
    }

    public function isReception(User $user): bool
    {
        if ($this->isManager($user)) {
            return false;
        }

        return $user->hasRole(AdminModules::ROLE_ROOM_RECEPTION);
    }

    public function seesAllEvents(User $user): bool
    {
        return $this->isManager($user);
    }

    public function canManageInventory(User $user): bool
    {
        return $this->isManager($user) && $this->can($user, 'update');
    }

    public function canManageEvents(User $user): bool
    {
        return $this->isManager($user) && $this->can($user, 'create');
    }

    public function canAccessEvent(User $user, RoomEvent $event): bool
    {
        if (! $this->can($user, 'view')) {
            return false;
        }

        if ($this->seesAllEvents($user)) {
            return true;
        }

        return RoomEventStaff::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function canManageEvent(User $user, RoomEvent $event): bool
    {
        if (! $this->isManager($user) || ! $this->can($user, 'update')) {
            return false;
        }

        return $this->canAccessEvent($user, $event);
    }

    public function canAllocate(User $user, RoomEvent $event): bool
    {
        if (! $this->can($user, 'update')) {
            return false;
        }

        if ($this->isManager($user)) {
            return $this->canAccessEvent($user, $event);
        }

        if (! $this->isReception($user)) {
            return false;
        }

        return RoomEventStaff::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where('can_manage', true)
            ->exists();
    }

    public function canApproveSharing(User $user): bool
    {
        return $this->isManager($user) && $this->can($user, 'update');
    }

    public function canViewHotel(User $user, RoomHotel $hotel): bool
    {
        if ($this->seesAllEvents($user)) {
            return true;
        }

        $eventIds = RoomEventStaff::query()
            ->where('user_id', $user->id)
            ->pluck('event_id');

        return $hotel->eventAssignments()
            ->whereIn('event_id', $eventIds)
            ->exists();
    }

    /**
     * @return list<int>
     */
    public function assignedEventIds(User $user): array
    {
        return RoomEventStaff::query()
            ->where('user_id', $user->id)
            ->pluck('event_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
