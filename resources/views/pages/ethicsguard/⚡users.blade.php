<?php

use App\Enums\SystemRole;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('User & Access Management')] class extends Component {
    public string $search = '';

    public string $roleFilter = '';

    /** @var array<int, string> */
    public array $selectedRoles = [];

    public function mount(): void
    {
        $this->loadSelectedRoles();
    }

    public function loadSelectedRoles(): void
    {
        $this->selectedRoles = User::query()
            ->with('roles')
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->primaryRole()?->slug ?? SystemRole::RegularUser->value])
            ->all();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::query()
            ->with('roles')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('name', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->when($this->roleFilter !== '', function ($query) {
                $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('slug', $this->roleFilter));
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->with('permissions')->withCount('users')->orderBy('id')->get();
    }

    public function filterByRole(string $slug): void
    {
        $this->roleFilter = $this->roleFilter === $slug ? '' : $slug;
    }

    public function updateUserRole(int $userId): void
    {
        $actor = Auth::user();
        abort_unless($actor && $actor->hasPermission('roles.manage'), 403);

        $roleSlug = $this->selectedRoles[$userId] ?? '';
        $roleEnum = SystemRole::tryFrom($roleSlug);

        if (! $roleEnum) {
            $this->addError("selectedRoles.{$userId}", 'Invalid role selected.');

            return;
        }

        $targetUser = User::query()->findOrFail($userId);

        if ($targetUser->id === $actor->id && $roleEnum !== SystemRole::SystemAdmin) {
            $this->addError("selectedRoles.{$userId}", 'You cannot remove your own System Administrator role.');
            $this->selectedRoles[$userId] = SystemRole::SystemAdmin->value;

            return;
        }

        $previousRole = $targetUser->primaryRole()?->name ?? 'None';
        $targetUser->syncSystemRoles([$roleEnum]);

        AuditLog::record(
            action: 'role_updated',
            module: 'Access Control',
            description: "Updated {$targetUser->email} role from {$previousRole} to {$roleEnum->label()}.",
            user: $actor,
            subject: $targetUser,
            metadata: ['previous_role' => $previousRole, 'new_role' => $roleEnum->value],
        );

        unset($this->users, $this->roles);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">{{ __('Roles & Access Management') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Review system roles, allocate permissions, and manage user role assignments.') }}
            </flux:text>
        </div>
        <flux:badge color="red" size="sm">{{ __('System Administrator Only') }}</flux:badge>
    </div>

    <!-- CraftedKa-style Role Cards Grid -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($this->roles as $role)
            <div wire:key="role-card-{{ $role->id }}" class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-semibold text-zinc-900 dark:text-white">{{ $role->name }}</h3>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Scope: System-wide RBAC') }}</p>
                        </div>
                        <flux:badge :color="$role->badgeColor()" size="sm">
                            {{ $role->users_count }} {{ Str::plural('User', $role->users_count) }}
                        </flux:badge>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $role->description }}</p>
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 dark:border-zinc-800">
                    <span class="text-xs text-zinc-500">{{ $role->permissions->count() }} {{ __('permissions') }}</span>
                    <flux:button
                        wire:click="filterByRole('{{ $role->slug }}')"
                        size="xs"
                        :variant="$roleFilter === $role->slug ? 'primary' : 'outline'"
                    >
                        {{ $roleFilter === $role->slug ? __('Showing Users') : __('Filter Users') }}
                    </flux:button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Users & Role Assignment Table -->
    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="grid grid-cols-1 gap-4 border-b border-zinc-200 p-4 dark:border-zinc-800 sm:grid-cols-2">
            <flux:input
                wire:model.live.debounce.300ms="search"
                placeholder="Search users by name or email..."
                icon="magnifying-glass"
            />

            <flux:select wire:model.live="roleFilter">
                <flux:select.option value="">{{ __('All Roles') }}</flux:select.option>
                @foreach ($this->roles as $role)
                    <flux:select.option :value="$role->slug">{{ $role->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('User') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Current Role') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Assign Role') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->users as $user)
                        @php($currentRole = $user->primaryRole())
                        <tr wire:key="user-row-{{ $user->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($currentRole)
                                    <flux:badge :color="$currentRole->badgeColor()" size="sm">{{ $currentRole->name }}</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">{{ __('Unassigned') }}</flux:badge>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <flux:select wire:model="selectedRoles.{{ $user->id }}" class="min-w-48">
                                    @foreach ($this->roles as $role)
                                        <flux:select.option :value="$role->slug">{{ $role->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                @error("selectedRoles.{$user->id}")
                                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="px-4 py-3 text-right">
                                <flux:button wire:click="updateUserRole({{ $user->id }})" size="sm" variant="primary">
                                    {{ __('Save Role') }}
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('No users matched your search.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
