<?php

declare(strict_types=1);

namespace RoleWarden\Tests\Integration;

use CodeIgniter\Config\Factories;
use RoleWarden\Menus\Menus;
use RoleWarden\Models\MenuItemModel;
use RoleWarden\Models\MenuModel;
use RoleWarden\Models\UserRoles;
use RoleWarden\Tests\_support\DatabaseTestCase;

final class MenusTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Menus::forget();
        helper('rolewarden');
        // Shield refuses to start its session authenticator with the framework's default cookie CSRF.
        config('Security')->csrfProtection = 'session';

        $routes = service('routes');
        $routes->get('tickets', static fn () => 'tickets', ['as' => 'tickets']);
        $routes->get('tickets/(:num)', static fn () => 'ticket', ['as' => 'ticket']);
        $routes->get('reports', static fn () => 'reports', ['as' => 'reports']);
    }

    protected function tearDown(): void
    {
        Menus::forget();
        Factories::reset('config');
        parent::tearDown();
    }

    private function permission(string $slug): int
    {
        $table = config('RoleWarden')->table('permissions');
        $row = $this->db->table($table)->where('slug', $slug)->get()->getRow();

        if ($row !== null) {
            return (int) $row->id;
        }

        $this->db->table($table)->insert(['slug' => $slug, 'area' => explode('.', $slug)[0], 'is_system' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        return (int) $this->db->insertID();
    }

    /** A user whose only role grants $permissions. */
    private function userWith(string $email, array $permissions): int
    {
        $cfg = config('RoleWarden');
        $this->db->table($cfg->table('roles'))->insert(['slug' => 'r-' . md5($email), 'name' => $email, 'is_system' => 0, 'is_super_admin' => 0, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $roleId = (int) $this->db->insertID();

        foreach ($permissions as $slug) {
            $this->db->table($cfg->table('role_permissions'))->insert(['role_id' => $roleId, 'permission_id' => $this->permission($slug)]);
        }

        $userId = $this->makeUser($email);
        (new UserRoles())->assign($userId, $roleId);
        service('rolewarden')->forgetUser($userId);

        return $userId;
    }

    private function storedMenu(): int
    {
        $menus = new MenuModel();
        $menuId = (int) $menus->insert(['slug' => 'sidebar', 'name' => 'Sidebar <main>'], true);
        $items = new MenuItemModel();
        $items->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'Tickets', 'route_name' => 'tickets', 'permissions' => ['tickets.view'], 'sort' => 1, 'badge_key' => 'open']);
        $admin = (int) $items->insert(['menu_id' => $menuId, 'type' => 'heading', 'label' => 'Admin', 'sort' => 2], true);
        $items->insert(['menu_id' => $menuId, 'parent_id' => $admin, 'type' => 'route', 'label' => 'Ticket 7', 'route_name' => 'ticket', 'route_params' => [7], 'permissions' => ['tickets.view', 'tickets.manage'], 'match_mode' => 'all']);
        $items->insert(['menu_id' => $menuId, 'parent_id' => $admin, 'type' => 'url', 'label' => 'Evil', 'url' => 'javascript:alert(1)']);
        $items->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'Sign in', 'route_name' => 'tickets', 'guest_only' => 1, 'sort' => 3]);

        return $menuId;
    }

    /** @param list<array<string, mixed>> $nodes */
    private function labels(array $nodes): array
    {
        $out = [];

        foreach ($nodes as $n) {
            $out[] = $n['label'];
            array_push($out, ...$this->labels($n['children']));
        }

        return $out;
    }

    public function testStoredMenuFollowsEachUsersPermissions(): void
    {
        $this->storedMenu();
        $viewer = $this->userWith('viewer@example.com', ['tickets.view']);
        $manager = $this->userWith('manager@example.com', ['tickets.view', 'tickets.manage']);
        $nobody = $this->userWith('nobody@example.com', []);
        $menus = service('rwMenu');

        $this->assertSame(['Tickets'], $this->labels($menus->forUser($viewer, 'sidebar')));
        $this->assertSame(['Tickets', 'Admin', 'Ticket 7'], $this->labels($menus->forUser($manager, 'sidebar')));
        $this->assertSame([], $menus->forUser($nobody, 'sidebar'));
        $this->assertSame(['Sign in'], $this->labels($menus->forUser(null, 'sidebar')));
        $this->assertSame(site_url('tickets/7'), $menus->forUser($manager, 'sidebar')[1]['children'][0]['href']);
    }

    public function testAChangeOfPermissionsShowsAtOnce(): void
    {
        $this->storedMenu();
        $user = $this->userWith('grow@example.com', ['tickets.view']);
        $this->assertSame(['Tickets'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));

        $roleId = (int) $this->db->table(config('RoleWarden')->table('user_roles'))->where('user_id', $user)->get()->getRow()->role_id;
        $this->db->table(config('RoleWarden')->table('role_permissions'))->insert(['role_id' => $roleId, 'permission_id' => $this->permission('tickets.manage')]);
        service('rolewarden')->forgetRole($roleId);

        $this->assertSame(['Tickets', 'Admin', 'Ticket 7'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));
    }

    public function testAWriteToTheMenuEmptiesTheCache(): void
    {
        $menuId = $this->storedMenu();
        $user = $this->userWith('cache@example.com', ['tickets.view']);
        service('rwMenu')->forUser($user, 'sidebar');

        (new MenuItemModel())->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'Reports', 'route_name' => 'reports', 'sort' => 9]);

        $this->assertSame(['Tickets', 'Reports'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));
    }

    public function testConfigMenuWorksAndAStoredMenuWithTheSameSlugWins(): void
    {
        $config = config('RoleWarden');
        $config->menus = ['sidebar' => ['name' => 'From config', 'items' => [['label' => 'Reports', 'route' => 'reports']]]];
        $user = $this->userWith('config@example.com', ['tickets.view']);

        $this->assertSame('config', service('rwMenu')->definition('sidebar')['source']);
        $this->assertSame(['Reports'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));

        $this->storedMenu();

        $this->assertSame('database', service('rwMenu')->definition('sidebar')['source']);
        $this->assertSame(['Tickets'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));
    }

    public function testUnknownMenuRendersNothing(): void
    {
        $this->assertSame('', rolewarden_menu('nope'));
        $this->assertSame([], rolewarden_menu_tree('nope'));
    }

    public function testRenderEscapesAndShowsBadgeAndCurrentPage(): void
    {
        $menuId = $this->storedMenu();
        (new MenuItemModel())->insert(['menu_id' => $menuId, 'type' => 'url', 'label' => '<b>x</b>', 'url' => 'https://example.org/a?b=1&c=2', 'new_tab' => 1, 'sort' => 0]);
        $user = $this->userWith('render@example.com', ['tickets.view']);
        service('rwMenu')->registerBadge('open', static fn (?int $id): int => $id === $user ? 12 : 0);

        $html = view('RoleWarden\Views\menu\default', ['menu' => ['slug' => 'sidebar', 'name' => 'Sidebar <main>', 'description' => null], 'items' => service('rwMenu')->forUser($user, 'sidebar'), 'class' => '']);

        $this->assertStringContainsString('aria-label="Sidebar&#x20;&lt;main&gt;"', $html);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        $this->assertStringContainsString('href="https&#x3A;&#x2F;&#x2F;example.org&#x2F;a&#x3F;b&#x3D;1&amp;c&#x3D;2" target="_blank" rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('<span class="rw-menu-badge">12</span>', $html);
        $this->assertStringNotContainsString('javascript', $html);
    }

    public function testMenuTablesCascade(): void
    {
        $menuId = $this->storedMenu();
        (new MenuModel())->delete($menuId);

        $this->assertSame(0, $this->db->table(config('RoleWarden')->table('menu_items'))->countAllResults());
        $this->assertNull(service('rwMenu')->definition('sidebar'));
    }

    public function testABadPermissionHidesTheItemNotThePage(): void
    {
        $menuId = $this->storedMenu();
        $this->db->table(config('RoleWarden')->table('menu_items'))->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'Wild', 'route_name' => 'reports', 'permissions' => '["tickets.*"]', 'sort' => 5]);
        $this->db->table(config('RoleWarden')->table('menu_items'))->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'Broken', 'route_name' => 'reports', 'permissions' => '{not json', 'sort' => 6]);
        Menus::forget();
        $user = $this->userWith('bad@example.com', ['tickets.view']);

        $this->assertSame(['Tickets'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));

        $this->expectException(\InvalidArgumentException::class);
        (new MenuItemModel())->insert(['menu_id' => $menuId, 'type' => 'route', 'label' => 'X', 'route_name' => 'reports', 'permissions' => ['tickets.*']]);
    }

    public function testATakenSlugFailsValidation(): void
    {
        $this->storedMenu();
        $menus = new MenuModel();

        $this->assertFalse($menus->insert(['slug' => 'sidebar', 'name' => 'Again']));
        $this->assertArrayHasKey('slug', $menus->errors());

        $id = (int) $this->db->table(config('RoleWarden')->table('menus'))->where('slug', 'sidebar')->get()->getRow()->id;
        $this->assertTrue($menus->update($id, ['slug' => 'sidebar', 'name' => 'Renamed']));
    }

    public function testRaisingTheDepthLimitNeedsNoCacheReset(): void
    {
        $this->storedMenu();
        $user = $this->userWith('deep@example.com', ['tickets.view', 'tickets.manage']);
        config('RoleWarden')->menuMaxDepth = 1;
        $this->assertSame(['Tickets'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));

        config('RoleWarden')->menuMaxDepth = 2;
        $this->assertSame(['Tickets', 'Admin', 'Ticket 7'], $this->labels(service('rwMenu')->forUser($user, 'sidebar')));
    }
}
