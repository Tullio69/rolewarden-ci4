#!/usr/bin/env bash
# Builds the throwaway CI4 + Shield app used by verify-menu-m3.sh (MENU-M3), outside the repository.
# Database: rolewarden_test only. Password from MYSQL_PWD (environment); it is written only into the
# test app's own .env, outside the repository.
# Snapshot first:  mysqldump -h127.0.0.1 -uroot --skip-dump-date rolewarden_test > $RW_WORK/snapshot-before.sql
set -eu
APP=${RW_APP:-/tmp/rw-app}
WORK=${RW_WORK:-/tmp/rw-m3}
MODULE=${RW_MODULE:-/home/user/rolewarden-ci4}
: "${MYSQL_PWD:?set MYSQL_PWD}"
mkdir -p "$WORK"
export COMPOSER_ALLOW_SUPERUSER=1
composer create-project codeigniter4/appstarter "$APP" --prefer-source --no-interaction
cd "$APP"
composer require codeigniter4/shield --prefer-source --no-interaction
cat > .env <<ENV
CI_ENVIRONMENT = development
app.baseURL = 'http://127.0.0.1:8099/'
database.default.hostname = 127.0.0.1
database.default.database = rolewarden_test
database.default.username = root
database.default.password = $MYSQL_PWD
database.default.DBDriver = MySQLi
database.default.port = 3306
ENV
sed -i "s#APP_NAMESPACE => APPPATH,#APP_NAMESPACE => APPPATH,\n        'RoleWarden'  => '$MODULE/src',#" app/Config/Autoload.php
sed -i "s/csrfProtection = 'cookie'/csrfProtection = 'session'/" app/Config/Security.php
echo y | php spark shield:setup || true   # stops at the email question; config files are published
sed -i 's#^service(.auth.)->routes(\$routes);#&\n\\RoleWarden\\Config\\RouteRegistrar::register($routes);#' app/Config/Routes.php
sed -i 's#public string \$userProvider = .*#public string $userProvider = \\RoleWarden\\Models\\UserModel::class;#' app/Config/Auth.php
sed -i "s#^\(\s*\)'toolbar',     // Debug Toolbar#\1// 'toolbar',#" app/Config/Filters.php
mkdir -p app/Language/en app/Views
cat > app/Config/RoleWarden.php <<'PHPEOF'
<?php

namespace Config;

