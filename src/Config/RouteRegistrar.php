<?php

declare(strict_types=1);

namespace RoleWarden\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * Deliberately not named Config/Routes.php: that path is auto-included by
 * CI4's route discovery, which would run this a second time and crash on
 * the re-declared class. The host adds one line to its own Routes.php
 * instead, the same way it already wires Shield's
 * `service('auth')->routes($routes)`.
 *
 *   \RoleWarden\Config\RouteRegistrar::register($routes);
 */
class RouteRegistrar
{
    public static function register(RouteCollection &$routes): void
    {
        $routes->get('rolewarden/assets/(:any)', '\RoleWarden\Controllers\AssetController::serve/$1');
        // The theme overrides are public like the other assets: the sign-in page needs them too.
        $routes->get('rolewarden/theme.css', '\RoleWarden\Controllers\AppearanceController::css');
        // The installer runs before anyone can sign in: no session filter, CSRF still checked.
        $routes->match(['GET', 'POST'], 'rolewarden/install', '\RoleWarden\Controllers\InstallController::index', ['filter' => 'csrf']);

        // rw-ready first: before the migrations, every panel page says so and links the installer.
        $routes->group(
            'rolewarden',
            ['namespace' => 'RoleWarden\Controllers', 'filter' => ['rw-ready', 'session', 'csrf', 'rw-language']],
            static function (RouteCollection $routes): void {
                // The dashboard: each block checks its own dashboard.* permission; with none, the controller redirects.
                $routes->get('/', 'DashboardController::index');
                $routes->post('dashboard/layout', 'DashboardController::layout');
                $routes->get('users', 'UsersController::index', ['filter' => 'can:users.view']);
                $routes->get('users/create', 'UsersController::create', ['filter' => 'can:users.create']);
                $routes->get('users/import', 'ImportController::form', ['filter' => 'can:users.import']);
                $routes->post('users/import/preview', 'ImportController::preview', ['filter' => 'can:users.import']);
                $routes->post('users/import/confirm', 'ImportController::confirm', ['filter' => 'can:users.import']);
                $routes->get('users/import/sample', 'ImportController::sample', ['filter' => 'can:users.import']);
                $routes->post('users', 'UsersController::store', ['filter' => 'can:users.create']);
                $routes->get('users/(:num)', 'UsersController::show/$1', ['filter' => 'can:users.view']);
                $routes->get('users/(:num)/edit', 'UsersController::edit/$1', ['filter' => 'can:users.update']);
                $routes->post('users/(:num)', 'UsersController::update/$1', ['filter' => 'can:users.update']);
                $routes->post('users/(:num)/delete', 'UsersController::delete/$1', ['filter' => 'can:users.delete']);
                $routes->post('users/(:num)/activate', 'UsersController::activate/$1', ['filter' => 'can:users.activate']);
                $routes->post('users/(:num)/deactivate', 'UsersController::deactivate/$1', ['filter' => 'can:users.activate']);
                $routes->post('users/(:num)/roles', 'UsersController::assignRole/$1', ['filter' => 'can:roles.assign']);
                $routes->post('users/(:num)/roles/(:num)/revoke', 'UsersController::revokeRole/$1/$2', ['filter' => 'can:roles.assign']);
                $routes->post('users/(:num)/permissions', 'UsersController::setOverride/$1', ['filter' => 'can:permissions.override']);
                $routes->post('users/(:num)/sessions/revoke-all', 'AccountController::revokeUserAll/$1', ['filter' => 'can:sessions.revoke']);
                $routes->post('users/(:num)/sessions/(:num)/revoke', 'AccountController::revokeUser/$1/$2', ['filter' => 'can:sessions.revoke']);
                $routes->post('users/(:num)/sessions/remembered/(:num)/revoke', 'AccountController::revokeUserRemembered/$1/$2', ['filter' => 'can:sessions.revoke']);

                // The signed-in user's own account: no permission beyond being signed in.
                $routes->get('profile', 'AccountController::profile', ['filter' => 'rw-account']);
                $routes->post('profile/password', 'AccountController::password', ['filter' => 'rw-account']);
                $routes->post('profile/language', 'AccountController::language', ['filter' => 'rw-account']);
                $routes->get('sessions', 'AccountController::sessions', ['filter' => 'rw-account']);
                // Command search: every result is filtered by the user's own permissions.
                $routes->get('search', 'SearchController::index');
                $routes->post('sessions/revoke-all', 'AccountController::revokeOwnAll', ['filter' => 'rw-account']);
                $routes->post('sessions/(:num)/revoke', 'AccountController::revokeOwn/$1', ['filter' => 'rw-account']);
                $routes->post('sessions/remembered/(:num)/revoke', 'AccountController::revokeOwnRemembered/$1', ['filter' => 'rw-account']);

                $routes->get('roles', 'RolesController::index', ['filter' => 'can:roles.view']);
                $routes->get('roles/create', 'RolesController::create', ['filter' => 'can:roles.create']);
                $routes->post('roles', 'RolesController::store', ['filter' => 'can:roles.create']);
                $routes->get('roles/(:num)', 'RolesController::show/$1', ['filter' => 'can:roles.view']);
                $routes->get('roles/(:num)/edit', 'RolesController::edit/$1', ['filter' => 'can:roles.update']);
                $routes->post('roles/(:num)', 'RolesController::update/$1', ['filter' => 'can:roles.update']);
                $routes->post('roles/(:num)/delete', 'RolesController::delete/$1', ['filter' => 'can:roles.delete']);
                $routes->post('roles/(:num)/permissions', 'RolesController::updatePermissions/$1', ['filter' => 'can:roles.update']);

                $routes->get('permissions', 'PermissionsController::index', ['filter' => 'can:permissions.view']);
                $routes->get('permissions/check', 'PermissionsController::check', ['filter' => 'can:permissions.view']);

                $routes->get('settings', 'SettingsController::index', ['filter' => 'can:settings.view']);
                $routes->post('settings', 'SettingsController::update', ['filter' => 'can:settings.update']);

                $routes->get('activity', 'ActivityController::index', ['filter' => 'can:activity.view']);
                $routes->get('routes', 'RoutesController::index', ['filter' => 'can:routes.view']);

                $routes->post('sidebar', 'AppearanceController::sidebar');
                $routes->get('appearance', 'AppearanceController::index', ['filter' => 'can:appearance.update']);
                $routes->post('appearance', 'AppearanceController::update', ['filter' => 'can:appearance.update']);
                $routes->post('appearance/reset', 'AppearanceController::reset', ['filter' => 'can:appearance.update']);
                $routes->get('appearance/download', 'AppearanceController::download', ['filter' => 'can:appearance.update']);
                // Light or dark: every signed-in user chooses their own.
                $routes->post('appearance/mode', 'AppearanceController::mode');
            },
        );
    }
}
