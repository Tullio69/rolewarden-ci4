<?php

declare(strict_types=1);

namespace RoleWarden\Tests\Unit\Access;

use PHPUnit\Framework\TestCase;
use RoleWarden\Access\RouteList;

final class RouteListTest extends TestCase
{
    private const ALIASES = [
        'can' => 'RoleWarden\Filters\PermissionFilter',
        'permission' => 'CodeIgniter\Shield\Filters\PermissionFilter',
        'group' => 'CodeIgniter\Shield\Filters\GroupFilter',
        'session' => 'CodeIgniter\Shield\Filters\SessionAuth',
        'tokens' => 'CodeIgniter\Shield\Filters\TokenAuth',
        'csrf' => 'CodeIgniter\Filters\CSRF',
        'both' => ['CodeIgniter\Shield\Filters\SessionAuth', 'CodeIgniter\Filters\CSRF'],
    ];

    public function testNoAuthFilterIsOpen(): void
    {
        $this->assertSame('open', RouteList::classify(['csrf', 'toolbar'], self::ALIASES)['status']);
        $this->assertSame('open', RouteList::classify([], self::ALIASES)['status']);
    }

    public function testSignInOnly(): void
    {
        $this->assertSame('login', RouteList::classify(['csrf', 'session'], self::ALIASES)['status']);
        $this->assertSame('login', RouteList::classify(['tokens'], self::ALIASES)['status']);
        $this->assertSame('login', RouteList::classify(['both'], self::ALIASES)['status']);
        $this->assertSame('login', RouteList::classify(['\CodeIgniter\Shield\Filters\SessionAuth'], self::ALIASES)['status']);
    }

    public function testPermissionsAndGroupsProtect(): void
    {
        $r = RouteList::classify(['session', 'can:tickets.view, tickets.manage', 'permission:users.view', 'group:admin,staff'], self::ALIASES);

        $this->assertSame('protected', $r['status']);
        $this->assertSame(['tickets.view', 'tickets.manage', 'users.view'], $r['permissions']);
        $this->assertSame(['admin', 'staff'], $r['groups']);
        $this->assertSame(['session', 'can:tickets.view, tickets.manage', 'permission:users.view', 'group:admin,staff'], $r['filters']);
    }

    public function testAPermissionFilterAloneProtects(): void
    {
        $r = RouteList::classify(['can:reports.view'], self::ALIASES);

        $this->assertSame('protected', $r['status']);
        $this->assertSame(['reports.view'], $r['permissions']);
    }

    public function testUnknownFiltersCountAsNothing(): void
    {
        $this->assertSame('open', RouteList::classify(['<unknown>', 'my-filter:x'], self::ALIASES)['status']);
    }
}