class RoleWarden extends \RoleWarden\Config\RoleWarden
{
    public array $menus = [
        'helpdesk' => ['name' => 'Helpdesk <b>Main</b> & "Co"', 'items' => [
            ['label' => 'Tickets', 'route' => 'tickets', 'icon' => 'inbox', 'permissions' => ['tickets.view'], 'badge' => 'tickets.open'],
            ['label' => 'New ticket', 'route' => 'tickets.new', 'permissions' => ['tickets.create']],
            ['type' => 'heading', 'label' => 'Desk', 'children' => [
                ['label' => 'Queue', 'url' => 'desk/queue', 'permissions' => ['tickets.assign']],
                ['label' => 'Reports', 'route' => 'reports', 'permissions' => ['reports.view'], 'children' => [
                    ['label' => 'Monthly', 'route' => 'reports.monthly'],
                ]],
            ]],
            ['type' => 'divider'],
            ['type' => 'heading', 'label' => 'Admin', 'children' => [
                ['label' => 'Users', 'url' => 'admin/users', 'permissions' => ['users.view', 'users.edit'], 'match' => 'all'],
                ['label' => 'Roles', 'url' => 'admin/roles', 'permissions' => ['roles.view', 'reports.view'], 'match' => 'any'],
            ]],
            ['type' => 'divider'],
            ['label' => 'Help', 'url' => 'help'],
            ['label' => 'Profile', 'url' => 'profile', 'active' => false],
            ['label' => 'Sign in', 'route' => 'login', 'guestOnly' => true],
        ]],
        'dividers' => ['name' => 'Dividers', 'items' => [
            ['type' => 'divider'],
            ['type' => 'divider'],
            ['label' => 'DA', 'url' => 'da'],
            ['type' => 'divider'],
            ['type' => 'divider'],
            ['label' => 'DB', 'url' => 'db', 'permissions' => ['nobody.has']],
            ['type' => 'divider'],
            ['label' => 'DC', 'url' => 'dc'],
            ['type' => 'divider'],
            ['label' => 'DD', 'url' => 'dd', 'permissions' => ['nobody.has']],
            ['type' => 'divider'],
        ]],
        'headings' => ['name' => 'Headings', 'items' => [
            ['type' => 'heading', 'label' => 'H1-empty-followed-by-hidden'],
            ['label' => 'HX', 'url' => 'hx', 'permissions' => ['nobody.has']],
            ['type' => 'heading', 'label' => 'H2-empty-followed-by-visible'],
            ['label' => 'HV', 'url' => 'hv'],
            ['type' => 'heading', 'label' => 'H3-children-all-hidden', 'children' => [
                ['label' => 'HC', 'url' => 'hc', 'permissions' => ['nobody.has']],
            ]],
            ['type' => 'heading', 'label' => 'H4-empty-followed-by-divider'],
            ['type' => 'divider'],
            ['label' => 'HW', 'url' => 'hw'],
            ['type' => 'heading', 'label' => 'H5-children-one-visible', 'children' => [
                ['label' => 'HC2', 'url' => 'hc2'],
            ]],
            ['type' => 'heading', 'label' => 'H6-empty-at-end'],
        ]],
        'urls' => ['name' => 'Urls', 'items' => [
            ['label' => 'U-rel', 'url' => 'admin/users'],
            ['label' => 'U-abs', 'url' => '/abs/path'],
            ['label' => 'U-hash', 'url' => '#frag'],
            ['label' => 'U-query', 'url' => '?q=1'],
            ['label' => 'U-https', 'url' => 'https://example.com/x'],
            ['label' => 'U-http', 'url' => 'http://example.com/y'],
            ['label' => 'U-mailto', 'url' => 'mailto:a@example.com'],
            ['label' => 'U-tel', 'url' => 'tel:+39123'],
            ['label' => 'U-js', 'url' => 'javascript:alert(1)'],
            ['label' => 'U-jsmixed', 'url' => 'JaVaScRiPt:alert(1)'],
            ['label' => 'U-jsspace', 'url' => ' javascript:alert(1)'],
            ['label' => 'U-jstab', 'url' => "java\tscript:alert(1)"],
            ['label' => 'U-data', 'url' => 'data:text/html,hi'],
            ['label' => 'U-vbs', 'url' => 'vbscript:x'],
            ['label' => 'U-ftp', 'url' => 'ftp://example.com/z'],
            ['label' => 'U-protorel', 'url' => '//evil.example.com/p'],
            ['label' => 'U-newtab', 'url' => 'https://example.com/nt', 'newTab' => true],
            ['label' => 'R-missing', 'route' => 'no.such.route'],
            ['label' => 'R-noparams', 'route' => 'tickets.show'],
            ['label' => 'R-badparams', 'route' => 'tickets.show', 'params' => ['abc']],
            ['label' => 'R-params', 'route' => 'tickets.show', 'params' => [42]],
            ['label' => 'R-plain', 'route' => 'tickets'],
        ]],
        'depth' => ['name' => 'Depth', 'items' => [
            ['label' => 'L1', 'url' => 'l1', 'children' => [
                ['label' => 'L2', 'url' => 'l2', 'children' => [
                    ['label' => 'L3', 'url' => 'l3', 'children' => [
                        ['label' => 'L4', 'url' => 'l4'],
                    ]],
                ]],
            ]],
        ]],
        'parents' => ['name' => 'Parents', 'items' => [
            ['label' => 'P-hidden', 'url' => 'ph', 'permissions' => ['nobody.has'], 'children' => [
                ['label' => 'P-hidden-child', 'url' => 'phc'],
            ]],
            ['label' => 'P-inactive', 'url' => 'pi', 'active' => false, 'children' => [
                ['label' => 'P-inactive-child', 'url' => 'pic'],
            ]],
            ['type' => 'heading', 'label' => 'PH-inactive', 'active' => false, 'children' => [
                ['label' => 'PH-inactive-child', 'url' => 'phic'],
            ]],
            ['label' => 'P-visible', 'url' => 'pv', 'children' => [
                ['label' => 'P-visible-child', 'url' => 'pvc'],
            ]],
        ]],
        'badges' => ['name' => 'Badges', 'items' => [
            ['label' => 'B-five', 'url' => 'b5', 'badge' => 'b.five'],
            ['label' => 'B-zero', 'url' => 'b0', 'badge' => 'b.zero'],
            ['label' => 'B-null', 'url' => 'bn', 'badge' => 'b.null'],
            ['label' => 'B-empty', 'url' => 'be', 'badge' => 'b.empty'],
            ['label' => 'B-text', 'url' => 'bt', 'badge' => 'b.text'],
            ['label' => 'B-html', 'url' => 'bh', 'badge' => 'b.html'],
            ['label' => 'B-unreg', 'url' => 'bu', 'badge' => 'b.unregistered'],
            ['label' => 'B-user', 'url' => 'bus', 'badge' => 'b.user'],
        ]],
        'esc' => ['name' => '<script>alert("name")</script>', 'items' => [
            ['label' => '<script>alert("label")</script>', 'url' => '/x?a="onmouseover="alert(1)', 'icon' => '"><img src=x onerror=alert(2)>'],
            ['label' => "O'Brien & <i>co</i>", 'url' => "/y'onclick='alert(3)"],
        ]],
        'lang' => ['name' => 'Lang', 'items' => [
            ['label' => 'Menu.tickets', 'url' => 'lt'],
        ]],
        'shared' => ['name' => 'Shared from config', 'items' => [
            ['label' => 'From config', 'url' => 'from-config'],
        ]],
        'guests' => ['name' => 'Guests', 'items' => [
            ['type' => 'heading', 'label' => 'G-heading-noperm'],
            ['label' => 'G-guest', 'url' => 'gg', 'guestOnly' => true],
            ['type' => 'divider'],
            ['label' => 'G-noperm', 'url' => 'gn'],
            ['type' => 'heading', 'label' => 'G-heading-perm', 'permissions' => ['tickets.view']],
            ['label' => 'G-guest2', 'url' => 'gg2', 'guestOnly' => true],
            ['type' => 'heading', 'label' => 'G-heading-guestonly-children', 'children' => [
                ['label' => 'G-guest3', 'url' => 'gg3', 'guestOnly' => true],
            ]],
        ]],
    ];
}
PHPEOF
cat > app/Language/en/Menu.php <<'PHPEOF'
<?php
return ['tickets' => 'Translated tickets'];
PHPEOF
cat > app/Controllers/Page.php <<'PHPEOF'
<?php

