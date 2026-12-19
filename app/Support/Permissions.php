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

    // Brand Permissions
    public const VIEW_BRAND = 'view brand';
    public const CREATE_BRAND = 'create brand';
    public const EDIT_BRAND = 'edit brand';
    public const SHOW_BRAND = 'show brand';
    public const DELETE_BRAND = 'delete brand';

    // Vechicle Model Permissions
    public const VIEW_VEHICLE_MODEL = 'view vehicle model';
    public const CREATE_VEHICLE_MODEL = 'create vehicle model';
    public const EDIT_VEHICLE_MODEL = 'edit vehicle model';
    public const SHOW_VEHICLE_MODEL = 'show vehicle model';
    public const DELETE_VEHICLE_MODEL = 'delete vehicle model';

    // Vechicle  Permissions
    public const VIEW_VEHICLE = 'view vehicle model';
    public const CREATE_VEHICLE = 'create vehicle model';
    public const EDIT_VEHICLE = 'edit vehicle model';
    public const SHOW_VEHICLE = 'show vehicle model';
    public const DELETE_VEHICLE = 'delete vehicle model';

    // Service Permissions
    public const VIEW_SERVICE = 'view service';
    public const CREATE_SERVICE = 'create service';
    public const EDIT_SERVICE = 'edit service';
    public const SHOW_SERVICE = 'show service';
    public const DELETE_SERVICE = 'delete service';
    // Gallery Permissions
    public const VIEW_GALLERY   = 'view gallery';
    public const CREATE_GALLERY = 'create gallery';
    public const EDIT_GALLERY   = 'edit gallery';
    public const SHOW_GALLERY   = 'show gallery';
    public const DELETE_GALLERY = 'delete gallery';

    // Client Permissions
    public const VIEW_CLIENT = 'view client';
    public const CREATE_CLIENT = 'create client';
    public const EDIT_CLIENT = 'edit client';
    public const SHOW_CLIENT = 'show client';
    public const DELETE_CLIENT = 'delete client';

    // Customer Permissions
    public const VIEW_CUSTOMER = 'view customer';
    public const CREATE_CUSTOMER = 'create customer';
    public const EDIT_CUSTOMER = 'edit customer';
    public const SHOW_CUSTOMER = 'show customer';
    public const DELETE_CUSTOMER = 'delete customer';

    // Supplier Permissions
    public const VIEW_SUPPLIER = 'view supplier';
    public const CREATE_SUPPLIER = 'create supplier';
    public const EDIT_SUPPLIER = 'edit supplier';
    public const SHOW_SUPPLIER = 'show supplier';
    public const DELETE_SUPPLIER = 'delete supplier';

    // Purchase Permissions
    public const VIEW_PURCHASE = 'view purchase';
    public const CREATE_PURCHASE = 'create purchase';
    public const SHOW_PURCHASE = 'show purchase';

    // Sale Permissions
    public const VIEW_SALE = 'view sale';
    public const CREATE_SALE = 'create sale';
    public const SHOW_SALE = 'show sale';
    public const CANCEL_SALE = 'cancel sale';
    public const VIEW_VEHICLE_PROFIT = 'view vehicle profit';

    // Vehicle Booking Permissions
    public const VIEW_BOOKING = 'view booking';
    public const CREATE_BOOKING = 'create booking';
    public const CANCEL_BOOKING = 'cancel booking';
    public const RESOLVE_BOOKING_TOKEN = 'resolve booking token';

    // Expense Permissions
    public const VIEW_EXPENSE = 'view expense';
    public const CREATE_EXPENSE = 'create expense';
    public const VIEW_EXPENSE_CATEGORY = 'view expense category';
    public const CREATE_EXPENSE_CATEGORY = 'create expense category';
    public const EDIT_EXPENSE_CATEGORY = 'edit expense category';
    public const DELETE_EXPENSE_CATEGORY = 'delete expense category';

    // Payment History and Audit
    public const VIEW_PAYMENT = 'view payment';
    public const REVERSE_PAYMENT = 'reverse payment';

    // Financial Reports
    public const VIEW_FINANCIAL_REPORT = 'view financial report';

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
            // Brand Permissions
            self::VIEW_BRAND,
            self::CREATE_BRAND,
            self::EDIT_BRAND,
            self::SHOW_BRAND,
            self::DELETE_BRAND,
            // Vehicle Model Permissions
            self::VIEW_VEHICLE_MODEL,
            self::CREATE_VEHICLE_MODEL,
            self::EDIT_VEHICLE_MODEL,
            self::SHOW_VEHICLE_MODEL,
            self::DELETE_VEHICLE_MODEL,
            // Vehicle Permissions
            self::VIEW_VEHICLE,
            self::CREATE_VEHICLE,
            self::EDIT_VEHICLE,
            self::SHOW_VEHICLE,
            self::DELETE_VEHICLE,
            // Service Permissions
            self::VIEW_SERVICE,
            self::CREATE_SERVICE,
            self::EDIT_SERVICE,
            self::SHOW_SERVICE,
            self::DELETE_SERVICE,
            // Gallery Permissions
            self::VIEW_GALLERY,
            self::CREATE_GALLERY,
            self::SHOW_GALLERY,
            self::EDIT_GALLERY,
            self::DELETE_GALLERY,
            // Client Permissions
            self::VIEW_CLIENT,
            self::CREATE_CLIENT,
            self::EDIT_CLIENT,
            self::SHOW_CLIENT,
            self::DELETE_CLIENT,
            // Customer Permissions
            self::VIEW_CUSTOMER,
            self::CREATE_CUSTOMER,
            self::EDIT_CUSTOMER,
            self::SHOW_CUSTOMER,
            self::DELETE_CUSTOMER,
            // Supplier Permissions
            self::VIEW_SUPPLIER,
            self::CREATE_SUPPLIER,
            self::EDIT_SUPPLIER,
            self::SHOW_SUPPLIER,
            self::DELETE_SUPPLIER,
            // Purchase Permissions
            self::VIEW_PURCHASE,
            self::CREATE_PURCHASE,
            self::SHOW_PURCHASE,
            // Sale Permissions
            self::VIEW_SALE,
            self::CREATE_SALE,
            self::SHOW_SALE,
            self::CANCEL_SALE,
            self::VIEW_VEHICLE_PROFIT,
            self::VIEW_BOOKING,
            self::CREATE_BOOKING,
            self::CANCEL_BOOKING,
            self::RESOLVE_BOOKING_TOKEN,
            // Expense Permissions
            self::VIEW_EXPENSE,
            self::CREATE_EXPENSE,
            self::VIEW_EXPENSE_CATEGORY,
            self::CREATE_EXPENSE_CATEGORY,
            self::EDIT_EXPENSE_CATEGORY,
            self::DELETE_EXPENSE_CATEGORY,
            self::VIEW_PAYMENT,
            self::REVERSE_PAYMENT,
            self::VIEW_FINANCIAL_REPORT,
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
            'permissions.groups.brands' => [
                self::VIEW_BRAND,
                self::CREATE_BRAND,
                self::SHOW_BRAND,
                self::EDIT_BRAND,
                self::DELETE_BRAND,
            ],
            'permissions.groups.VEHICLE_MODELS' => [
                self::VIEW_VEHICLE_MODEL,
                self::CREATE_VEHICLE_MODEL,
                self::SHOW_VEHICLE_MODEL,
                self::EDIT_VEHICLE_MODEL,
                self::DELETE_VEHICLE_MODEL,
            ],
            'permissions.groups.vehicles' => [
                self::VIEW_VEHICLE,
                self::CREATE_VEHICLE,
                self::SHOW_VEHICLE,
                self::EDIT_VEHICLE,
                self::DELETE_VEHICLE,
            ],
            'permissions.groups.services' => [
                self::VIEW_SERVICE,
                self::CREATE_SERVICE,
                self::SHOW_SERVICE,
                self::EDIT_SERVICE,
                self::DELETE_SERVICE,
            ],
            'permissions.groups.galleries' => [
                self::VIEW_GALLERY,
                self::CREATE_GALLERY,
                self::SHOW_GALLERY,
                self::EDIT_GALLERY,
                self::DELETE_GALLERY,
            ],
            'permissions.groups.clients' => [
                self::VIEW_CLIENT,
                self::CREATE_CLIENT,
                self::SHOW_CLIENT,
                self::EDIT_CLIENT,
                self::DELETE_CLIENT,
            ],
            'permissions.groups.customers' => [
                self::VIEW_CUSTOMER,
                self::CREATE_CUSTOMER,
                self::SHOW_CUSTOMER,
                self::EDIT_CUSTOMER,
                self::DELETE_CUSTOMER,
            ],
            'permissions.groups.suppliers' => [
                self::VIEW_SUPPLIER,
                self::CREATE_SUPPLIER,
                self::SHOW_SUPPLIER,
                self::EDIT_SUPPLIER,
                self::DELETE_SUPPLIER,
            ],
            'permissions.groups.purchases' => [
                self::VIEW_PURCHASE,
                self::CREATE_PURCHASE,
                self::SHOW_PURCHASE,
            ],
            'permissions.groups.sales' => [
                self::VIEW_SALE,
                self::CREATE_SALE,
                self::SHOW_SALE,
                self::CANCEL_SALE,
                self::VIEW_VEHICLE_PROFIT,
            ],
            'permissions.groups.bookings' => [
                self::VIEW_BOOKING,
                self::CREATE_BOOKING,
                self::CANCEL_BOOKING,
                self::RESOLVE_BOOKING_TOKEN,
            ],
            'permissions.groups.expenses' => [
                self::VIEW_EXPENSE,
                self::CREATE_EXPENSE,
            ],
            'permissions.groups.expense_categories' => [
                self::VIEW_EXPENSE_CATEGORY,
                self::CREATE_EXPENSE_CATEGORY,
                self::EDIT_EXPENSE_CATEGORY,
                self::DELETE_EXPENSE_CATEGORY,
            ],
            'permissions.groups.payments' => [
                self::VIEW_PAYMENT,
                self::REVERSE_PAYMENT,
            ],
            'permissions.groups.reports' => [
                self::VIEW_FINANCIAL_REPORT,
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
