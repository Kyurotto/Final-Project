<?php

use App\Enums\SystemPermission;
use App\Models\AuditLog;
use App\Models\IntellectualProperty;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Intellectual Property Management')] class extends Component {
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $assetType = 'document';

    public string $creatorName = '';

    public string $ownerDepartment = '';

    public string $licenseType = 'MIT Academic License';

    public string $copyrightStatus = 'registered';

    public string $permittedUsage = '';

    public string $attributionRequirement = '';

    public string $typeFilter = '';

    public string $search = '';

    #[Computed]
    public function canManage(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ManageIntellectualProperty) ?? false;
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function stats(): array
    {
        $all = IntellectualProperty::query()->get();

        return [
            'total' => $all->count(),
            'registered' => $all->where('copyright_status', 'registered')->count(),
            'open_license' => $all->where('copyright_status', 'open_license')->count(),
            'internal_or_pending' => $all->whereIn('copyright_status', ['internal_only', 'pending'])->count(),
        ];
    }

    /**
     * @return Collection<int, IntellectualProperty>
     */
    #[Computed]
    public function assets(): Collection
    {
        return IntellectualProperty::query()
            ->with('recorder')
            ->when($this->typeFilter !== '', fn ($query) => $query->where('asset_type', $this->typeFilter))
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('title', 'like', "%{$this->search}%")
                        ->orWhere('creator_name', 'like', "%{$this->search}%")
                        ->orWhere('license_type', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->get();
    }

    public function startCreate(): void
    {
        $this->editingId = null;
        $this->reset(['title', 'creatorName', 'ownerDepartment', 'permittedUsage', 'attributionRequirement']);
        $this->assetType = 'document';
        $this->licenseType = 'MIT Academic License';
        $this->copyrightStatus = 'registered';
        $this->showForm = true;
    }

    public function startEdit(int $assetId): void
    {
        abort_unless($this->canManage, 403);

        $asset = IntellectualProperty::query()->findOrFail($assetId);

        $this->editingId = $asset->id;
        $this->title = $asset->title;
        $this->assetType = $asset->asset_type;
        $this->creatorName = $asset->creator_name;
        $this->ownerDepartment = $asset->owner_department;
        $this->licenseType = $asset->license_type;
        $this->copyrightStatus = $asset->copyright_status;
        $this->permittedUsage = $asset->permitted_usage;
        $this->attributionRequirement = $asset->attribution_requirement ?? '';
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->editingId = null;
        $this->showForm = false;
    }

    public function createAsset(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ManageIntellectualProperty), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'assetType' => ['required', 'in:software,document,dataset,media,research'],
            'creatorName' => ['required', 'string', 'max:150'],
            'ownerDepartment' => ['required', 'string', 'max:150'],
            'licenseType' => ['required', 'string', 'max:120'],
            'copyrightStatus' => ['required', 'in:registered,pending,open_license,internal_only'],
            'permittedUsage' => ['required', 'string', 'max:1000'],
            'attributionRequirement' => ['nullable', 'string', 'max:255'],
        ]);

        if ($this->editingId) {
            $asset = IntellectualProperty::query()->findOrFail($this->editingId);
            $asset->update([
                'title' => $validated['title'],
                'asset_type' => $validated['assetType'],
                'creator_name' => $validated['creatorName'],
                'owner_department' => $validated['ownerDepartment'],
                'license_type' => $validated['licenseType'],
                'copyright_status' => $validated['copyrightStatus'],
                'permitted_usage' => $validated['permittedUsage'],
                'attribution_requirement' => $validated['attributionRequirement'] ?: null,
            ]);

            AuditLog::record(
                action: 'ip_asset_updated',
                module: 'Intellectual Property',
                description: "Updated IP asset '{$asset->title}' ({$asset->license_type}).",
                user: $user,
                subject: $asset,
            );
        } else {
            $asset = IntellectualProperty::query()->create([
                'title' => $validated['title'],
                'asset_type' => $validated['assetType'],
                'creator_name' => $validated['creatorName'],
                'owner_department' => $validated['ownerDepartment'],
                'license_type' => $validated['licenseType'],
                'copyright_status' => $validated['copyrightStatus'],
                'permitted_usage' => $validated['permittedUsage'],
                'attribution_requirement' => $validated['attributionRequirement'] ?: null,
                'recorded_by' => $user->id,
            ]);

            AuditLog::record(
                action: 'ip_asset_created',
                module: 'Intellectual Property',
                description: "Recorded IP asset '{$asset->title}' ({$asset->license_type}).",
                user: $user,
                subject: $asset,
            );
        }

        $this->editingId = null;
        $this->showForm = false;
        $this->reset(['title', 'creatorName', 'ownerDepartment', 'permittedUsage', 'attributionRequirement']);
        unset($this->assets, $this->stats);
    }

    public function deleteAsset(int $assetId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ManageIntellectualProperty), 403);

        $asset = IntellectualProperty::query()->findOrFail($assetId);
        $title = $asset->title;
        $asset->delete();

        AuditLog::record(
            action: 'ip_asset_deleted',
            module: 'Intellectual Property',
            description: "Deleted IP asset '{$title}'.",
            user: $user,
        );

        unset($this->assets, $this->stats);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- ProtectIQ-inspired Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">{{ __('Rights & Intellectual Property Management') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Track digital assets, creators, copyright ownership, licensing terms, and attribution requirements.') }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:badge color="blue" size="sm">{{ __('IP & Licensing Registry') }}</flux:badge>
            @if ($this->canManage)
                <flux:button wire:click="startCreate" size="sm" variant="primary" icon="plus">
                    {{ __('New IP Asset') }}
                </flux:button>
            @endif
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Total Assets') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['total'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Tracked digital works') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Registered Copyright') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $this->stats['registered'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Formal registration') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Open Licenses') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $this->stats['open_license'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('MIT / Creative Commons') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Internal / Pending') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $this->stats['internal_or_pending'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Restricted or in review') }}</p>
        </div>
    </div>

    <!-- Create / Edit Form -->
    @if ($this->canManage && $showForm)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">
                    {{ $editingId ? __('Edit IP Asset') : __('Register Digital Asset') }}
                </flux:heading>
                <flux:button wire:click="cancelForm" size="xs" variant="ghost">{{ __('Cancel') }}</flux:button>
            </div>

            <form wire:submit="createAsset" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <flux:input wire:model="title" :label="__('Asset Title')" required />

                <flux:select wire:model="assetType" :label="__('Asset Type')">
                    <flux:select.option value="software">{{ __('Software') }}</flux:select.option>
                    <flux:select.option value="document">{{ __('Document') }}</flux:select.option>
                    <flux:select.option value="dataset">{{ __('Dataset') }}</flux:select.option>
                    <flux:select.option value="media">{{ __('Media') }}</flux:select.option>
                    <flux:select.option value="research">{{ __('Research') }}</flux:select.option>
                </flux:select>

                <flux:input wire:model="creatorName" :label="__('Creator / Author')" required />
                <flux:input wire:model="ownerDepartment" :label="__('Owner / Department')" required />
                <flux:input wire:model="licenseType" :label="__('License Type')" required />

                <flux:select wire:model="copyrightStatus" :label="__('Copyright Status')">
                    <flux:select.option value="registered">{{ __('Registered') }}</flux:select.option>
                    <flux:select.option value="pending">{{ __('Pending') }}</flux:select.option>
                    <flux:select.option value="open_license">{{ __('Open License') }}</flux:select.option>
                    <flux:select.option value="internal_only">{{ __('Internal Only') }}</flux:select.option>
                </flux:select>

                <div class="sm:col-span-2">
                    <flux:textarea wire:model="permittedUsage" :label="__('Permitted Usage')" rows="2" required />
                </div>

                <flux:input wire:model="attributionRequirement" :label="__('Attribution Requirement')" />

                <div class="sm:col-span-2 lg:col-span-3 flex justify-end gap-2">
                    <flux:button type="button" wire:click="cancelForm" variant="outline">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingId ? __('Save Changes') : __('Register IP Asset') }}
                    </flux:button>
                </div>
            </form>
        </div>
    @endif

    <!-- Search, Filter & Table -->
    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <flux:input
                wire:model.live.debounce.300ms="search"
                placeholder="Search assets by title, creator, or license..."
                icon="magnifying-glass"
                class="sm:w-80"
            />
            <flux:select wire:model.live="typeFilter" class="sm:w-48">
                <flux:select.option value="">{{ __('All Asset Types') }}</flux:select.option>
                <flux:select.option value="software">{{ __('Software') }}</flux:select.option>
                <flux:select.option value="document">{{ __('Document') }}</flux:select.option>
                <flux:select.option value="dataset">{{ __('Dataset') }}</flux:select.option>
                <flux:select.option value="media">{{ __('Media') }}</flux:select.option>
                <flux:select.option value="research">{{ __('Research') }}</flux:select.option>
            </flux:select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Asset & Permitted Usage') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Type') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Creator & Owner') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('License') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Status') }}</th>
                        @if ($this->canManage)
                            <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->assets as $asset)
                        <tr wire:key="ip-asset-{{ $asset->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $asset->title }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ Str::limit($asset->permitted_usage, 85) }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <flux:badge color="blue" size="sm">{{ ucfirst($asset->asset_type) }}</flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-zinc-900 dark:text-white">{{ $asset->creator_name }}</div>
                                <div class="text-xs text-zinc-500">{{ $asset->owner_department }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-700 dark:text-zinc-300">
                                {{ $asset->license_type }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <flux:badge color="emerald" size="sm">{{ str_replace('_', ' ', ucfirst($asset->copyright_status)) }}</flux:badge>
                            </td>
                            @if ($this->canManage)
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <flux:button wire:click="startEdit({{ $asset->id }})" size="xs" variant="outline">
                                            {{ __('Edit') }}
                                        </flux:button>
                                        <flux:button
                                            wire:click="deleteAsset({{ $asset->id }})"
                                            wire:confirm="Delete this intellectual property record?"
                                            size="xs"
                                            variant="ghost"
                                        >
                                            {{ __('Delete') }}
                                        </flux:button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->canManage ? 6 : 5 }}" class="px-4 py-8 text-center text-zinc-500">
                                {{ __('No intellectual property records found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
