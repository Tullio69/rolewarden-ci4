<?php

declare(strict_types=1);

namespace RoleWarden\Models;

use CodeIgniter\Model;
use RoleWarden\Menus\Menus;

/**
 * Menus stored in the database. Deleting one deletes its items. Every write
 * empties the menu cache, so the next page shows the change.
 */
class MenuModel extends Model
{
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['slug', 'name', 'description'];
    protected $useTimestamps = true;
    protected $validationRules = [
        'slug' => 'required|max_length[64]|regex_match[/\A[a-z0-9][a-z0-9_-]*\z/]',
        'name' => 'required|max_length[128]',
    ];
    protected $afterInsert = ['forgetMenus'];
    protected $afterUpdate = ['forgetMenus'];
    protected $afterDelete = ['forgetMenus'];

    public function __construct()
    {
        $this->table = config('RoleWarden')->table('menus');
        parent::__construct();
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
