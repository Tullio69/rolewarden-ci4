<?php

declare(strict_types=1);

namespace RoleWarden\Config;

use CodeIgniter\Config\BaseService;
use RoleWarden\Access\RouteList;
use RoleWarden\Adapters\CiCache;
use RoleWarden\Adapters\DatabaseStore;
use RoleWarden\Authorization\Guard;
use RoleWarden\Authorization\Resolver;
use RoleWarden\Menus\Menus;

class Services extends BaseService
{
    public static function rolewarden(bool $getShared = true): Resolver
    {
        if ($getShared) {
            return static::getSharedInstance('rolewarden');
        }

        return new Resolver(new DatabaseStore(), new CiCache(service('cache')));
    }

    public static function rolewardenGuard(bool $getShared = true): Guard
    {
        if ($getShared) {
            return static::getSharedInstance('rolewardenGuard');
        }

        $store = new DatabaseStore();

        return new Guard($store, $store);
    }

    /** Menus filtered by permission: service('rwMenu'). */
    public static function rwMenu(bool $getShared = true): Menus
    {
        if ($getShared) {
            return static::getSharedInstance('rwMenu');
        }

        return new Menus();
    }

    /** The application's routes with the permission that protects each: service('rwRoutes'). */
    public static function rwRoutes(bool $getShared = true): RouteList
    {
        if ($getShared) {
            return static::getSharedInstance('rwRoutes');
        }

        return new RouteList();
    }
}
