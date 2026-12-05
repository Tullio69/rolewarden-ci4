<?php

declare(strict_types=1);

namespace RoleWarden\Tests\Unit\Menus;

use PHPUnit\Framework\TestCase;
use RoleWarden\Menus\MenuTree;

final class MenuTreeTest extends TestCase
{
    /**
     * @param list<array<string, mixed>> $items
     * @param list<string>|null          $perms null for a guest
     *
     * @return list<array<string, mixed>>
     */
    private function visible(array $items, ?array $perms, string $current = '', int $maxDepth = 3, array $badges = []): array
    {
        $nodes = array_map(MenuTree::normalize(...), $items);
        $allowed = $perms === null ? null : static fn (array $need, string $match): bool => $match === 'all'
            ? array_diff($need, $perms) === []
            : array_intersect($need, $perms) !== [];
        $href = static fn (array $n): ?string => $n['type'] === 'route' ? ($n['route'] === 'missing' ? null : '/' . $n['route']) : $n['url'];

        return MenuTree::visible($nodes, $allowed, $href, static fn (string $url): bool => $url === $current, static fn (string $k) => $badges[$k] ?? null, $maxDepth);
    }

    /** @param list<array<string, mixed>> $nodes */
    private function labels(array $nodes): array
    {
        return array_map(fn (array $n) => $n['children'] === [] ? ($n['label'] !== '' ? $n['label'] : $n['type']) : [$n['label'] => $this->labels($n['children'])], $nodes);
    }

    public function testNormalizeInfersTheType(): void
    {
        $this->assertSame('route', MenuTree::normalize(['route' => 'home'])['type']);
        $this->assertSame('url', MenuTree::normalize(['url' => '/x'])['type']);
        $this->assertSame('heading', MenuTree::normalize(['label' => 'Admin'])['type']);
        $this->assertSame('heading', MenuTree::normalize(['type' => 'bogus'])['type']);
        $this->assertSame(['a.b'], MenuTree::normalize(['permissions' => 'a.b'])['permissions']);
        $this->assertSame('any', MenuTree::normalize(['match' => 'nope'])['match']);
    }

    public function testItemsFollowPermissionsAnyAndAll(): void
    {
        $items = [
            ['label' => 'Open', 'route' => 'open'],
            ['label' => 'Tickets', 'route' => 'tickets', 'permissions' => ['tickets.view', 'tickets.manage']],
            ['label' => 'Both', 'route' => 'both', 'permissions' => ['tickets.view', 'tickets.manage'], 'match' => 'all'],
            ['label' => 'Login', 'route' => 'login', 'guestOnly' => true],
        ];

        $this->assertSame(['Open', 'Tickets'], $this->labels($this->visible($items, ['tickets.view'])));
        $this->assertSame(['Open', 'Tickets', 'Both'], $this->labels($this->visible($items, ['tickets.view', 'tickets.manage'])));
        $this->assertSame(['Login'], $this->labels($this->visible($items, null)));
    }

    public function testInactiveAndUnresolvableItemsAreHidden(): void
    {
        $items = [
            ['label' => 'Off', 'route' => 'off', 'active' => false, 'children' => [['label' => 'Child', 'route' => 'child']]],
            ['label' => 'Gone', 'route' => 'missing'],
            ['label' => 'Kept', 'route' => 'kept'],
        ];

        $this->assertSame(['Kept'], $this->labels($this->visible($items, [])));
    }

    public function testAHiddenParentHidesItsChildren(): void
    {
        $items = [['label' => 'Admin', 'route' => 'admin', 'permissions' => ['admin.view'], 'children' => [['label' => 'Users', 'route' => 'users']]]];

        $this->assertSame([], $this->visible($items, ['users.view']));
    }

    public function testAGroupWithNoVisibleChildDisappears(): void
    {
        $items = [
            ['type' => 'heading', 'label' => 'Admin', 'children' => [['label' => 'Users', 'route' => 'users', 'permissions' => ['users.view']]]],
            ['label' => 'Home', 'route' => 'home'],
        ];

        $this->assertSame(['Home'], $this->labels($this->visible($items, [])));
        $this->assertSame([['Admin' => ['Users']], 'Home'], $this->labels($this->visible($items, ['users.view'])));
    }

