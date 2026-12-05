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
        'id' => 'permit_empty|is_natural_no_zero',
        'slug' => 'required|max_length[64]|regex_match[/\A[a-z0-9][a-z0-9_-]*\z/]',
        'name' => 'required|max_length[128]',
    ];
    protected $afterInsert = ['forgetMenus'];
    protected $afterUpdate = ['forgetMenus'];
    protected $afterDelete = ['forgetMenus'];

    public function __construct()
    {
        $this->table = config('RoleWarden')->table('menus');
        // A taken slug fails validation (insert() returns false, errors() says why), never as an SQL error.
        $this->validationRules['slug'] .= '|is_unique[' . $this->table . '.slug,id,{id}]';
        parent::__construct();
    }

    /** The primary key goes to validation too, so the slug's own row does not count as taken. */
    public function update($id = null, $row = null): bool
    {
        if (is_numeric($id) && is_array($row)) {
            $row['id'] = $id;
        }

        return parent::update($id, $row);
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