namespace App\Controllers;

class Page extends BaseController
{
    public function show($id = null)
    {
        helper('rolewarden');
        Badges::register();
        $slug = $this->request->getHeaderLine('X-Menu') ?: 'helpdesk';
        $out = '<!doctype html><html><body><main>PAGE ' . esc(current_url()) . '</main>';
        foreach (explode(',', $slug) as $s) {
            $out .= "\n<!-- MENU " . esc($s) . " -->\n" . rolewarden_menu($s) . "\n<!-- END " . esc($s) . " -->\n";
        }

        return $out . '</body></html>';
    }
}
PHPEOF
cat > app/Controllers/Badges.php <<'PHPEOF'
<?php

namespace App\Controllers;

final class Badges
{
    public static function register(): void
    {
        $m = service('rwMenu');
        $m->registerBadge('tickets.open', static fn (?int $userId) => 7);
        $m->registerBadge('b.five', static fn (?int $userId) => 5);
        $m->registerBadge('b.zero', static fn (?int $userId) => 0);
        $m->registerBadge('b.null', static fn (?int $userId) => null);
        $m->registerBadge('b.empty', static fn (?int $userId) => '');
        $m->registerBadge('b.text', static fn (?int $userId) => 'new');
        $m->registerBadge('b.html', static fn (?int $userId) => '<b>x</b>');
        $m->registerBadge('b.user', static fn (?int $userId) => $userId === null ? 'guest' : 'u' . $userId);
    }
}
PHPEOF
cat > app/Controllers/T.php <<'PHPEOF'
<?php

