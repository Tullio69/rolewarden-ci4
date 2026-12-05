#!/usr/bin/env bash
# ROUTES-M1 collaudo: prepares the throwaway CI4 4.7 + Shield app in $RW_APP (outside the repository).
# The app is a copy of /tmp/rw-app (built by verify-menu-m3.setup.sh: appstarter + Shield, module
# loaded via Autoload, wired by hand). This script replaces its routes/controllers with the
# ROUTES-M1 fixtures. Database: rolewarden_test only; password only in the app's .env (outside repo).
set -eu
APP=${RW_APP:-/tmp/rw-app-m1}
PORT=${RW_PORT:-8098}
cd "$APP"
sed -i "s#^app.baseURL = .*#app.baseURL = 'http://127.0.0.1:$PORT/'#" .env
grep -q "Acme\\\\\\\\Shop" app/Config/Autoload.php || \
  sed -i "s#'RoleWarden'  => #'Acme\\\\Shop'   => ROOTPATH . 'acme/src',\n        'RoleWarden'  => #" app/Config/Autoload.php
rm -f app/Controllers/T.php app/Controllers/Badges.php
rm -rf writable/cache/* writable/debugbar/* 2>/dev/null || true

# Plain config: no menus from the previous collaudo
cat > app/Config/RoleWarden.php <<'PHP'
<?php

namespace Config;

class RoleWarden extends \RoleWarden\Config\RoleWarden
{
}
PHP

# A third-party module discovered by CI (origin should be "Acme\Shop")
mkdir -p acme/src/Config acme/src/Controllers
cat > acme/src/Config/Routes.php <<'PHP'
<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->get('shop/catalog', '\Acme\Shop\Controllers\Catalog::index', ['as' => 'shop.catalog']);
$routes->get('shop/admin', '\Acme\Shop\Controllers\Catalog::index', ['as' => 'shop.admin', 'filter' => 'can:shop.manage']);
PHP
cat > acme/src/Controllers/Catalog.php <<'PHP'
<?php

namespace Acme\Shop\Controllers;

use CodeIgniter\Controller;

class Catalog extends Controller
{
    public function index()
    {
        return 'ACME CATALOG';
    }
}
PHP

mkdir -p app/Filters app/Commands
cat > app/Filters/MySession.php <<'PHP'
<?php

namespace App\Filters;

// A filter of the application that extends Shield's session filter: should count as "Sign-in only".
class MySession extends \CodeIgniter\Shield\Filters\SessionAuth
{
}
PHP
cat > app/Filters/Noop.php <<'PHP'
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

// An unrelated filter of the application: should not protect anything.
class Noop implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
PHP

cat > app/Controllers/Page.php <<'PHP'
<?php

namespace App\Controllers;

class Page extends BaseController
{
    public function show(...$args)
    {
        return 'PAGE ' . strtoupper($this->request->getMethod()) . ' ' . esc(uri_string()) . ' ' . esc(implode('/', $args));
    }

    public function echo()
    {
        return 'ECHO ' . strtoupper($this->request->getMethod()) . ' ' . esc((string) $this->request->getPost('v'));
    }

    // service('rwRoutes')->all() from inside a request, plus the routing state afterwards
    public function dump()
    {
        $routes = service('routes');
        $before = $routes->getHTTPVerb();
        $all    = service('rwRoutes')->all();
        $after  = $routes->getHTTPVerb();

        return $this->response->setJSON([
            'verb_before' => $before,
            'verb_after'  => $after,
            'route_to_post' => route_to('post.named'),
            'matched'     => service('router')->getMatchedRoute()[0] ?? null,
            'count'       => count($all),
            'all'         => $all,
        ]);
    }
}
PHP

cat > app/Controllers/Autox.php <<'PHP'
<?php

namespace App\Controllers;

// Reachable only through (improved) auto routing: GET /autox
class Autox extends BaseController
{
    public function getIndex()
    {
        return 'AUTO ROUTED';
    }
}
PHP

cat > app/Commands/RwRoutesDump.php <<'PHP'
<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;

class RwRoutesDump extends BaseCommand
{
    protected $group = 'collaudo';
    protected $name  = 'collaudo:rwroutes';

    public function run(array $params)
    {
        echo json_encode(service('rwRoutes')->all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
PHP

cat > app/Commands/Collaudo.php <<'PHP'
<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\Shield\Entities\User;

// collaudo:mkuser <username> <email> <password> [role ...]   creates an active Shield user, roles by SQL
// collaudo:setting <key> [value]                              sets (or forgets, without value) RoleWarden.<key>
class Collaudo extends BaseCommand
{
    protected $group = 'collaudo';
    protected $name  = 'collaudo:mkuser';

    public function run(array $params)
    {
        [$username, $email, $password] = $params;
        $users = auth()->getProvider();
        $user  = new User(['username' => $username, 'email' => $email, 'password' => $password]);
        $users->save($user);
        $id = $users->getInsertID();
        db_connect()->table('users')->where('id', $id)->update(['active' => 1]);
        foreach (array_slice($params, 3) as $slug) {
            $role = db_connect()->table('acl_roles')->where('slug', $slug)->get()->getRow();
            db_connect()->table('acl_user_roles')->insert(['user_id' => $id, 'role_id' => $role->id]);
        }
        echo $id, PHP_EOL;
    }
}
PHP
cat > app/Commands/CollaudoSetting.php <<'PHP'
<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;

class CollaudoSetting extends BaseCommand
{
    protected $group = 'collaudo';
    protected $name  = 'collaudo:setting';

    public function run(array $params)
    {
        $key = 'RoleWarden.' . $params[0];
        if (count($params) > 1) {
            setting($key, $params[1]);
        } else {
            setting()->forget($key);
        }
        echo $key, '=', var_export(setting($key), true), PHP_EOL;
    }
}
PHP

cat > app/Config/Routes.php <<'PHP'
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

service('auth')->routes($routes);
\RoleWarden\Config\RouteRegistrar::register($routes);

// --- ROUTES-M1 collaudo fixtures ---
$routes->get('open/page', 'Page::show', ['as' => 'open.page']);
$routes->get('open/csrf', 'Page::show', ['filter' => 'csrf']);
$routes->get('open/noop', 'Page::show', ['filter' => 'noop']);
$routes->get('signin/session', 'Page::show', ['as' => 'signin.session', 'filter' => 'session']);
$routes->get('signin/tokens', 'Page::show', ['filter' => 'tokens']);
$routes->get('signin/chain', 'Page::show', ['filter' => 'chain']);
$routes->get('signin/mysession', 'Page::show', ['filter' => 'mysession']);
$routes->get('prot/can', 'Page::show', ['as' => 'prot.can', 'filter' => ['session', 'can:tickets.view']]);
$routes->get('prot/canonly', 'Page::show', ['filter' => 'can:tickets.view']);
$routes->get('prot/canmulti', 'Page::show', ['filter' => ['session', 'can:reports.view,invoices.view']]);
$routes->get('prot/perm', 'Page::show', ['filter' => ['session', 'permission:users.view']]);
$routes->get('prot/group', 'Page::show', ['filter' => 'group:admin,superadmin']);
$routes->group('grp', ['filter' => 'can:grp.view'], static function ($routes) {
    $routes->get('a', 'Page::show', ['as' => 'grp.a']);
    $routes->get('b/(:num)', 'Page::show/$1');
});
$routes->get('glob/x', 'Page::show');
$routes->get('sess/x', 'Page::show');
$routes->post('post/echo', 'Page::echo', ['as' => 'post.named']);
$routes->put('put/echo', 'Page::echo');
$routes->delete('del/echo', 'Page::echo');
$routes->patch('patch/echo', 'Page::echo');
$routes->match(['GET', 'POST'], 'match/both', 'Page::echo');
$routes->post('post/dump', 'Page::dump');
$routes->get('get/dump', 'Page::dump');
$routes->get('closure/x', static fn () => 'CLOSURE');
$routes->view('viewroute', 'welcome_message');
$routes->get('esc/(:segment)', 'Page::show/$1', ['as' => 'x"<script>alert(1)</script>', 'filter' => 'can:esc.x"><svg onload=alert(3)>']);
$routes->get('esc2/<i>/x', 'Page::show', ['filter' => 'noop:<img src=x onerror=alert(2)>']);
$routes->get('needle/zzqq', 'Page::show', ['as' => 'needle.name']);
$routes->get('handlerneedle', 'Page::show');
PHP

# Filters: aliases of the app and pattern filters ($filters)
python3 - "$APP/app/Config/Filters.php" <<'PY'
import re, sys
p = sys.argv[1]
s = open(p).read()
if "'mysession'" not in s:
    s = s.replace("'performance'   => PerformanceMetrics::class,",
                  "'performance'   => PerformanceMetrics::class,\n        'mysession'     => \\App\\Filters\\MySession::class,\n        'noop'          => \\App\\Filters\\Noop::class,", 1)
s = re.sub(r"public array \$filters = \[[^\]]*\];",
           "public array $filters = [\n        'can:glob.view' => ['before' => ['glob/*']],\n        'session' => ['before' => ['sess/*']],\n    ];", s, count=1, flags=re.S)
open(p, 'w').write(s)
PY
echo "setup done in $APP (port $PORT)"
