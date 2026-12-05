<?php

declare(strict_types=1);

namespace RoleWarden\Menus;

use CodeIgniter\Shield\Entities\User;
use InvalidArgumentException;
use RoleWarden\Install\Readiness;
use Throwable;

/**
 * Menus of the host application, filtered by RoleWarden permissions:
 * service('rwMenu'), or the helpers rolewarden_menu() and rolewarden_menu_tree().
 *
 * A menu comes from the database (menus and menu_items tables) or, when no
 * stored menu has its slug, from Config\RoleWarden::$menus. The stored menus
 * are cached all together, unfiltered, and the cache is emptied by every write
 * through MenuModel and MenuItemModel. Filtering runs on every request against
 * the visitor's permissions, which the resolver already caches, so a change of
 * roles or permissions shows at once.
 *
 * Hiding a menu item protects nothing: the route behind it still needs its
 * own permission filter.
 */
class Menus
{
    private const CACHE_KEY = 'rolewarden_menus';

    /** @var array<string, callable> */
    private array $badges = [];

    /**
     * Registers the counter shown next to items whose badge is $key. The
     * callback gets the visitor's user id (null for a guest) and returns a
     * number or a short text; null, 0 or '' shows nothing. It runs on every
     * request, only for items the visitor sees.
     *
     * @param callable(?int): (int|string|null) $callback
     */
    public function registerBadge(string $key, callable $callback): void
    {
        $this->badges[$key] = $callback;
    }

    /** A label as shown: a language key such as "Menu.tickets" is translated, any other text stays as written. */
    public static function label(string $label): string
    {
        if (preg_match('/\A[A-Za-z][A-Za-z0-9_]*\.[A-Za-z0-9_.-]+\z/', $label) !== 1) {
            return $label;
        }

        $line = lang($label);

        return is_string($line) ? $line : $label;
    }

    /** Empties the cache of stored menus; called by every write of the menu models. */
    public static function forget(): void
    {
        service('cache')->delete(self::CACHE_KEY);
    }

    /**
     * The menu's definition, unfiltered: ['slug', 'name', 'description',
     * 'source' => 'database'|'config', 'items' => list<node>]; null when no
     * menu has the slug.
     *
     * @return array<string, mixed>|null
     */
    public function definition(string $slug): ?array
    {
        $stored = $this->stored();

        if (isset($stored[$slug])) {
            return $stored[$slug];
        }

        $menus = config('RoleWarden')->menus ?? [];
        $menu = is_array($menus[$slug] ?? null) ? $menus[$slug] : null;

        if ($menu === null) {
            return null;
        }

        $items = [];

        foreach (is_array($menu['items'] ?? null) ? $menu['items'] : [] as $item) {
            if (is_array($item)) {
                $items[] = MenuTree::normalize($item);
            }
        }

        return [
            'slug' => $slug,
            'name' => is_string($menu['name'] ?? null) ? $menu['name'] : $slug,
            'description' => is_string($menu['description'] ?? null) ? $menu['description'] : null,
            'source' => 'config',
            'items' => $items,
        ];
    }

    /**
     * Items the user sees, nested; null for a guest. Each node carries
     * 'href', 'current', 'open' and 'badgeValue' (see MenuTree::visible()).
     * An unknown slug gives an empty list.
     *
     * @return list<array<string, mixed>>
     */
    public function forUser(int|User|null $user, string $slug): array
    {
        $menu = $this->definition($slug);

        if ($menu === null) {
            return [];
        }

        $userId = $user instanceof User ? (int) $user->id : $user;
        $resolver = service('rolewarden');
        $allowed = $userId === null ? null : static function (array $permissions, string $match) use ($resolver, $userId, $slug): bool {
            try {
                return $match === 'all' ? $resolver->canAll($userId, $permissions) : $resolver->canAny($userId, $permissions);
            } catch (InvalidArgumentException) {
                // A permission that is not a valid "area.action" slug hides the item, never the whole page.
                log_message('error', 'RoleWarden: menu "{slug}" has an item with an invalid permission; the item is hidden.', ['slug' => $slug]);

                return false;
            }
        };
        $current = $this->currentPath();

        return MenuTree::visible(
            $menu['items'],
            $allowed,
            $this->href(...),
            static fn (string $url): bool => $current !== null && self::path($url) === $current,
            fn (string $key): int|string|null => $this->badge($key, $userId),
            $this->maxDepth(),
        );
    }

    /** Items the signed-in user (or the guest) sees. */
    public function tree(string $slug): array
    {
        helper('auth');

        return $this->forUser(auth()->loggedIn() ? (int) auth()->id() : null, $slug);
    }

