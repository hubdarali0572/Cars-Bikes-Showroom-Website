<?php

namespace App\Support;

class Permissions
{
    public const SUPERADMIN_ROLE = 'superadmin';

    // User Permissions
    public const USER_ROLE = 'user';
    public const VIEW_USER = 'view user';
    public const CREATE_USER = 'create user';
    public const EDIT_USER = 'edit user';
    public const SHOW_USER = 'show user';
    public const DELETE_USER = 'delete user';

    // Role Permissions
    public const VIEW_ROLE = 'view role';
    public const CREATE_ROLE = 'create role';
    public const EDIT_ROLE = 'edit role';
    public const SHOW_ROLE = 'show role';
    public const DELETE_ROLE = 'delete role';

    // Category Permissions
    public const VIEW_CATEGORY = 'view category';
    public const CREATE_CATEGORY = 'create category';
    public const EDIT_CATEGORY = 'edit category';
    public const SHOW_CATEGORY = 'show category';
    public const DELETE_CATEGORY = 'delete category';

   
    // Content Permissions
    public const VIEW_CONTENT = 'view Blog';
    public const CREATE_CONTENT = 'create Blog';
    public const EDIT_CONTENT = 'edit Blog';
    public const SHOW_CONTENT = 'show Blog';
    public const DELETE_CONTENT = 'delete Blog';

    // Service Permissions
    public const VIEW_SERVICE = 'view service'; 
    public const CREATE_SERVICE = 'create service';
    public const EDIT_SERVICE = 'edit service';
    public const SHOW_SERVICE = 'show service';
    public const DELETE_SERVICE = 'delete service';

    // Client Permissions
    public const VIEW_CLIENT = 'view client';
    public const CREATE_CLIENT = 'create client';
    public const EDIT_CLIENT = 'edit client';
    public const SHOW_CLIENT = 'show client';
    public const DELETE_CLIENT = 'delete client';
    
    // Team Permissions
    public const VIEW_TEAM = 'view team';
    public const CREATE_TEAM = 'create team';
    public const EDIT_TEAM = 'edit team';
    public const SHOW_TEAM = 'show team';
    public const DELETE_TEAM = 'delete team';

     // FAQ Permissions
    public const VIEW_FAQ = 'view faq';
    public const CREATE_FAQ = 'create faq';
    public const EDIT_FAQ = 'edit faq';
    public const SHOW_FAQ = 'show faq';
    public const DELETE_FAQ = 'delete faq';

    // Activity Permissions
    public const VIEW_ACTIVITY = 'view activity';

    public const DELETE_ACTIVITY = 'delete activity';

    // 404 Log Permissions
    public const VIEW_NOT_FOUND_LOG = 'view not found log';

    public const DELETE_NOT_FOUND_LOG = 'delete not found log';

    /**
     * Canonical permission names used across routes, controllers, and the UI.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            // User Permissions
            self::VIEW_USER,
            self::CREATE_USER,
            self::EDIT_USER,
            self::SHOW_USER,
            self::DELETE_USER,
            // Role Permissions
            self::VIEW_ROLE,
            self::CREATE_ROLE,
            self::EDIT_ROLE,
            self::SHOW_ROLE,
            self::DELETE_ROLE,
            // Category Permissions
            self::VIEW_CATEGORY,
            self::CREATE_CATEGORY,
            self::EDIT_CATEGORY,
            self::SHOW_CATEGORY,
            self::DELETE_CATEGORY,
            // Content Permissions
            self::VIEW_CONTENT,
            self::CREATE_CONTENT,
            self::EDIT_CONTENT,
            self::SHOW_CONTENT,
            self::DELETE_CONTENT,
            // Service Permissions
            self::VIEW_SERVICE,
            self::CREATE_SERVICE,
            self::EDIT_SERVICE,
            self::SHOW_SERVICE,
            self::DELETE_SERVICE,
            // Client Permissions
            self::VIEW_CLIENT,
            self::CREATE_CLIENT,
            self::EDIT_CLIENT,
            self::SHOW_CLIENT,
            self::DELETE_CLIENT,
            // Team Permissions
            self::VIEW_TEAM,
            self::CREATE_TEAM,
            self::EDIT_TEAM,
            self::SHOW_TEAM,
            self::DELETE_TEAM,
            // FAQ Permissions
            self::VIEW_FAQ,
            self::CREATE_FAQ,
            self::EDIT_FAQ,
            self::SHOW_FAQ,
            self::DELETE_FAQ,
            // Activity Permissions
            self::VIEW_ACTIVITY,
            self::DELETE_ACTIVITY,
            // 404 Log Permissions
            self::VIEW_NOT_FOUND_LOG,
            self::DELETE_NOT_FOUND_LOG,
        ];
    }

    /**
     * Permission groups shown on role create/edit screens.
     *
     * @return array<string, list<string>>
     */
    public static function groups(): array
    {
        return [
            'permissions.groups.users' => [
                self::VIEW_USER,
                self::CREATE_USER,
                self::SHOW_USER,
                self::EDIT_USER,
                self::DELETE_USER,
            ],
            'permissions.groups.roles' => [
                self::VIEW_ROLE,
                self::CREATE_ROLE,
                self::SHOW_ROLE,
                self::EDIT_ROLE,
                self::DELETE_ROLE,
            ],
            'permissions.groups.categories' => [
                self::VIEW_CATEGORY,
                self::CREATE_CATEGORY,
                self::SHOW_CATEGORY,
                self::EDIT_CATEGORY,
                self::DELETE_CATEGORY,
            ],
            // 'permissions.groups.subcategories' => [
            //     self::VIEW_SUBCATEGORY,
            //     self::CREATE_SUBCATEGORY,
            //     self::SHOW_SUBCATEGORY,
            //     self::EDIT_SUBCATEGORY,
            //     self::DELETE_SUBCATEGORY,
            // ],
            'permissions.groups.contents' => [
                self::VIEW_CONTENT,
                self::CREATE_CONTENT,
                self::SHOW_CONTENT,
                self::EDIT_CONTENT,
                self::DELETE_CONTENT,
            ],
            'permissions.groups.services' => [
                self::VIEW_SERVICE,
                self::CREATE_SERVICE,
                self::SHOW_SERVICE,
                self::EDIT_SERVICE,
                self::DELETE_SERVICE,
            ],
            'permissions.groups.clients' => [
                self::VIEW_CLIENT,
                self::CREATE_CLIENT,
                self::SHOW_CLIENT,
                self::EDIT_CLIENT,
                self::DELETE_CLIENT,
            ],
            'permissions.groups.teams' => [
                    self::VIEW_TEAM,
                    self::CREATE_TEAM,
                    self::SHOW_TEAM,
                    self::EDIT_TEAM,
                    self::DELETE_TEAM,
                ],
                 'permissions.groups.faqs' => [
                    self::VIEW_FAQ,
                    self::CREATE_FAQ,
                    self::SHOW_FAQ,
                    self::EDIT_FAQ,
                    self::DELETE_FAQ,
                ],
            'permissions.groups.not_found_logs' => [
                self::VIEW_NOT_FOUND_LOG,
                self::DELETE_NOT_FOUND_LOG,
            ],
        ];
    }

    /**
     * Permission names that can be assigned to regular roles.
     * Activity logs remain superadmin-only and are never assignable.
     *
     * @return list<string>
     */
    public static function assignable(): array
    {
        return collect(self::groups())->flatten()->values()->all();
    }

    public static function isSuperAdminRole(?string $name): bool
    {
        return is_string($name) && strtolower($name) === self::SUPERADMIN_ROLE;
    }
}
