<?php

namespace Database\Seeders;

use App\Enums\SystemPermission;
use App\Enums\SystemRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the five EthicsGuard roles and their permissions.
     */
    public function run(): void
    {
        $permissionIdsBySlug = [];

        foreach (SystemPermission::cases() as $permissionEnum) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $permissionEnum->value],
                [
                    'name' => $permissionEnum->label(),
                    'description' => $permissionEnum->label(),
                ],
            );

            $permissionIdsBySlug[$permissionEnum->value] = $permission->id;
        }

        foreach (SystemRole::cases() as $roleEnum) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $roleEnum->value],
                [
                    'name' => $roleEnum->label(),
                    'description' => $roleEnum->description(),
                ],
            );

            $permissionSlugs = array_map(
                fn (SystemPermission $permission) => $permission->value,
                $roleEnum->permissions(),
            );

            $permissionIds = Permission::query()
                ->whereIn('slug', $permissionSlugs)
                ->pluck('id')
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