    /**
     * The menu as HTML, through the module's view or the one in
     * $options['view'] (which gets $menu and $items). '' when the menu is
     * unknown or has nothing to show. $options['class'] adds classes to <nav>.
     *
     * @param array<string, mixed> $options
     */
    public function render(string $slug, array $options = []): string
    {
        $menu = $this->definition($slug);
        $items = $menu === null ? [] : $this->tree($slug);

        if ($items === []) {
            return '';
        }

        $view = is_string($options['view'] ?? null) && $options['view'] !== '' ? $options['view'] : 'RoleWarden\Views\menu\default';

        return view($view, [
            'menu' => ['slug' => $menu['slug'], 'name' => $menu['name'], 'description' => $menu['description']],
            'items' => $items,
            'class' => is_string($options['class'] ?? null) ? $options['class'] : '',
        ], ['saveData' => false]);
    }

    /**
     * Stored menus by slug, cached.
     *
     * @return array<string, array<string, mixed>>
     */
    private function stored(): array
    {
        if (! Readiness::tablesExist()) {
            return [];
        }

        $cache = service('cache');
        $cached = $cache->get(self::CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        $config = config('RoleWarden');
        $db = db_connect();

        try {
            // An update not migrated yet: the menu tables are missing, the config menus still work.
            if (! $db->tableExists($config->table('menus'))) {
                return [];
            }

            $menus = $db->table($config->table('menus'))->get()->getResultArray();
            $rows = $db->table($config->table('menu_items'))->get()->getResultArray();
        } catch (Throwable $e) {
            log_message('error', 'RoleWarden: menus could not be read ({class} {code}).', ['class' => $e::class, 'code' => $e->getCode()]);

            return [];
        }

        $byMenu = [];

        foreach ($rows as $row) {
            $byMenu[(int) $row['menu_id']][] = $row;
        }

        $out = [];

        foreach ($menus as $menu) {
            $out[(string) $menu['slug']] = [
                'slug' => (string) $menu['slug'],
                'name' => (string) $menu['name'],
                'description' => $menu['description'] ?? null,
                'source' => 'database',
                // Whole tree in the cache: the depth limit is applied when filtering, so changing it needs no cache reset.
                'items' => MenuTree::fromRows($byMenu[(int) $menu['id']] ?? [], count($rows) + 1),
            ];
        }

        $cache->save(self::CACHE_KEY, $out, 0);

        return $out;
    }

    /**
     * URL of a route or url node, null when it cannot be made: a route that
     * does not exist (or wants other parameters), or a URL whose scheme is not http, https, mailto or tel.
     *
     * @param array<string, mixed> $node
     */
    private function href(array $node): ?string
    {
        if ($node['type'] === 'route') {
            if ($node['route'] === null) {
                return null;
            }

            try {
                $url = url_to($node['route'], ...$node['params']);
            } catch (Throwable) {
                return null;
            }

            return is_string($url) && $url !== '' ? $url : null;
        }

        $url = trim((string) $node['url']);

        if ($url === '' || preg_match('/[\x00-\x20]/', $url) === 1) {
            return null;
        }

        if (preg_match('~\A([a-z][a-z0-9+.-]*):~i', $url, $m) === 1) {
            return in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true) ? $url : null;
        }

        // "/x", "//host/x", "#x" and "?x" are left as written; "x" is a page of the application.
        return in_array($url[0], ['/', '#', '?'], true) ? $url : site_url($url);
    }

    private function badge(string $key, ?int $userId): int|string|null
    {
        if (! isset($this->badges[$key])) {
            return null;
        }

        try {
            $value = ($this->badges[$key])($userId);
        } catch (Throwable $e) {
            log_message('error', 'RoleWarden: menu badge "{key}" failed ({class}).', ['key' => $key, 'class' => $e::class]);

            return null;
        }

        return is_int($value) || is_string($value) ? $value : null;
    }

    private function currentPath(): ?string
    {
        try {
            return self::path(current_url());
        } catch (Throwable) {
            return null;
        }
    }

    /** Path of a URL of this site, without the trailing slash; null for another host or a fragment. */
    private static function path(string $url): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || (isset($parts['host']) && strcasecmp($parts['host'], (string) parse_url(base_url(), PHP_URL_HOST)) !== 0)) {
            return null;
        }

        if (! isset($parts['path']) && ! isset($parts['host'])) {
            return null;
        }

        return '/' . trim($parts['path'] ?? '', '/');
    }

    private function maxDepth(): int
    {
        return max(1, (int) (config('RoleWarden')->menuMaxDepth ?? 3));
    }
}
