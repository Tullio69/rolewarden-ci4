<?php

declare(strict_types=1);

namespace RoleWarden\Config;

use CodeIgniter\Config\BaseConfig;

class RoleWarden extends BaseConfig
{
    /**
     * Prefix of every table created by the module. Override it in .env
     * (rolewarden.tablePrefix = 'myapp_') or by extending this class in
     * app/Config/RoleWarden.php. Set it before running the migrations.
     */
    public string $tablePrefix = 'acl_';

    /**
     * Slug of the role given to every new user (registered through Shield or
     * created from the panel); null for none. This is only the starting value:
     * the Settings screen of the panel changes it at runtime.
     */
    public ?string $defaultRole = null;

    /**
     * Sign-in rules, starting values of the Settings screen (which changes them
     * at runtime). Seconds a signed-in session may stay idle before it ends.
     */
    public int $sessionLifetime = 7200;

    /**
     * Failed sign-ins for one email, since its last successful one, that lock
     * it for $lockMinutes. Counted from Shield's auth_logins, so Shield must
     * record failures (Config\Auth::$recordLoginAttempt, on by default).
     */
    public int $lockAttempts = 5;

    public int $lockMinutes = 15;

    /**
     * Sign-in form posts accepted per minute from one IP address.
     */
    public int $signInRate = 10;

    /**
     * Days the activity log keeps its entries; 0 keeps them forever. Starting
     * value of the Settings screen. Shield's own auth_logins is not pruned.
     */
    public int $activityRetentionDays = 365;

    /**
     * Light or dark for a user who has not chosen: 'system' follows the
     * browser. Each user changes it from the top bar (stored per user).
     */
    public string $colorScheme = 'system';

    /**
     * Whether the sidebar shows today's sign-ins (to those who can see the
     * activity log). Starting value of the Settings screen; an installation
     * updated from 1.0 starts with it off, so its sidebar looks the same.
     */
    public bool $sidebarToday = true;

    /**
     * Languages the panel offers, e.g. ['en']; empty offers every locale with
     * a RoleWarden language file. With one, the language switch disappears and
     * everyone sees that language, whatever the application's locale.
     *
     * @var list<string>
     */
    public array $languages = [];

    /**
     * Themes of the host application, offered by the Appearance screen next to
     * Console, Clarity and Contrast: slug => label, e.g. ['ocean' => 'Ocean'].
     * Each one needs a :root[data-rw-theme="ocean"] block in $themeStylesheet
     * (see the design guide, "A fourth theme"). Slugs: lowercase, digits, dashes.
     *
     * @var array<string, string>
     */
    public array $extraThemes = [];

    /**
     * URL of a stylesheet of the host application loaded after the panel's own,
     * for extra themes and for components the host adds; null for none.
     * Example: base_url('css/rolewarden-theme.css').
     */
    public ?string $themeStylesheet = null;

    /**
     * Dashboard blocks of the host application, each a class extending
     * RoleWarden\Dashboard\Block, e.g. [\App\Dashboard\SalesBlock::class].
     * They follow the five blocks of the module until someone reorders them.
     *
     * @var list<class-string<\RoleWarden\Dashboard\Block>>
     */
    public array $dashboardBlocks = [];

    /**
     * Menus of the host application written in code, printed with
     * rolewarden_menu('slug'): each item shows only to those with its
     * permissions. A menu stored in the database with the same slug wins.
     * Example:
     *
     *     'sidebar' => ['name' => 'Sidebar', 'items' => [
     *         ['label' => 'Tickets', 'route' => 'tickets', 'icon' => 'inbox',
     *          'permissions' => ['tickets.view'], 'badge' => 'tickets.open'],
     *         ['type' => 'heading', 'label' => 'Admin', 'children' => [
     *             ['label' => 'Users', 'url' => 'admin/users', 'permissions' => ['users.view', 'users.edit'], 'match' => 'all'],
     *         ]],
     *         ['type' => 'divider'],
     *         ['label' => 'Sign in', 'route' => 'login', 'guestOnly' => true],
     *     ]],
     *
     * Item keys: type (route, url, heading, divider; inferred when left out),
     * label (text or language key), icon, route and params (for route_to()),
     * url, newTab, permissions (empty = every signed-in user), match (any or
     * all), guestOnly, badge (see service('rwMenu')->registerBadge()), active,
     * children. Hiding an item protects nothing: filter its route as well.
     *
     * @var array<string, array{name?: string, description?: string, items: list<array<string, mixed>>}>
     */
    public array $menus = [];

    /**
     * Levels of a menu that are shown: deeper items are ignored.
     */
    public int $menuMaxDepth = 3;

    /**
     * Full name of a module table, e.g. table('roles') => 'acl_roles'.
     */
    public function table(string $name): string
    {
        return $this->tablePrefix . $name;
    }
}
