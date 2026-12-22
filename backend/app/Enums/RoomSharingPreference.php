<?php

namespace App\Enums;

enum RoomSharingPreference: string
{
    case SameGender = 'same_gender';
    case OwnFamily = 'own_family';
    case NoSharing = 'no_sharing';
    case ManagerApproval = 'manager_approval';

    public function label(): string
    {
        return match ($this) {
            self::SameGender => 'Same-gender guests may share',
            self::OwnFamily => 'Only own family/group',
            self::NoSharing => 'No sharing; private room required',
            self::ManagerApproval => 'Manager approval required',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $preference) => [$preference->value => $preference->label()])
            ->all();
    }
}
