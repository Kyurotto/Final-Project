<?php

use App\Enums\SystemPermission;
use App\Models\AccessLog;
use App\Models\AiDecisionRecord;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\DataRecord;
use App\Models\IntellectualProperty;
use App\Models\PrivacyIncident;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Reports & Audit Logs')] class extends Component {
    public string $activeTab = 'audit';

    public string $moduleFilter = '';

    public string $outcomeFilter = '';

    public string $timeRange = 'all';

    #[Computed]
    public function canViewAuditLogs(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ViewAuditLogs) ?? false;
    }

    #[Computed]
    public function canViewAccessLogs(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ViewAccessLogs) ?? false;
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function summary(): array
    {
        return [
            'users' => User::query()->count(),
            'audit_total' => AuditLog::query()->count(),
            'consents_granted' => ConsentRecord::query()->where('status', 'granted')->count(),
            'consents_withdrawn' => ConsentRecord::query()->where('status', 'withdrawn')->count(),
            'consents_declined' => ConsentRecord::query()->where('status', 'declined')->count(),
            'data_records' => DataRecord::query()->count(),
            'ai_flagged' => AiDecisionRecord::query()->where('bias_flag', true)->count(),
            'ai_total' => AiDecisionRecord::query()->count(),
            'ip_assets' => IntellectualProperty::query()->count(),
            'incidents_open' => PrivacyIncident::query()->whereIn('status', ['pending', 'under_review', 'investigating'])->count(),
            'incidents_resolved' => PrivacyIncident::query()->whereIn('status', ['resolved', 'closed'])->count(),
            'access_denied' => AccessLog::query()->where('outcome', 'denied')->count(),
        ];
    }

    /**
     * @return Collection<int, object{module: string, total: int}>
     */
    #[Computed]
    public function activityBreakdown(): Collection
    {
        return AuditLog::query()
            ->selectRaw('module, count(*) as total')
            ->groupBy('module')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * @return Collection<int, AuditLog>
     */
    #[Computed]
    public function auditLogs(): Collection
    {
        return AuditLog::query()
            ->with('user')
            ->when($this->moduleFilter !== '', fn ($query) => $query->where('module', $this->moduleFilter))
            ->when($this->timeRange === '24h', fn ($query) => $query->where('created_at', '>=', now()->subDay()))
            ->when($this->timeRange === '7d', fn ($query) => $query->where('created_at', '>=', now()->subDays(7)))
            ->when($this->timeRange === '30d', fn ($query) => $query->where('created_at', '>=', now()->subDays(30)))
            ->latest()
            ->limit(100)
            ->get();
    }

    /**
     * @return Collection<int, AccessLog>
     */
    #[Computed]
    public function accessLogs(): Collection
    {
        return AccessLog::query()
            ->with('user')
            ->when($this->outcomeFilter !== '', fn ($query) => $query->where('outcome', $this->outcomeFilter))
            ->latest()
            ->limit(100)
            ->get();
    }

    public function exportAuditCsv(): StreamedResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ViewAuditLogs), 403);

        $logs = $this->auditLogs;

        return response()->streamDownload(function () use ($logs): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Timestamp', 'Actor', 'Module', 'Action', 'Description', 'IP Address']);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->created_at?->toDateTimeString() ?? '',
                    $log->user?->name ?? 'System',
                    $log->module,
                    $log->action,
                    $log->description,
                    $log->ip_address ?? '',
                ]);
            }

            fclose($handle);
        }, 'ethicsguard-audit-logs.csv', ['Content-Type' => 'text/csv']);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Dataloka-inspired Dark Compliance Banner -->
    <div class="rounded-xl bg-slate-900 p-6 text-white shadow-xs">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold">{{ __('Reports & Audit Logs') }}</h1>
                <p class="mt-1 text-sm text-slate-300">
                    {{ __('Platform-wide activity tracking, compliance summaries, and security access logs.') }}
                </p>
            </div>

            <div class="flex flex-wrap gap-6">
                <div>
                    <div class="text-2xl font-bold">{{ $this->summary['audit_total'] }}</div>
                    <div class="text-xs text-slate-400">{{ __('Total Audit Events') }}</div>
                </div>
                <div>
                    <div class="text-2xl font-bold">{{ $this->activityBreakdown->count() }}</div>
                    <div class="text-xs text-slate-400">{{ __('Active Modules') }}</div>
                </div>
                <div>
                    <div class="text-2xl font-bold text-rose-400">{{ $this->summary['access_denied'] }}</div>
                    <div class="text-xs text-slate-400">{{ __('Denied Attempts') }}</div>
                </div>
            </div>
        </div>

        <!-- Tabs inside banner -->
        <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-800 pt-4">
            @if ($this->canViewAuditLogs)
                <button
                    type="button"
                    wire:click="$set('activeTab', 'audit')"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors {{ $activeTab === 'audit' ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}"
                >
                    {{ __('Audit Logs') }}
                </button>
            @endif
            @if ($this->canViewAccessLogs)
                <button
                    type="button"
                    wire:click="$set('activeTab', 'access')"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors {{ $activeTab === 'access' ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}"
                >
                    {{ __('Access & Security Logs') }}
                </button>
            @endif
            <button
                type="button"
                wire:click="$set('activeTab', 'summary')"
                class="rounded-lg px-3 py-1.5 text-xs font-medium transition-colors {{ $activeTab === 'summary' ? 'bg-blue-600 text-white' : 'bg-slate-800 text-slate-300 hover:bg-slate-700' }}"
            >
                {{ __('Compliance Charts') }}
            </button>
        </div>
    </div>

    @if ($activeTab === 'audit' && $this->canViewAuditLogs)
        <!-- Activity Breakdown Bars -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="md">{{ __('Activity Breakdown by Module') }}</flux:heading>
                <flux:button wire:click="exportAuditCsv" size="xs" variant="outline" icon="arrow-down-tray">
                    {{ __('Export CSV') }}
                </flux:button>
            </div>

            @php($maxEvents = max(1, (int) ($this->activityBreakdown->max('total') ?? 1)))
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($this->activityBreakdown as $item)
                    <div class="rounded-lg border border-zinc-100 bg-zinc-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-800/40">
                        <div class="flex items-center justify-between text-xs font-medium">
                            <span class="text-zinc-700 dark:text-zinc-300">{{ $item->module }}</span>
                            <span class="font-bold text-zinc-900 dark:text-white">{{ $item->total }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                            <div class="h-full rounded-full bg-blue-600" style="width: {{ min(100, round(($item->total / $maxEvents) * 100)) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Time Range Pills & Audit Table -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['24h' => 'Last 24h', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'all' => 'All time'] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('timeRange', '{{ $key }}')"
                            class="rounded-full px-3 py-1 text-xs font-medium {{ $timeRange === $key ? 'bg-blue-600 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300' }}"
                        >
                            {{ __($label) }}
                        </button>
                    @endforeach
                </div>

                <flux:select wire:model.live="moduleFilter" class="sm:w-52">
                    <flux:select.option value="">{{ __('All Modules') }}</flux:select.option>
                    <flux:select.option value="Authentication">{{ __('Authentication') }}</flux:select.option>
                    <flux:select.option value="Access Control">{{ __('Access Control') }}</flux:select.option>
                    <flux:select.option value="Consent Management">{{ __('Consent Management') }}</flux:select.option>
                    <flux:select.option value="Data Governance">{{ __('Data Governance') }}</flux:select.option>
                    <flux:select.option value="AI Fairness">{{ __('AI Fairness') }}</flux:select.option>
                    <flux:select.option value="Intellectual Property">{{ __('Intellectual Property') }}</flux:select.option>
                    <flux:select.option value="Privacy Incidents">{{ __('Privacy Incidents') }}</flux:select.option>
                </flux:select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Time') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('User') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Action') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Module') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Changes / Details') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($this->auditLogs as $log)
                            <tr wire:key="audit-{{ $log->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-zinc-500">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 font-medium text-zinc-900 dark:text-white">{{ $log->user?->name ?? __('System') }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5"><flux:badge color="blue" size="sm">{{ $log->action }}</flux:badge></td>
                                <td class="whitespace-nowrap px-3 py-2.5"><flux:badge color="zinc" size="sm">{{ $log->module }}</flux:badge></td>
                                <td class="px-3 py-2.5 text-zinc-700 dark:text-zinc-300">{{ $log->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($activeTab === 'access' && $this->canViewAccessLogs)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <flux:heading size="lg">{{ __('Security & Access Logs') }}</flux:heading>
                <flux:select wire:model.live="outcomeFilter" class="sm:w-44">
                    <flux:select.option value="">{{ __('All Outcomes') }}</flux:select.option>
                    <flux:select.option value="allowed">{{ __('Allowed') }}</flux:select.option>
                    <flux:select.option value="denied">{{ __('Denied') }}</flux:select.option>
                </flux:select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Timestamp') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('User') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Resource') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Outcome') }}</th>
                            <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('IP') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($this->accessLogs as $log)
                            <tr wire:key="access-{{ $log->id }}">
                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-zinc-500">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                                <td class="px-3 py-2.5 font-medium text-zinc-900 dark:text-white">{{ $log->user?->name ?? __('Guest') }}</td>
                                <td class="px-3 py-2.5 text-zinc-700 dark:text-zinc-300">{{ $log->resource }}</td>
                                <td class="px-3 py-2.5">
                                    <flux:badge :color="$log->outcome === 'denied' ? 'red' : 'emerald'" size="sm">
                                        {{ ucfirst($log->outcome) }}
                                    </flux:badge>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-zinc-500">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Compliance Charts -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" wire:ignore>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Consent Distribution') }}</flux:heading>
                <div class="mt-4 h-64">
                    <canvas id="consentChart"></canvas>
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Governance & Risk Overview') }}</flux:heading>
                <div class="mt-4 h-64">
                    <canvas id="governanceChart"></canvas>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('livewire:navigated', renderEthicsGuardCharts);
            if (document.readyState !== 'loading') { renderEthicsGuardCharts(); } else { document.addEventListener('DOMContentLoaded', renderEthicsGuardCharts); }

            function renderEthicsGuardCharts() {
                if (typeof Chart === 'undefined') return;
                const consentCanvas = document.getElementById('consentChart');
                const govCanvas = document.getElementById('governanceChart');
                if (!consentCanvas || !govCanvas) return;

                if (consentCanvas._chartInstance) consentCanvas._chartInstance.destroy();
                if (govCanvas._chartInstance) govCanvas._chartInstance.destroy();

                consentCanvas._chartInstance = new Chart(consentCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Granted', 'Withdrawn', 'Declined'],
                        datasets: [{
                            data: [{{ $this->summary['consents_granted'] }}, {{ $this->summary['consents_withdrawn'] }}, {{ $this->summary['consents_declined'] }}],
                            backgroundColor: ['#10b981', '#f59e0b', '#ef4444']
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });

                govCanvas._chartInstance = new Chart(govCanvas, {
                    type: 'bar',
                    data: {
                        labels: ['Data Records', 'IP Assets', 'Open Incidents', 'AI Flagged'],
                        datasets: [{
                            label: 'Count',
                            data: [{{ $this->summary['data_records'] }}, {{ $this->summary['ip_assets'] }}, {{ $this->summary['incidents_open'] }}, {{ $this->summary['ai_flagged'] }}],
                            backgroundColor: ['#6366f1', '#3b82f6', '#f59e0b', '#ef4444']
                        }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
        </script>
    @endif
</div>
