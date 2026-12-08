<?php

use App\Enums\SystemPermission;
use App\Enums\SystemRole;
use App\Models\AiDecisionRecord;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\DataRecord;
use App\Models\PrivacyIncident;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function user(): User
    {
        /** @var User $user */
        $user = Auth::user()->loadMissing('roles.permissions');

        return $user;
    }

    #[Computed]
    public function primaryRole(): ?Role
    {
        return $this->user->primaryRole();
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function stats(): array
    {
        return [
            'users' => User::query()->count(),
            'consents' => ConsentRecord::query()->count(),
            'consents_granted' => ConsentRecord::query()->where('status', 'granted')->count(),
            'consents_withdrawn' => ConsentRecord::query()->where('status', 'withdrawn')->count(),
            'consents_declined' => ConsentRecord::query()->where('status', 'declined')->count(),
            'data_records' => DataRecord::query()->count(),
            'incidents' => PrivacyIncident::query()->count(),
            'incidents_open' => PrivacyIncident::query()->whereIn('status', ['pending', 'under_review', 'investigating'])->count(),
            'ai_decisions' => AiDecisionRecord::query()->count(),
            'ai_flagged' => AiDecisionRecord::query()->where('bias_flag', true)->count(),
        ];
    }

    /**
     * @return Collection<int, AuditLog>
     */
    #[Computed]
    public function recentActivities(): Collection
    {
        return AuditLog::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function systemRoles(): Collection
    {
        return Role::query()
            ->withCount('users')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, SystemPermission>
     */
    #[Computed]
    public function userPermissions(): array
    {
        return array_values(array_filter(
            SystemPermission::cases(),
            fn (SystemPermission $permission) => $this->user->hasPermission($permission),
        ));
    }
    #[Computed]
    public function canReceiveSecurityNotifications(): bool
    {
        return $this->user->hasRole(SystemRole::SystemAdmin)
            || $this->user->hasRole(SystemRole::Dpo);
    }

    #[Computed]
    public function adminNotifications(): Collection
    {
        abort_unless($this->canReceiveSecurityNotifications, 403);

        return $this->user->unreadNotifications()->latest()->limit(8)->get();
    }

    #[Computed]
    public function unreadAdminNotificationCount(): int
    {
        abort_unless($this->canReceiveSecurityNotifications, 403);

        return $this->user->unreadNotifications()->count();
    }

    public function markAdminNotificationRead(string $notificationId): void
    {
        abort_unless($this->canReceiveSecurityNotifications, 403);

        $this->user->unreadNotifications()->where('id', $notificationId)->firstOrFail()->markAsRead();
        unset($this->adminNotifications, $this->unreadAdminNotificationCount);
    }

    public function markAllAdminNotificationsRead(): void
    {
        abort_unless($this->canReceiveSecurityNotifications, 403);

        $this->user->unreadNotifications()->update(['read_at' => now()]);
        unset($this->adminNotifications, $this->unreadAdminNotificationCount);
    }

    public function openAdminNotification(string $notificationId)
    {
        abort_unless($this->canReceiveSecurityNotifications, 403);

        $this->user->notifications()->where('id', $notificationId)->firstOrFail()->markAsRead();

        return $this->redirect(route('ethicsguard.reports'), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- Notification bell floats above the header card, outside its border --}}
    @if ($this->canReceiveSecurityNotifications)
        <div class="flex justify-end -mb-4">
            <flux:dropdown position="bottom" align="end">
                <flux:button variant="ghost" icon="bell" class="relative rounded-full" aria-label="Notifications">
                    @if ($this->unreadAdminNotificationCount > 0)
                        <span class="absolute -right-1 -top-1 flex min-h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                            {{ $this->unreadAdminNotificationCount > 99 ? '99+' : $this->unreadAdminNotificationCount }}
                        </span>
                    @endif
                </flux:button>

                <flux:menu class="w-[min(32rem,88vw)] min-w-[18rem] overflow-hidden rounded-2xl border border-zinc-200 bg-white p-0 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                        <div class="flex items-center gap-2 text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                            <flux:icon name="bell-alert" class="size-4 text-indigo-600 dark:text-indigo-400" />
                            {{ __('Notifications') }}
                        </div>
                        <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                            {{ $this->unreadAdminNotificationCount }} {{ __('new') }}
                        </span>
                    </div>

                    <div class="max-h-[min(32rem,calc(100vh-12rem))] divide-y divide-zinc-200 overflow-y-auto dark:divide-zinc-700">
                        @forelse ($this->adminNotifications as $notification)
                            <div wire:key="admin-notification-{{ $notification->id }}" class="border-l-4 border-indigo-500 bg-indigo-50/40 px-4 py-4 dark:bg-indigo-950/20">
                                <p class="text-sm font-semibold leading-5 text-zinc-900 dark:text-zinc-100">{{ $notification->data['title'] }}</p>
                                <p class="mt-1 text-sm leading-5 text-zinc-600 dark:text-zinc-300">
                                    {{ $notification->data['actor'] }}
                                    {{ $notification->data['outcome'] === 'denied' ? __('attempted to access') : __('accessed') }}
                                    {{ $notification->data['resource'] }}.
                                </p>
                                <p class="mt-1 text-xs text-zinc-400">{{ $notification->created_at?->diffForHumans() }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <flux:button size="sm" variant="primary" icon="arrow-right" wire:click="openAdminNotification('{{ $notification->id }}')">
                                        {{ __('Open') }}
                                    </flux:button>
                                    <flux:button size="sm" variant="outline" icon="check" wire:click="markAdminNotificationRead('{{ $notification->id }}')">
                                        {{ __('Mark read') }}
                                    </flux:button>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-sm text-zinc-500">{{ __('No new notifications.') }}</div>
                        @endforelse
                    </div>

                    <div class="flex items-center justify-between border-t border-zinc-200 px-5 py-3 dark:border-zinc-700">
                        <flux:link :href="route('ethicsguard.reports')" wire:navigate class="text-sm font-medium text-indigo-600 dark:text-indigo-400">
                            {{ __('View all') }}
                        </flux:link>
                        <button type="button" wire:click="markAllAdminNotificationsRead" @disabled($this->unreadAdminNotificationCount === 0) class="text-sm text-zinc-500 hover:text-zinc-800 disabled:cursor-not-allowed disabled:opacity-50 dark:text-zinc-400 dark:hover:text-zinc-100">
                            {{ __('Mark all as read') }}
                        </button>
                    </div>
                </flux:menu>
            </flux:dropdown>
        </div>
    @endif

    <!-- Top Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <flux:heading size="xl">{{ __('EthicsGuard Dashboard') }}</flux:heading>
                @if ($this->primaryRole)
                    <flux:badge :color="$this->primaryRole->badgeColor()" size="sm">
                        {{ $this->primaryRole->name }}
                    </flux:badge>
                @endif
            </div>
            <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                {{ $this->primaryRole?->description ?? __('Information Ethics, Governance, and Data Privacy Management System (RA 10173)') }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:badge color="blue" variant="outline" size="sm">{{ __('RA 10173 Aligned') }}</flux:badge>
            <flux:badge color="emerald" variant="outline" size="sm">{{ __('RBAC Active') }}</flux:badge>
        </div>
    </div>

    <!-- WowDash-style KPI Stat Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Total Users') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['users'] }}</p>
                </div>
                <div class="flex size-10 items-center justify-center rounded-full bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                    <flux:icon name="users" class="size-5" />
                </div>
            </div>
            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Across 5 active roles') }}</p>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Consent Records') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['consents'] }}</p>
                </div>
                <div class="flex size-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <flux:icon name="shield-check" class="size-5" />
                </div>
            </div>
            <p class="mt-3 text-xs text-emerald-600 dark:text-emerald-400">{{ $this->stats['consents_granted'] }} {{ __('granted') }}</p>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Data Records') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['data_records'] }}</p>
                </div>
                <div class="flex size-10 items-center justify-center rounded-full bg-purple-50 text-purple-600 dark:bg-purple-950/60 dark:text-purple-400">
                    <flux:icon name="circle-stack" class="size-5" />
                </div>
            </div>
            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Classified & governed') }}</p>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Privacy Incidents') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['incidents'] }}</p>
                </div>
                <div class="flex size-10 items-center justify-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                    <flux:icon name="exclamation-triangle" class="size-5" />
                </div>
            </div>
            <p class="mt-3 text-xs text-amber-600 dark:text-amber-400">{{ $this->stats['incidents_open'] }} {{ __('open / investigating') }}</p>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('AI Decisions') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['ai_decisions'] }}</p>
                </div>
                <div class="flex size-10 items-center justify-center rounded-full bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                    <flux:icon name="scale" class="size-5" />
                </div>
            </div>
            <p class="mt-3 text-xs text-rose-600 dark:text-rose-400">{{ $this->stats['ai_flagged'] }} {{ __('flagged for review') }}</p>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3" wire:ignore>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <flux:heading size="lg">{{ __('Governance & Compliance Activity') }}</flux:heading>
                    <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Live counts across EthicsGuard modules') }}</flux:text>
                </div>
            </div>
            <div class="h-60">
                <canvas id="dashboardModulesChart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4">
                <flux:heading size="lg">{{ __('Consent Overview') }}</flux:heading>
                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Granted vs. Withdrawn vs. Declined') }}</flux:text>
            </div>
            <div class="h-60">
                <canvas id="dashboardConsentChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Recent System Activities Table + Roles Overview -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <flux:heading size="lg">{{ __('Recent System Activities') }}</flux:heading>
                    <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Latest audit trail entries across EthicsGuard modules') }}
                    </flux:text>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Actor') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Module') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Activity') }}</th>
                            <th class="px-3 py-2.5 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('When') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($this->recentActivities as $activity)
                            <tr>
                                <td class="whitespace-nowrap px-3 py-2.5 font-medium text-zinc-900 dark:text-white">
                                    {{ $activity->user?->name ?? __('System') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5">
                                    <flux:badge color="zinc" size="sm">{{ $activity->module }}</flux:badge>
                                </td>
                                <td class="px-3 py-2.5 text-zinc-600 dark:text-zinc-300">
                                    {{ $activity->description }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right text-xs text-zinc-500">
                                    {{ $activity->created_at?->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-3 py-6 text-center text-zinc-500">{{ __('No audit activity recorded yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col gap-6">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('System Roles Overview') }}</flux:heading>
                <div class="mt-3 space-y-2">
                    @foreach ($this->systemRoles as $role)
                        <div class="flex items-center justify-between rounded-lg border border-zinc-100 bg-zinc-50/70 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-800/40">
                            <flux:badge :color="$role->badgeColor()" size="sm">{{ $role->name }}</flux:badge>
                            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">
                                {{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Your Active Permissions') }}</flux:heading>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($this->userPermissions as $permission)
                        <flux:badge color="zinc" size="sm" variant="outline">
                            {{ $permission->label() }}
                        </flux:badge>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('livewire:navigated', renderDashboardCharts);
        if (document.readyState !== 'loading') { renderDashboardCharts(); } else { document.addEventListener('DOMContentLoaded', renderDashboardCharts); }

        function renderDashboardCharts() {
            if (typeof Chart === 'undefined') return;
            const modCanvas = document.getElementById('dashboardModulesChart');
            const conCanvas = document.getElementById('dashboardConsentChart');
            if (!modCanvas || !conCanvas) return;

            if (modCanvas._chartInstance) modCanvas._chartInstance.destroy();
            if (conCanvas._chartInstance) conCanvas._chartInstance.destroy();

            modCanvas._chartInstance = new Chart(modCanvas, {
                type: 'bar',
                data: {
                    labels: ['Users', 'Consents', 'Data Records', 'Incidents', 'AI Decisions'],
                    datasets: [{
                        label: 'Records',
                        data: [
                            {{ $this->stats['users'] }},
                            {{ $this->stats['consents'] }},
                            {{ $this->stats['data_records'] }},
                            {{ $this->stats['incidents'] }},
                            {{ $this->stats['ai_decisions'] }}
                        ],
                        backgroundColor: ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#f43f5e'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });

            conCanvas._chartInstance = new Chart(conCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Granted', 'Withdrawn', 'Declined'],
                    datasets: [{
                        data: [
                            {{ $this->stats['consents_granted'] }},
                            {{ $this->stats['consents_withdrawn'] }},
                            {{ $this->stats['consents_declined'] }}
                        ],
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%'
                }
            });
        }
    </script>
</div>
