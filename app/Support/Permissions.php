<?php

namespace App\Support;

use App\Livewire\Admin;

/**
 * Single source of truth for admin access control.
 *
 * - GROUPS is the permission catalogue shown on the Roles screen.
 * - A "*.manage" permission always implies the matching "*.view".
 * - COMPONENTS maps every admin Livewire component to the permission needed to
 *   see it and the permission needed to run any action on it. Actions are
 *   deny-by-default: anything not listed as read-only needs the manage permission,
 *   so a new button can never silently bypass access control.
 */
final class Permissions
{
    public const GROUPS = [
        'Stock' => [
            'cars.view' => ['View stock', 'See every car, including drafts and sold cars.'],
            'cars.manage' => ['Manage stock', 'Add, edit, price, publish and delete cars and photos.'],
        ],
        'Sales' => [
            'sales.view' => ['View sales', 'Sales list, customer invoices and payment status.'],
            'sales.manage' => ['Manage sales', 'Create, confirm, complete and cancel sales, take payments, email invoices.'],
            'finance.manage' => ['Finance providers', 'Add and edit finance lenders.'],
        ],
        'Customers' => [
            'enquiries.view' => ['View buyer enquiries', 'Read enquiries and customer details.'],
            'enquiries.manage' => ['Manage buyer enquiries', 'Change status, add notes, delete enquiries.'],
            'sellers.view' => ['View seller enquiries', 'Read cars offered to Motoworld.'],
            'sellers.manage' => ['Manage seller enquiries', 'Change status, add notes, resend emails, delete.'],
            'sellers.buy' => ['Make offers & buy cars', 'Send offers to sellers and raise purchase invoices.'],
            'requests.view' => ['View vehicle requests', 'Read customers\' wanted-car requests.'],
            'requests.manage' => ['Manage vehicle requests', 'Create, assign, match and close requests.'],
            'reviews.manage' => ['Manage reviews', 'Add, publish, feature and delete customer reviews.'],
        ],
        'Website' => [
            'gallery.manage' => ['Manage gallery', 'Upload, edit, publish and delete gallery photos and videos.'],
        ],
        'Purchasing' => [
            'purchasing.view' => ['View purchasing', 'Purchase invoices, business costs and suppliers.'],
            'purchasing.manage' => ['Manage purchasing', 'Record purchases, payments to sellers, costs and suppliers.'],
        ],
        'Reports' => [
            'reports.view' => ['Business intelligence', 'Profit figures, insights and report downloads.'],
        ],
        'Administration' => [
            'staff.manage' => ['Staff & roles', 'Add staff, assign roles and edit role permissions.'],
        ],
    ];

    /** component => [view permission, manage permission, read-only actions, per-action overrides] */
    public const COMPONENTS = [
        Admin\Cars\Index::class => ['cars.view', 'cars.manage'],
        Admin\Cars\Form::class => ['cars.manage', 'cars.manage'],
        Admin\Sales\Index::class => ['sales.view', 'sales.manage', ['filters']],
        Admin\Sales\Form::class => ['sales.manage', 'sales.manage'],
        Admin\FinanceProviders::class => ['finance.manage', 'finance.manage'],
        Admin\Enquiries::class => ['enquiries.view', 'enquiries.manage', ['select']],
        Admin\Sellers::class => ['sellers.view', 'sellers.manage', ['select'], ['sendOffer' => 'sellers.buy', 'openPurchase' => 'sellers.buy', 'confirmPurchase' => 'sellers.buy']],
        Admin\VehicleRequests::class => ['requests.view', 'requests.manage'],
        Admin\Testimonials::class => ['reviews.manage', 'reviews.manage'],
        Admin\Gallery::class => ['gallery.manage', 'gallery.manage'],
        Admin\Purchasing\Invoices::class => ['purchasing.view', 'purchasing.manage'],
        Admin\Purchasing\Costs::class => ['purchasing.view', 'purchasing.manage'],
        Admin\Purchasing\Suppliers::class => ['purchasing.view', 'purchasing.manage'],
        Admin\BusinessIntelligence::class => ['reports.view', 'reports.view'],
        Admin\Staff::class => ['staff.manage', 'staff.manage'],
        Admin\Roles::class => ['staff.manage', 'staff.manage'],
    ];

    /** Components any signed-in staff member may use (their own account, the dashboard). */
    public const OPEN = [Admin\Dashboard::class, Admin\Account::class, Admin\Login::class];

    /** Starter roles created on install; all except Owner are editable. */
    public const DEFAULT_ROLES = [
        'manager' => ['Manager', 'Runs the dealership day to day — everything except staff & roles.', 'all-but-staff'],
        'sales' => ['Sales executive', 'Sells cars: enquiries, vehicle requests, sales and invoices.',
            ['cars.view', 'sales.manage', 'enquiries.manage', 'requests.manage', 'sellers.view', 'reviews.manage', 'gallery.manage']],
        'buyer' => ['Buyer', 'Buys and prepares stock: seller offers, purchasing and reconditioning costs.',
            ['cars.manage', 'sellers.manage', 'sellers.buy', 'purchasing.manage', 'requests.view', 'enquiries.view']],
        'read-only' => ['Read only', 'Can look at stock, customers, sales and purchasing but change nothing.',
            ['cars.view', 'sales.view', 'enquiries.view', 'sellers.view', 'requests.view', 'purchasing.view']],
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::GROUPS)));
    }

    public static function label(string $permission): string
    {
        foreach (self::GROUPS as $perms) {
            if (isset($perms[$permission])) {
                return $perms[$permission][0];
            }
        }

        return $permission;
    }

    /** Drop unknown keys and add the ".view" implied by every ".manage". */
    public static function normalise(array $permissions): array
    {
        $all = self::all();
        $out = array_values(array_intersect($all, $permissions));
        foreach ($out as $p) {
            $view = preg_replace('/\.manage$/', '.view', $p);
            if ($view !== $p && in_array($view, $all, true)) {
                $out[] = $view;
            }
        }

        return array_values(array_intersect($all, array_unique($out))); // catalogue order
    }

    /** Permissions that also satisfy $permission (".manage" satisfies ".view"). */
    public static function satisfying(string $permission): array
    {
        return str_ends_with($permission, '.view') ? [$permission, substr($permission, 0, -5).'.manage'] : [$permission];
    }

    /**
     * Permission required to call $method on $component, or null when any staff member may.
     * Unknown admin components require ownership — fail closed.
     */
    public static function forAction(object $component, string $method): ?string
    {
        $class = $component::class;
        if (in_array($class, self::OPEN, true)) {
            return null;
        }
        if (! isset(self::COMPONENTS[$class])) {
            return str_starts_with($class, 'App\\Livewire\\Admin\\') ? 'owner' : null;
        }

        [$view, $manage] = self::COMPONENTS[$class];
        $readOnly = self::COMPONENTS[$class][2] ?? [];
        $overrides = self::COMPONENTS[$class][3] ?? [];

        if (isset($overrides[$method])) {
            return $overrides[$method];
        }
        // Livewire magic actions ($set, $refresh…) and read-only actions only need view access;
        // anything that persists still goes through a real method.
        if (str_starts_with($method, '$') || in_array($method, $readOnly, true)) {
            return $view;
        }

        return $manage;
    }
}
