<?php

declare(strict_types=1);

namespace RoleWarden\Menus;

/**
 * Pure menu logic, with no framework call: turns a menu definition (from the
 * database or from Config\RoleWarden::$menus) into normalized nodes, and
 * filters those nodes for one visitor. The framework parts (who is signed in,
 * which permissions they have, how a route becomes a URL) come in as callables.
 *
 * A normalized node:
 *   type        'route' | 'url' | 'heading' | 'divider'
 *   label       text or language key
 *   icon        ?string
 *   route       ?string, route name for url_to()
 *   params      list<scalar>, url_to() parameters
 *   url         ?string
 *   newTab      bool
 *   permissions list<string>, empty = every signed-in user
 *   match       'any' | 'all'
 *   guestOnly   bool, shown only to visitors who are not signed in
 *   badge       ?string, key of a registered badge callback
 *   active      bool, false hides the node and its children
 *   children    list<node>
 */
final class MenuTree
{
    public const TYPES = ['route', 'url', 'heading', 'divider'];

    /**
     * Normalizes one item as written in Config\RoleWarden::$menus or in an
     * exported menu. The type may be left out: 'route' when a route is given,
     * 'url' when a URL is given, otherwise 'heading'.
     *
     * @param array<string, mixed> $item
     *
     * @return array<string, mixed>
     */
    public static function normalize(array $item): array
    {
        $type = isset($item['type']) && is_string($item['type']) ? $item['type'] : null;

        if ($type === null) {
            $type = isset($item['route']) ? 'route' : (isset($item['url']) ? 'url' : 'heading');
        }

        $permissions = $item['permissions'] ?? [];

        if (is_string($permissions)) {
            $permissions = [$permissions];
        }

        // An entry that is not a non-empty text cannot be checked: the item is hidden, never opened to everyone.
        $unreadable = ! is_array($permissions) || array_filter($permissions, static fn ($p): bool => ! is_string($p) || $p === '') !== [];

        $children = [];

        foreach (is_array($item['children'] ?? null) ? $item['children'] : [] as $child) {
            if (is_array($child)) {
                $children[] = self::normalize($child);
            }
        }

        return [
            'type' => in_array($type, self::TYPES, true) ? $type : 'heading',
            'label' => is_string($item['label'] ?? null) ? $item['label'] : '',
            'icon' => self::text($item['icon'] ?? null),
            'route' => self::text($item['route'] ?? null),
            'params' => array_values(array_filter(is_array($item['params'] ?? null) ? $item['params'] : [], 'is_scalar')),
            'url' => self::text($item['url'] ?? null),
            'newTab' => (bool) ($item['newTab'] ?? false),
            'permissions' => $unreadable ? [] : array_values(array_unique($permissions)),
            'match' => ($item['match'] ?? 'any') === 'all' ? 'all' : 'any',
            'guestOnly' => (bool) ($item['guestOnly'] ?? false),
            'badge' => self::text($item['badge'] ?? null),
            'active' => (bool) ($item['active'] ?? true) && ! $unreadable,
            'children' => $children,
        ];
    }

    /**
     * Builds the nested nodes from flat item rows (the menu_items table),
     * ordered by sort then id. An item whose parent is missing is left out
     * with its children.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public static function fromRows(array $rows, int $maxDepth): array
    {
        $byParent = [];

        foreach ($rows as $row) {
            $byParent[(int) ($row['parent_id'] ?? 0)][] = $row;
        }

        foreach ($byParent as &$siblings) {
            usort($siblings, static fn (array $a, array $b): int => [(int) $a['sort'], (int) $a['id']] <=> [(int) $b['sort'], (int) $b['id']]);
        }
        unset($siblings);

        return self::branch($byParent, 0, 1, $maxDepth);
    }

    /**
     * The nodes one visitor sees, each with 'href', 'current' (the page being
     * shown), 'open' (the current page is below it) and 'badgeValue'.
     *
     * Rules, in order: an inactive node is hidden with its children; a
     * guest-only node is shown only to guests, any other node only to
     * signed-in users (headings and dividers without permissions to both);
     * a node with permissions needs any or all of them; a link whose URL
     * cannot be made is hidden; a heading with children is hidden when none
     * of them is left; a heading without children is hidden when nothing
     * follows it before the next heading or divider; dividers never lead,
     * trail or repeat. Nodes deeper than $maxDepth are ignored.
     *
     * @param list<array<string, mixed>>                       $nodes
     * @param (callable(list<string>, string): bool)|null      $allowed   null for a guest
     * @param callable(array<string, mixed>): ?string          $href      URL of a route or url node, null when it cannot be made
     * @param callable(string): bool                           $isCurrent whether a URL is the page being shown
     * @param callable(string): (int|string|null)              $badge     value of a badge key, null for none
     *
     * @return list<array<string, mixed>>
     */
    public static function visible(array $nodes, ?callable $allowed, callable $href, callable $isCurrent, callable $badge, int $maxDepth, int $depth = 1): array
    {
        if ($depth > $maxDepth) {
            return [];
        }

        $out = [];

        foreach ($nodes as $node) {
            if (! $node['active'] || ! self::allowed($node, $allowed)) {
                continue;
            }

            $children = self::visible($node['children'], $allowed, $href, $isCurrent, $badge, $maxDepth, $depth + 1);
            $link = in_array($node['type'], ['route', 'url'], true);
            $url = $link ? $href($node) : null;

            if ($link && $url === null) {
                continue;
            }

            if ($node['type'] === 'heading' && $node['children'] !== [] && $children === []) {
                continue;
            }

            if ($node['type'] === 'divider') {
                $children = [];
            }

            $current = $url !== null && $isCurrent($url);
            $value = $link && $node['badge'] !== null ? $badge($node['badge']) : null;

            $out[] = ['href' => $url, 'current' => $current, 'open' => self::hasCurrent($children), 'badgeValue' => $value === '' || $value === 0 ? null : $value, 'children' => $children] + $node;
        }

        return self::tidy($out);
    }

