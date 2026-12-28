<?php

namespace App\Support\Rbac;

final class AdminModules
{
    public const GUARD = 'web';

    public const ROLE_SUPER_ADMIN = 'Super Admin';

    public const ROLE_CONTENT_MANAGER = 'Content Manager';

    public const ROLE_LEAD_MANAGER = 'Lead Manager';

    public const ROLE_NEWSLETTER_MANAGER = 'Newsletter Manager';

    public const ROLE_STAFF_MEMBER = 'Staff Member';

    public const ROLE_ROOM_ALLOCATION_MANAGER = 'Room Allocation Manager';

    public const ROLE_ROOM_RECEPTION = 'Room Reception';

    /**
     * Specialist identities. Permissions are assigned per user via Content Access, not role name.
     *
     * @var list<string>
     */
    public const SPECIALIST_ROLES = [
        'Photographer',
        'Tent Manager',
        'Wedding Planner',
        'Event Manager',
        'Decorator',
        'DJ/Sound Manager',
        'Catering Manager',
        'Bridal/Mehndi Manager',
        'SFX Manager',
        'Content Writer',
        'Editor',
    ];

    /**
     * Content Manager may manage published CMS content areas only — not site chrome, users, or settings.
     *
     * @var list<string>
     */
    public const CONTENT_MANAGER_MODULES = [
        'gallery',
        'blog',
        'services',
        'packages',
        'testimonials',
    ];

    /**
     * @var list<string>
     */
    public const WEBSITE = [
        'home',
        'header',
        'slider',
        'about',
        'services',
        'gallery',
        'packages',
        'testimonials',
        'blog',
        'faq',
        'contact',
        'footer',
        'seo',
    ];

    /**
     * @var list<string>
     */
    public const CRM = [
        'leads',
        'newsletter',
        'estimates',
        'billing',
    ];

    /**
     * @var list<string>
     */
    public const USERS = [
        'users',
    ];

    /**
     * @var list<string>
     */
    public const ANALYTICS = [
        'analytics',
    ];

    /**
     * @var list<string>
     */
    public const OPERATIONS = [
        'room_allocation',
        'staff',
    ];

    /**
     * @var list<string>
     */
    public const ACTIONS = [
        'view',
        'create',
        'update',
        'delete',
    ];

    /**
     * @return list<string>
     */
    public static function allModules(): array
    {
        return [...self::WEBSITE, ...self::CRM, ...self::USERS, ...self::ANALYTICS, ...self::OPERATIONS];
    }

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        $permissions = [];

        foreach (self::allModules() as $module) {
            foreach (self::ACTIONS as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public static function websitePermissions(): array
    {
        $permissions = [];

        foreach (self::WEBSITE as $module) {
            foreach (self::ACTIONS as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public static function contentManagerPermissions(): array
    {
        $permissions = [];

        foreach (self::CONTENT_MANAGER_MODULES as $module) {
            foreach (['view', 'create', 'update'] as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public static function leadManagerPermissions(): array
    {
        return [
            'leads.view',
            'leads.create',
            'leads.update',
        ];
    }

    /**
     * @return list<string>
     */
    public static function newsletterManagerPermissions(): array
    {
        return [
            'newsletter.view',
            'newsletter.create',
            'newsletter.update',
        ];
    }

    /**
     * @return list<string>
     */
    public static function roomAllocationManagerPermissions(): array
    {
        return [
            'room_allocation.view',
            'room_allocation.create',
            'room_allocation.update',
            'room_allocation.delete',
        ];
    }

    /**
     * @return list<string>
     */
    public static function roomReceptionPermissions(): array
    {
        return [
            'room_allocation.view',
            'room_allocation.update',
        ];
    }

    public static function permission(string $module, string $action): string
    {
        return "{$module}.{$action}";
    }
}
