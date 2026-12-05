<?php
/**
 * Default markup of rolewarden_menu(): a <nav> with nested lists, no styling
 * of its own. The classes and aria-current are the hooks for the host's CSS.
 * Pass ['view' => 'App\Views\...'] to rolewarden_menu() to use your own view,
 * which gets the same $menu and $items.
 *
 * @var array{slug: string, name: string, description: ?string} $menu
 * @var list<array<string, mixed>>                                $items
 * @var string                                                    $class
 */

use RoleWarden\Menus\Menus;

$list = static function (array $items, int $level) use (&$list): string {
    $html = '<ul class="rw-menu-list" data-level="' . $level . '">';

    foreach ($items as $item) {
        $label = esc(Menus::label($item['label']));
        $icon = $item['icon'] !== null ? '<span class="rw-menu-icon" data-icon="' . esc($item['icon'], 'attr') . '" aria-hidden="true"></span>' : '';

        if ($item['type'] === 'divider') {
            $html .= '<li class="rw-menu-divider" role="separator"></li>';

            continue;
        }

        if ($item['type'] === 'heading') {
            $html .= '<li class="rw-menu-heading' . ($item['open'] ? ' is-open' : '') . '">' . $icon . '<span class="rw-menu-label">' . $label . '</span>'
                . ($item['children'] !== [] ? $list($item['children'], $level + 1) : '') . '</li>';

            continue;
        }

        $classes = 'rw-menu-item' . ($item['current'] ? ' is-current' : '') . ($item['open'] ? ' is-open' : '');
        $badge = $item['badgeValue'] !== null ? '<span class="rw-menu-badge">' . esc((string) $item['badgeValue']) . '</span>' : '';
        $attrs = ' href="' . esc($item['href'], 'attr') . '"'
            . ($item['current'] ? ' aria-current="page"' : '')
            . ($item['newTab'] ? ' target="_blank" rel="noopener noreferrer"' : '');

        $html .= '<li class="' . $classes . '"><a class="rw-menu-link"' . $attrs . '>' . $icon . '<span class="rw-menu-label">' . $label . '</span>' . $badge . '</a>'
            . ($item['children'] !== [] ? $list($item['children'], $level + 1) : '') . '</li>';
    }

    return $html . '</ul>';
};
?>
<nav class="rw-menu<?= $class !== '' ? ' ' . esc($class, 'attr') : '' ?>" data-menu="<?= esc($menu['slug'], 'attr') ?>" aria-label="<?= esc($menu['name'], 'attr') ?>"><?= $list($items, 1) ?></nav>