    /**
     * @param array<string, mixed>                  $node
     * @param (callable(list<string>, string): bool)|null $allowed
     */
    private static function allowed(array $node, ?callable $allowed): bool
    {
        if ($allowed === null) {
            return $node['guestOnly'] || (in_array($node['type'], ['heading', 'divider'], true) && $node['permissions'] === []);
        }

        if ($node['guestOnly']) {
            return false;
        }

        return $node['permissions'] === [] || $allowed($node['permissions'], $node['match']);
    }

    /** @param list<array<string, mixed>> $nodes */
    private static function hasCurrent(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if ($node['current'] || $node['open']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Drops section headings with nothing under them and stray dividers.
     *
     * @param list<array<string, mixed>> $nodes
     *
     * @return list<array<string, mixed>>
     */
    private static function tidy(array $nodes): array
    {
        $count = count($nodes);
        $keep = [];

        for ($i = 0; $i < $count; $i++) {
            $node = $nodes[$i];

            if ($node['type'] === 'heading' && $node['children'] === []) {
                $next = $nodes[$i + 1] ?? null;

                if ($next === null || $next['type'] === 'divider' || ($next['type'] === 'heading' && $next['children'] === [])) {
                    continue;
                }
            }

            $keep[] = $node;
        }

        $out = [];

        foreach ($keep as $node) {
            if ($node['type'] === 'divider' && ($out === [] || end($out)['type'] === 'divider')) {
                continue;
            }
            $out[] = $node;
        }

        while ($out !== [] && end($out)['type'] === 'divider') {
            array_pop($out);
        }

        return $out;
    }

    /**
     * @param array<int, list<array<string, mixed>>> $byParent
     *
     * @return list<array<string, mixed>>
     */
    private static function branch(array $byParent, int $parentId, int $depth, int $maxDepth): array
    {
        if ($depth > $maxDepth) {
            return [];
        }

        $nodes = [];

        foreach ($byParent[$parentId] ?? [] as $row) {
            $params = is_string($row['route_params'] ?? null) ? json_decode($row['route_params'], true) : null;
            $permissions = is_string($row['permissions'] ?? null) ? json_decode($row['permissions'], true) : null;
            $permissions = is_array($permissions) ? $permissions : null;

            $nodes[] = self::normalize([
                'type' => $row['type'],
                'label' => $row['label'],
                'icon' => $row['icon'] ?? null,
                'route' => $row['route_name'] ?? null,
                'params' => is_array($params) ? $params : [],
                'url' => $row['url'] ?? null,
                'newTab' => (bool) ($row['new_tab'] ?? false),
                'permissions' => $permissions ?? [],
                'match' => $row['match_mode'] ?? 'any',
                'guestOnly' => (bool) ($row['guest_only'] ?? false),
                'badge' => $row['badge_key'] ?? null,
                // Permissions that cannot be read must not open the item to everyone.
                'active' => (bool) ($row['is_active'] ?? true) && ($permissions !== null || ($row['permissions'] ?? null) === null || $row['permissions'] === ''),
                'children' => [],
            ]);

            $nodes[array_key_last($nodes)]['children'] = self::branch($byParent, (int) $row['id'], $depth + 1, $maxDepth);
        }

        return $nodes;
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