namespace App\Controllers;

use CodeIgniter\Shield\Entities\User;
use RoleWarden\Models\MenuItemModel;
use RoleWarden\Models\MenuModel;

class T extends BaseController
{
    public function tree($slug)
    {
        helper('rolewarden');
        Badges::register();

        return $this->response->setJSON(['tree' => rolewarden_menu_tree($slug)]);
    }

    public function forUser($id, $slug)
    {
        helper('rolewarden');
        Badges::register();
        $user = auth()->getProvider()->findById((int) $id);
        $res  = ['entity' => service('rwMenu')->forUser($user, $slug)];
        try {
            $res['int'] = service('rwMenu')->forUser((int) $id, $slug);
        } catch (\Throwable $e) {
            $res['int_error'] = get_class($e) . ': ' . $e->getMessage();
        }

        return $this->response->setJSON($res);
    }

    public function render($slug)
    {
        helper('rolewarden');
        Badges::register();
        $opts = [];
        if ($v = $this->request->getGet('view')) {
            $opts['view'] = $v;
        }

        return rolewarden_menu($slug, $opts);
    }

    public function model()
    {
        $ops = $this->request->getJSON(true);
        $menus = model(MenuModel::class);
        $items = model(MenuItemModel::class);
        $out = [];
        foreach ($ops as $op) {
            try {
                $m = $op['model'] === 'menu' ? $menus : $items;
                switch ($op['op']) {
                    case 'insert': $out[] = $m->insert($op['data']); break;
                    case 'update': $out[] = $m->update($op['id'], $op['data']); break;
                    case 'delete': $out[] = $m->delete($op['id']); break;
                    case 'find':   $out[] = $m->find($op['id']); break;
                }
                if ($m->errors()) { $out[] = ['errors' => $m->errors()]; }
            } catch (\Throwable $e) {
                $out[] = ['exception' => get_class($e) . ': ' . $e->getMessage()];
            }
        }

        return $this->response->setJSON($out);
    }

    public function mkuser()
    {
        $p = auth()->getProvider();
        $u = new User(['username' => $this->request->getGet('u'), 'email' => $this->request->getGet('u') . '@example.test', 'password' => 'Collaudo-M3-pass!']);
        $p->save($u);
        $id = $p->getInsertID();
        $u = $p->findById($id);
        $u->activate();

        return $this->response->setJSON(['id' => $id]);
    }

    public function forget()
    {
        if ($r = $this->request->getGet('role')) service('rolewarden')->forgetRole((int) $r);
        if ($u = $this->request->getGet('user')) service('rolewarden')->forgetUser((int) $u);
        return 'ok';
    }

