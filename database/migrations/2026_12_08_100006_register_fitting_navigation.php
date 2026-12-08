<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RegisterFittingNavigation extends Migration
{
    public function up()
    {
        $now = now();
        $masterMenuId = DB::table('menus')->where('link', 'master')->value('id');

        DB::table('permissions')->updateOrInsert(
            ['name' => 'view-master_fitting', 'guard_name' => 'web'],
            ['updated_at' => $now, 'created_at' => $now]
        );

        if ($masterMenuId) {
            DB::table('submenus')->updateOrInsert(
                ['link' => 'master_fitting'],
                [
                    'name' => 'Master Fitting',
                    'permission_name' => 'view-master_fitting',
                    'status' => 1,
                    'icon' => 'fa-solid fa-wrench',
                    'id_menu' => $masterMenuId,
                    'order' => 0,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // beri akses ke role yang sudah boleh melihat Master Product
        $fittingPermissionId = DB::table('permissions')
            ->where('name', 'view-master_fitting')->where('guard_name', 'web')->value('id');
        $productPermissionId = DB::table('permissions')
            ->where('name', 'view-master_product')->where('guard_name', 'web')->value('id');

        if ($fittingPermissionId && $productPermissionId) {
            $roleIds = DB::table('role_has_permissions')
                ->where('permission_id', $productPermissionId)->pluck('role_id');

            foreach ($roleIds as $roleId) {
                DB::table('role_has_permissions')->updateOrInsert([
                    'permission_id' => $fittingPermissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'view-master_fitting')->where('guard_name', 'web')->value('id');

        if ($permissionId) {
            DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        DB::table('submenus')->where('link', 'master_fitting')->delete();
    }
}
