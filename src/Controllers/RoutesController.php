<?php

declare(strict_types=1);

namespace RoleWarden\Controllers;

use RoleWarden\Access\RouteList;

/**
 * Routes screen (Mappa degli accessi, module A): every defined route of the
 * application with its filters, the permission that protects it and its
 * status, filtered by method, origin, status, permission and a free search.
 * Read only.
 */
class RoutesController extends BaseController
{
    public function index(): string
    {
        $routes = service('rwRoutes');
        $all = $routes->all();

        $filters = [
            'q' => rw_query('q'),
            'method' => rw_query('method'),
            'origin' => rw_query('origin'),
            'status' => rw_query('status'),
            'permission' => rw_query('permission'),
        ];
        $methods = array_values(array_unique(array_column($all, 'method')));
        $origins = array_values(array_unique(array_column($all, 'origin')));
        $permissions = array_values(array_unique(array_merge(...array_column($all, 'permissions'))));
        sort($methods);
        sort($origins);
        sort($permissions);

        // A value not offered is ignored, as on the other screens.
        foreach (['method' => $methods, 'origin' => $origins, 'status' => RouteList::STATUSES, 'permission' => $permissions] as $key => $offered) {
            if (! in_array($filters[$key], $offered, true)) {
                $filters[$key] = '';
            }
        }

        $needle = mb_strtolower($filters['q']);
        $rows = array_values(array_filter($all, static fn (array $r): bool => ($filters['method'] === '' || $r['method'] === $filters['method'])
            && ($filters['origin'] === '' || $r['origin'] === $filters['origin'])
            && ($filters['status'] === '' || $r['status'] === $filters['status'])
            && ($filters['permission'] === '' || in_array($filters['permission'], $r['permissions'], true))
            && ($needle === '' || str_contains(mb_strtolower($r['path'] . ' ' . ($r['name'] ?? '') . ' ' . $r['handler']), $needle))));

        $counts = array_count_values(array_column($all, 'status'));

        return rw_panel('RoleWarden\Views\routes\index', [
            'rows' => $rows,
            'total' => count($all),
            'counts' => $counts,
            'filters' => $filters,
            'methods' => $methods,
            'origins' => $origins,
            'permissions' => $permissions,
            'autoRouting' => $routes->autoRouting(),
        ], 'routes', lang('RoleWarden.panel.routes.title'));
    }
}