    public function explain()
    {
        return $this->response->setJSON(service('rolewarden')->explain((int) $this->request->getGet('u'), $this->request->getGet('p')));
    }
}
PHPEOF
cat > app/Views/nav.php <<'PHPEOF'
<pre id="custom-view"><?= esc(json_encode(['menu' => $menu, 'items' => $items], JSON_UNESCAPED_SLASHES)) ?></pre>
PHPEOF
cat >> app/Config/Routes.php <<'PHPEOF'
// --- MENU-M3 collaudo ---
$routes->get('tickets', 'Page::show', ['as' => 'tickets']);
$routes->get('tickets/new', 'Page::show', ['as' => 'tickets.new']);
$routes->get('tickets/(:num)', 'Page::show/$1', ['as' => 'tickets.show']);
$routes->get('reports', 'Page::show', ['as' => 'reports']);
$routes->get('reports/monthly', 'Page::show', ['as' => 'reports.monthly']);
$routes->get('help', 'Page::show');
$routes->get('admin/users', 'Page::show');
$routes->get('desk/queue', 'Page::show');
$routes->get('l3', 'Page::show');
$routes->get('pvc', 'Page::show');
$routes->get('page', 'Page::show');
$routes->get('t/tree/(:segment)', 'T::tree/$1');
$routes->get('t/foruser/(:num)/(:segment)', 'T::forUser/$1/$2');
$routes->get('t/render/(:segment)', 'T::render/$1');
$routes->post('t/model', 'T::model');
$routes->get('t/mkuser', 'T::mkuser');
$routes->get('t/forget', 'T::forget');
$routes->get('t/explain', 'T::explain');
PHPEOF
# empty rolewarden_test, then tables in separate batches, as in documentation/installation.html
T=$(mysql -h127.0.0.1 -uroot -N -e "select group_concat(table_name) from information_schema.tables where table_schema='rolewarden_test'")
[ -n "$T" ] && [ "$T" != NULL ] && mysql -h127.0.0.1 -uroot rolewarden_test -e "SET FOREIGN_KEY_CHECKS=0; DROP TABLE $T; SET FOREIGN_KEY_CHECKS=1;"
php spark migrate -n 'CodeIgniter\Settings'
php spark migrate -n 'CodeIgniter\Shield'
php spark migrate -n RoleWarden
php spark db:seed 'RoleWarden\Database\Seeds\RoleWardenSeeder'
nohup php spark serve --port 8099 > "$WORK/serve.log" 2>&1 &
sleep 2
for u in cliente operatore hdadmin superu inactiveu overrideu; do curl -s "http://127.0.0.1:8099/t/mkuser?u=$u"; done
mysql -h127.0.0.1 -uroot rolewarden_test <<'SQL'
INSERT INTO acl_permissions (slug, area, description, is_system, created_at) VALUES
('tickets.view','tickets','',0,NOW()),('tickets.create','tickets','',0,NOW()),('tickets.assign','tickets','',0,NOW()),('reports.view','reports','',0,NOW());
INSERT INTO acl_roles (slug,name,is_system,is_super_admin,created_at) VALUES ('cliente','Cliente',0,0,NOW()),('operatore','Operatore',0,0,NOW()),('hdadmin','Helpdesk admin',0,0,NOW());
INSERT INTO acl_role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM acl_roles r JOIN acl_permissions p ON
 (r.slug='cliente' AND p.slug IN ('tickets.view','tickets.create'))
 OR (r.slug='operatore' AND p.slug IN ('tickets.view','tickets.assign','users.view'))
 OR (r.slug='hdadmin' AND p.slug IN ('tickets.view','tickets.create','tickets.assign','reports.view','users.view','users.edit','roles.view'));
DELETE FROM acl_user_roles;
INSERT INTO acl_user_roles (user_id, role_id) SELECT 1, id FROM acl_roles WHERE slug='cliente';
INSERT INTO acl_user_roles (user_id, role_id) SELECT 2, id FROM acl_roles WHERE slug='operatore';
INSERT INTO acl_user_roles (user_id, role_id) SELECT 3, id FROM acl_roles WHERE slug='hdadmin';
INSERT INTO acl_user_roles (user_id, role_id) SELECT 4, id FROM acl_roles WHERE slug='super-admin';
INSERT INTO acl_user_roles (user_id, role_id) SELECT 5, id FROM acl_roles WHERE slug='hdadmin';
INSERT INTO acl_user_roles (user_id, role_id) SELECT 6, id FROM acl_roles WHERE slug='hdadmin';
INSERT INTO acl_user_permissions (user_id, permission_id, granted, created_at) SELECT 6, id, 0, NOW() FROM acl_permissions WHERE slug='tickets.view';
INSERT INTO acl_user_permissions (user_id, permission_id, granted, created_at) SELECT 4, id, 0, NOW() FROM acl_permissions WHERE slug='reports.view';
SQL
mysqldump -h127.0.0.1 -uroot rolewarden_test > "$WORK/fixture.sql"
echo "ready: run verify-menu-m3.sh"
