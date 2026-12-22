<?php

namespace App\Support\RoomAllocation;

use App\Enums\RoomSharingPreference;
use App\Models\RoomEventGuest;
use App\Models\User;

final class RoomSharingGuard
{
    /**
     * @param  list<array{
     *     guest: RoomEventGuest,
     *     male: int,
     *     female: int,
     *     sharing: RoomSharingPreference
     * }>  $occupants
     */
    public function assertCompatible(
        RoomEventGuest $incoming,
        int $male,
        int $female,
        array $occupants,
        bool $sharingConfirmed,
        bool $managerApproved,
        User $actor,
        RoomAllocationAccess $access,
    ): void {
        $incomingPref = $incoming->sharing_preference instanceof RoomSharingPreference
            ? $incoming->sharing_preference
            : RoomSharingPreference::OwnFamily;

        $others = array_values(array_filter(
            $occupants,
            fn (array $row): bool => (int) $row['guest']->id !== (int) $incoming->id
        ));

        if ($others === []) {
            if ($incomingPref === RoomSharingPreference::ManagerApproval && ! $managerApproved) {
                $this->requireManager($access, $actor, 'This guest requires manager approval before any allocation is saved.');
            }

            return;
        }

        if ($incomingPref === RoomSharingPreference::NoSharing) {
            throw new RoomAllocationException('This guest requires a private room and cannot share with other guests.');
        }

        foreach ($others as $row) {
            if ($row['sharing'] === RoomSharingPreference::NoSharing) {
                throw new RoomAllocationException(
                    'Room '.$this->guestLabel($row['guest']).' already occupies this room with a no-sharing preference.'
                );
            }
        }

        $incomingFamily = $incoming->familyKey();
        $allSameFamily = $incomingFamily !== null && collect($others)->every(
            fn (array $row): bool => $row['guest']->familyKey() === $incomingFamily
        );

        if ($incomingPref === RoomSharingPreference::OwnFamily && ! $allSameFamily) {
            throw new RoomAllocationException('This guest may only share with their own family/group.');
        }

        foreach ($others as $row) {
            if ($row['sharing'] === RoomSharingPreference::OwnFamily && ! $allSameFamily) {
                throw new RoomAllocationException(
                    $this->guestLabel($row['guest']).' may only share with their own family/group.'
                );
            }
        }

        $needsApproval = $incomingPref === RoomSharingPreference::ManagerApproval
            || collect($others)->contains(fn (array $row): bool => $row['sharing'] === RoomSharingPreference::ManagerApproval);

        if ($needsApproval && ! $managerApproved) {
            $this->requireManager($access, $actor, 'A manager must approve this shared-room arrangement before it can be saved.');
        }

        $unrelatedMixed = ! $allSameFamily && $this->hasUnrelatedMixedGender($incoming, $male, $female, $others);
        if ($unrelatedMixed) {
            throw new RoomAllocationException('Unrelated men and women cannot be placed in the same room.');
        }

        if (! $allSameFamily) {
            $this->assertSameGenderShare($incoming, $male, $female, $others, $sharingConfirmed, $incomingPref);
        }
    }

    /**
     * @param  list<array{guest: RoomEventGuest, male: int, female: int, sharing: RoomSharingPreference}>  $others
     */
    private function hasUnrelatedMixedGender(RoomEventGuest $incoming, int $male, int $female, array $others): bool
    {
        $roomMale = $male;
        $roomFemale = $female;
        foreach ($others as $row) {
            $roomMale += (int) $row['male'];
            $roomFemale += (int) $row['female'];
        }

        return $roomMale > 0 && $roomFemale > 0;
    }

    /**
     * @param  list<array{guest: RoomEventGuest, male: int, female: int, sharing: RoomSharingPreference}>  $others
     */
    private function assertSameGenderShare(
        RoomEventGuest $incoming,
        int $male,
        int $female,
        array $others,
        bool $sharingConfirmed,
        RoomSharingPreference $incomingPref,
    ): void {
        $allAllowShare = $incomingPref === RoomSharingPreference::SameGender
            || $incomingPref === RoomSharingPreference::ManagerApproval;

        foreach ($others as $row) {
            $pref = $row['sharing'];
            if ($pref !== RoomSharingPreference::SameGender && $pref !== RoomSharingPreference::ManagerApproval) {
                $allAllowShare = false;
            }
        }

        if (! $allAllowShare) {
            throw new RoomAllocationException(
                'Sharing preferences conflict. An authorized manager must decide this allocation; it will not be applied automatically.'
            );
        }

        if (! $sharingConfirmed) {
            throw new RoomAllocationException(
                'Unrelated guests can share this room only when sharing is permitted and the manager confirms the arrangement.'
            );
        }

        if ($male > 0 && $female > 0) {
            throw new RoomAllocationException('Unrelated men and women cannot be placed in the same room.');
        }
    }

    private function requireManager(RoomAllocationAccess $access, User $actor, string $message): void
    {
        if (! $access->canApproveSharing($actor)) {
            throw new RoomAllocationException($message);
        }

        throw new RoomAllocationException($message);
    }

    private function guestLabel(RoomEventGuest $guest): string
    {
        return $guest->name;
    }
}