    public function testSectionHeadingsAndDividersAreTidied(): void
    {
        $items = [
            ['type' => 'divider'],
            ['type' => 'heading', 'label' => 'Work'],
            ['label' => 'Tickets', 'route' => 'tickets', 'permissions' => ['tickets.view']],
            ['type' => 'divider'],
            ['type' => 'divider'],
            ['type' => 'heading', 'label' => 'Admin'],
            ['label' => 'Users', 'route' => 'users', 'permissions' => ['users.view']],
            ['type' => 'divider'],
            ['label' => 'Home', 'route' => 'home'],
            ['type' => 'divider'],
        ];

        $this->assertSame(['Work', 'Tickets', 'divider', 'Home'], $this->labels($this->visible($items, ['tickets.view'])));
        $this->assertSame(['Home'], $this->labels($this->visible($items, [])));
    }

    public function testCurrentPageMarksItsAncestorsOpen(): void
    {
        $items = [['label' => 'Admin', 'route' => 'admin', 'children' => [['type' => 'heading', 'label' => 'People', 'children' => [['label' => 'Users', 'route' => 'users']]]]]];
        $tree = $this->visible($items, [], '/users');

        $this->assertTrue($tree[0]['open']);
        $this->assertFalse($tree[0]['current']);
        $this->assertTrue($tree[0]['children'][0]['open']);
        $this->assertTrue($tree[0]['children'][0]['children'][0]['current']);
    }

    public function testDepthBeyondTheLimitIsIgnored(): void
    {
        $items = [['label' => 'A', 'route' => 'a', 'children' => [['label' => 'B', 'route' => 'b', 'children' => [['label' => 'C', 'route' => 'c']]]]]];

        $this->assertSame([['A' => ['B']]], $this->labels($this->visible($items, [], '', 2)));
    }

    public function testBadgesOnlyOnLinksAndNeverZero(): void
    {
        $items = [
            ['label' => 'Open', 'route' => 'open', 'badge' => 'open'],
            ['label' => 'None', 'route' => 'none', 'badge' => 'zero'],
        ];
        $tree = $this->visible($items, [], '', 3, ['open' => 12, 'zero' => 0]);

        $this->assertSame(12, $tree[0]['badgeValue']);
        $this->assertNull($tree[1]['badgeValue']);
    }

    public function testRowsBuildTheTreeInOrderAndDropOrphans(): void
    {
        $row = static fn (int $id, ?int $parent, int $sort, string $label): array => [
            'id' => $id, 'parent_id' => $parent, 'sort' => $sort, 'type' => 'route', 'label' => $label, 'route_name' => strtolower($label),
            'route_params' => '[5]', 'permissions' => '["a.b"]', 'match_mode' => 'all', 'is_active' => 1, 'guest_only' => 0, 'new_tab' => 0,
        ];
        $nodes = MenuTree::fromRows([$row(1, null, 2, 'Second'), $row(2, null, 1, 'First'), $row(3, 1, 0, 'Child'), $row(4, 99, 0, 'Orphan')], 3);

        $this->assertSame(['First', 'Second'], array_column($nodes, 'label'));
        $this->assertSame('Child', $nodes[1]['children'][0]['label']);
        $this->assertSame([5], $nodes[0]['params']);
        $this->assertSame(['a.b'], $nodes[0]['permissions']);
        $this->assertSame('all', $nodes[0]['match']);
    }

    public function testACycleInRowsIsNeverReached(): void
    {
        $rows = [
            ['id' => 1, 'parent_id' => 2, 'sort' => 0, 'type' => 'heading', 'label' => 'A'],
            ['id' => 2, 'parent_id' => 1, 'sort' => 0, 'type' => 'heading', 'label' => 'B'],
        ];

        $this->assertSame([], MenuTree::fromRows($rows, 3));
    }

    public function testUnreadablePermissionsHideTheItem(): void
    {
        $this->assertFalse(MenuTree::normalize(['route' => 'x', 'permissions' => [null]])['active']);
        $this->assertFalse(MenuTree::normalize(['route' => 'x', 'permissions' => ['']])['active']);
        $this->assertFalse(MenuTree::normalize(['route' => 'x', 'permissions' => 42])['active']);
        $this->assertTrue(MenuTree::normalize(['route' => 'x', 'permissions' => []])['active']);

        $nodes = MenuTree::fromRows([['id' => 1, 'parent_id' => null, 'sort' => 0, 'type' => 'route', 'label' => 'X', 'route_name' => 'x', 'permissions' => '[null]']], 3);
        $this->assertSame([], $this->visible([['route' => 'x', 'permissions' => [null]]], ['a.b']));
        $this->assertFalse($nodes[0]['active']);
    }
}
