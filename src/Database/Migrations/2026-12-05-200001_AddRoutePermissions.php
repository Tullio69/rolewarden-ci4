<?php

declare(strict_types=1);

namespace RoleWarden\Database\Migrations;

use CodeIgniter\Database\Migration;
use RoleWarden\Database\Seeds\RoleWardenSeeder;
use RoleWarden\Settings\PanelRole;

/**
 * v1.3 upgrade path for the routes screen, same as AddImportPermissions: adds the system
 * permission routes.view, granted to the panel role, to installations that ran
 * the seeder before it existed.
 */
class AddRoutePermissions extends Migration
{
    private const SLUGS = ['routes.view'];

    public function up(): void
    {
        config('Database')->seeder()->setSilent(true)->call(RoleWardenSeeder::class);
        $this->forgetPanelRole();
    }

    public function down(): void
    {
        $this->db->table(config('RoleWarden')->table('permissions'))->whereIn('slug', self::SLUGS)->delete();
        $this->forgetPanelRole();
    }

    private function forgetPanelRole(): void
    {
        $roleId = PanelRole::roleId();

        if ($roleId !== null) {
            service('rolewarden')->forgetRole($roleId);
        }
    }
}
