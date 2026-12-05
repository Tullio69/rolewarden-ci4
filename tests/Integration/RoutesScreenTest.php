<?php

declare(strict_types=1);

namespace RoleWarden\Tests\Integration;

use CodeIgniter\Config\Factories;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\FeatureTestTrait;
use RoleWarden\Config\RouteRegistrar;
use RoleWarden\Models\UserModel;
use RoleWarden\Models\UserRoles;
use RoleWarden\Tests\_support\DatabaseTestCase;

final class RoutesScreenTest extends DatabaseTestCase
{
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected function setUp(): void
    {
        parent::setUp();
        $routes = service('routes');
        $routes->resetRoutes();
        service('auth')->routes($routes);
        RouteRegistrar::register($routes);
        $routes->get('open-page', static fn () => 'open', ['as' => 'public-page']);
        $routes->get('members', static fn () => 'members', ['filter' => 'session']);
        $routes->get('tickets/(:num)', static fn () => 'ticket', ['filter' => ['session', 'can:tickets.view']]);
        helper(['setting', 'auth', 'form', 'rolewarden']);
        config('Security')->csrfProtection = 'session';
    }

    protected function tearDown(): void
    {
        Factories::reset('config');
        service('routes')->resetRoutes();
        parent::tearDown();
    }

    /** @return array<string, array<string, mixed>> by "METHOD path" */
    private function routes(): array
    {
        $out = [];

        foreach ((new \RoleWarden\Access\RouteList())->all() as $row) {
            $out[$row['method'] . ' ' . $row['path']] = $row;
        }

        return $out;
    }

    public function testRoutesAreListedWithTheirProtection(): void
    {
        $routes = $this->routes();

        $this->assertSame('open', $routes['GET open-page']['status']);
        $this->assertSame('public-page', $routes['GET open-page']['name']);
        $this->assertSame('app', $routes['GET open-page']['origin']);
        $this->assertSame('login', $routes['GET members']['status']);
        $this->assertSame('protected', $routes['GET tickets/([0-9]+)']['status']);
        $this->assertSame(['tickets.view'], $routes['GET tickets/([0-9]+)']['permissions']);

        $panel = $routes['GET rolewarden/users'];
        $this->assertSame('protected', $panel['status']);
        $this->assertSame(['users.view'], $panel['permissions']);
        $this->assertSame('RoleWarden', $panel['origin']);
        $this->assertContains('session', $panel['filters']);
        $this->assertSame('RoleWarden\Controllers\UsersController::index', $panel['handler']);
    }

    public function testListingLeavesTheRouterVerbAlone(): void
    {
        $collection = service('routes');
        $collection->setHTTPVerb('POST');
        (new \RoleWarden\Access\RouteList())->all();

        $this->assertSame('POST', $collection->getHTTPVerb());
    }

    public function testScreenNeedsRoutesView(): void
    {
        $admin = $this->makeUser('admin@example.com');
        (new UserRoles())->assign($admin, (int) $this->roleId('admin'));
        $plain = $this->makeUser('plain@example.com');

        $page = $this->actingAs((new UserModel())->findById($admin))->get('rolewarden/routes');
        $page->assertStatus(200);
        $page->assertSee('tickets.view');
        $page->assertSee('open-page');

        $filtered = $this->actingAs((new UserModel())->findById($admin))->get('rolewarden/routes?status=open&q=open');
        $filtered->assertSee('open-page');
        $filtered->assertDontSee('UsersController::index');

        $this->actingAs((new UserModel())->findById($plain))->get('rolewarden/routes')->assertRedirectTo(config('Auth')->permissionDeniedRedirect());
    }
}
