<?php

declare(strict_types=1);

namespace RoleWarden\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menus of the host application whose items show only to those with the
 * right permissions (rolewarden_menu()). Read by RoleWarden\Menus\Menus.
 */
class CreateMenus extends Migration
{
    public function up(): void
    {
        $menus = config('RoleWarden')->table('menus');
        $items = config('RoleWarden')->table('menu_items');

        $this->forge->addField([
            'id' => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'slug' => ['type' => 'varchar', 'constraint' => 64],
            'name' => ['type' => 'varchar', 'constraint' => 128],
            'description' => ['type' => 'text', 'null' => true],
            'created_at' => ['type' => 'datetime', 'null' => true],
            'updated_at' => ['type' => 'datetime', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable($menus);

        $this->forge->addField([
            'id' => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'menu_id' => ['type' => 'int', 'constraint' => 11, 'unsigned' => true],
            'parent_id' => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'type' => ['type' => 'varchar', 'constraint' => 16, 'default' => 'route'],
            'label' => ['type' => 'varchar', 'constraint' => 128],
            'icon' => ['type' => 'varchar', 'constraint' => 64, 'null' => true],
            'route_name' => ['type' => 'varchar', 'constraint' => 128, 'null' => true],
            'route_params' => ['type' => 'text', 'null' => true],
            'url' => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
            'new_tab' => ['type' => 'tinyint', 'constraint' => 1, 'default' => 0],
            'permissions' => ['type' => 'text', 'null' => true],
            'match_mode' => ['type' => 'varchar', 'constraint' => 3, 'default' => 'any'],
            'guest_only' => ['type' => 'tinyint', 'constraint' => 1, 'default' => 0],
            'badge_key' => ['type' => 'varchar', 'constraint' => 64, 'null' => true],
            'sort' => ['type' => 'int', 'constraint' => 11, 'default' => 0],
            'is_active' => ['type' => 'tinyint', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'datetime', 'null' => true],
            'updated_at' => ['type' => 'datetime', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['menu_id', 'parent_id', 'sort']);
        $this->forge->addForeignKey('menu_id', $menus, 'id', '', 'CASCADE');
        $this->forge->addForeignKey('parent_id', $items, 'id', '', 'CASCADE');
        $this->forge->createTable($items);
    }

    public function down(): void
    {
        $this->forge->dropTable(config('RoleWarden')->table('menu_items'), true);
        $this->forge->dropTable(config('RoleWarden')->table('menus'), true);
    }
}
