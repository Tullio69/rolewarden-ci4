<?php

declare(strict_types=1);

namespace RoleWarden\Models;

use CodeIgniter\Model;
use InvalidArgumentException;
use RoleWarden\Menus\Menus;

/**
 * Items of a stored menu. route_params and permissions are JSON lists:
 * pass them as PHP arrays, they are encoded on the way in. A permission that
 * is not an "area.action" slug throws InvalidArgumentException. Deleting an item
 * deletes its children. Every write empties the menu cache.
 */
class MenuItemModel extends Model
{
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'menu_id', 'parent_id', 'type', 'label', 'icon', 'route_name', 'route_params', 'url',
        'new_tab', 'permissions', 'match_mode', 'guest_only', 'badge_key', 'sort', 'is_active',
    ];
    protected $useTimestamps = true;
    protected $validationRules = [
        'menu_id' => 'required|is_natural_no_zero',
        'type' => 'required|in_list[route,url,heading,divider]',
        'label' => 'permit_empty|max_length[128]',
        'match_mode' => 'permit_empty|in_list[any,all]',
        'url' => 'permit_empty|max_length[255]',
    ];
    protected $beforeInsert = ['encodeLists'];
    protected $beforeUpdate = ['encodeLists'];
    protected $afterInsert = ['forgetMenus'];
    protected $afterUpdate = ['forgetMenus'];
    protected $afterDelete = ['forgetMenus'];

    public function __construct()
    {
        $this->table = config('RoleWarden')->table('menu_items');
        parent::__construct();
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function encodeLists(array $data): array
    {
        foreach (is_array($data['data']['permissions'] ?? null) ? $data['data']['permissions'] : [] as $slug) {
            if (! is_string($slug) || preg_match('/\A[a-z][a-z0-9_-]*\.[a-z][a-z0-9_-]*\z/', $slug) !== 1) {
                throw new InvalidArgumentException('Menu item permissions must be "area.action" slugs in lowercase, without wildcards.');
            }
        }

        foreach (['route_params', 'permissions'] as $field) {
            if (isset($data['data'][$field]) && is_array($data['data'][$field])) {
                $data['data'][$field] = json_encode(array_values($data['data'][$field]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function forgetMenus(array $data): array
    {
        Menus::forget();

        return $data;
    }
}
