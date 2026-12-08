<?php

namespace App\Concerns;

use App\Enums\SystemPermission;
use App\Enums\SystemRole;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasSystemRoles
{
    /**
     * The system roles assigned to the user.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    /**
     * Get the user's primary system role.
     */
    public function primaryRole(): ?Role
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->first();
        }

        return $this->roles()->first();
    }

    /**
     * Determine whether the user has the given role.
     */
    public function hasRole(SystemRole|string $role): bool
    {
        $slug = $role instanceof SystemRole ? $role->value : $role;

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('slug', $slug);
        }

        return $this->roles()->where('slug', $slug)->exists();
    }

    /**
     * Determine whether the user has any of the given roles.
     *
     * @param  array<SystemRole|string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        $slugs = array_map(
            fn (SystemRole|string $role) => $role instanceof SystemRole ? $role->value : $role,
            $roles,
        );

        if ($this->relationLoaded('roles')) {
            return $this->roles->whereIn('slug', $slugs)->isNotEmpty();
        }

        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    /**
     * Determine whether the user has the given permission through any assigned role.
     */
    public function hasPermission(SystemPermission|string $permission): bool
    {
        $slug = $permission instanceof SystemPermission ? $permission->value : $permission;

        if ($this->hasRole(SystemRole::SystemAdmin)) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('slug', $slug))
            ->exists();
    }

    /**
     * Assign a role to the user if not already assigned.
     */
    public function assignRole(SystemRole|string $role): void
    {
        $slug = $role instanceof SystemRole ? $role->value : $role;
        $roleModel = Role::query()->where('slug', $slug)->first();

        if ($roleModel) {
            $this->roles()->syncWithoutDetaching([$roleModel->id]);
            $this->unsetRelation('roles');
        }
    }

    /**
     * Replace the user's roles with the given role(s).
     *
     * @param  array<SystemRole|string>  $roles
     */
    public function syncSystemRoles(array $roles): void
    {
        $slugs = array_map(
            fn (SystemRole|string $role) => $role instanceof SystemRole ? $role->value : $role,
            $roles,
        );

        $roleIds = Role::query()->whereIn('slug', $slugs)->pluck('id')->all();
        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }
}
