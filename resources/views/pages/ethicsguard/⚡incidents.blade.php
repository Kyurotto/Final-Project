<?php

use App\Enums\SystemPermission;
use App\Models\AuditLog;
use App\Models\PrivacyIncident;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Privacy Incident Reporting')] class extends Component {
    public string $title = '';

    public string $category = 'unauthorized_access';

    public string $severity = 'medium';

    public string $description = '';

    public string $statusFilter = '';

    /** @var array<int, string> */
    public array $incidentStatuses = [];

    /** @var array<int, string> */
    public array $resolutionNotes = [];

    public function mount(): void
    {
        $this->syncEditableFields();
    }

    public function syncEditableFields(): void
    {
        foreach ($this->incidents as $incident) {
            $this->incidentStatuses[$incident->id] = $incident->status;
            $this->resolutionNotes[$incident->id] = $incident->resolution_notes ?? '';
        }
    }

    #[Computed]
    public function canViewAll(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ViewAllIncidents) ?? false;
    }

    #[Computed]
    public function canInvestigate(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::InvestigateIncidents) ?? false;
    }

    /**
     * @return Collection<int, PrivacyIncident>
     */
    #[Computed]
    public function incidents(): Collection
    {
        $user = Auth::user();

        return PrivacyIncident::query()
            ->with(['reporter', 'assignee'])
            ->when(! $this->canViewAll, fn ($query) => $query->where('reporter_id', $user?->id))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->get();
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function stats(): array
    {
        $items = $this->incidents;

        return [
            'total' => $items->count(),
            'open' => $items->whereIn('status', ['pending', 'under_review', 'investigating'])->count(),
            'high_critical' => $items->whereIn('severity', ['high', 'critical'])->count(),
            'resolved' => $items->whereIn('status', ['resolved', 'closed'])->count(),
        ];
    }

    public function submitIncident(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::SubmitPrivacyIncident), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:unauthorized_access,data_breach,consent_violation,ai_bias,ip_infringement,other'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $incident = PrivacyIncident::query()->create([
            'reporter_id' => $user->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'status' => 'pending',
            'description' => $validated['description'],
            'occurred_at' => now(),
        ]);

        AuditLog::record(
            action: 'incident_reported',
            module: 'Privacy Incidents',
            description: "{$user->name} submitted privacy incident '{$incident->title}' ({$incident->severity}).",
            user: $user,
            subject: $incident,
        );

        $this->reset(['title', 'description']);
        unset($this->incidents, $this->stats);
        $this->syncEditableFields();
    }

    public function updateIncident(int $incidentId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::InvestigateIncidents), 403);

        $status = $this->incidentStatuses[$incidentId] ?? 'pending';
        if (! in_array($status, ['pending', 'under_review', 'investigating', 'resolved', 'closed'], true)) {
            return;
        }

        $incident = PrivacyIncident::query()->findOrFail($incidentId);
        $notes = trim($this->resolutionNotes[$incidentId] ?? '');

        $incident->update([
            'status' => $status,
            'assigned_to' => $incident->assigned_to ?? $user->id,
            'resolution_notes' => $notes !== '' ? $notes : null,
            'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? ($incident->resolved_at ?? now()) : null,
        ]);

        AuditLog::record(
            action: 'incident_updated',
            module: 'Privacy Incidents',
            description: "{$user->name} updated incident '{$incident->title}' status to '{$status}'.",
            user: $user,
            subject: $incident,
        );

        unset($this->incidents, $this->stats);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">{{ __('Privacy Incident Reporting') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Report privacy concerns, unauthorized access, or security incidents and track DPO / IT Security investigations.') }}
            </flux:text>
        </div>
        <flux:badge color="amber" size="sm">{{ __('Incident Response Queue') }}</flux:badge>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Total Incidents') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['total'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Open / Investigating') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $this->stats['open'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('High / Critical') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $this->stats['high_critical'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Resolved / Closed') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $this->stats['resolved'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Submit Incident Form -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Report an Incident') }}</flux:heading>
            <form wire:submit="submitIncident" class="mt-4 flex flex-col gap-4">
                <flux:input wire:model="title" :label="__('Incident Title')" placeholder="Brief summary of the issue..." required />

                <flux:select wire:model="category" :label="__('Category')">
                    <flux:select.option value="unauthorized_access">{{ __('Unauthorized Access') }}</flux:select.option>
                    <flux:select.option value="data_breach">{{ __('Data Breach / Exposure') }}</flux:select.option>
                    <flux:select.option value="consent_violation">{{ __('Consent Violation') }}</flux:select.option>
                    <flux:select.option value="ai_bias">{{ __('AI Bias / Fairness Concern') }}</flux:select.option>
                    <flux:select.option value="ip_infringement">{{ __('IP Infringement') }}</flux:select.option>
                    <flux:select.option value="other">{{ __('Other Privacy Concern') }}</flux:select.option>
                </flux:select>

                <flux:select wire:model="severity" :label="__('Severity')">
                    <flux:select.option value="low">{{ __('Low') }}</flux:select.option>
                    <flux:select.option value="medium">{{ __('Medium') }}</flux:select.option>
                    <flux:select.option value="high">{{ __('High') }}</flux:select.option>
                    <flux:select.option value="critical">{{ __('Critical') }}</flux:select.option>
                </flux:select>

                <flux:textarea wire:model="description" :label="__('Incident Description')" rows="4" placeholder="Describe what happened, when, and affected records..." required />

                <flux:button type="submit" variant="primary" class="w-full">
                    {{ __('Submit Incident Report') }}
                </flux:button>
            </form>
        </div>

        <!-- Incidents Queue -->
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 lg:col-span-2">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <flux:heading size="lg">
                        {{ $this->canViewAll ? __('All Reported Incidents') : __('Your Submitted Incidents') }}
                    </flux:heading>
                    <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $this->canViewAll ? __('DPO & IT Security investigation queue') : __('Showing only incidents you reported') }}
                    </flux:text>
                </div>

                <flux:select wire:model.live="statusFilter" class="sm:w-48">
                    <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                    <flux:select.option value="pending">{{ __('Pending') }}</flux:select.option>
                    <flux:select.option value="under_review">{{ __('Under Review') }}</flux:select.option>
                    <flux:select.option value="investigating">{{ __('Investigating') }}</flux:select.option>
                    <flux:select.option value="resolved">{{ __('Resolved') }}</flux:select.option>
                    <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
                </flux:select>
            </div>

            <div class="space-y-4">
                @forelse ($this->incidents as $incident)
                    <div wire:key="incident-{{ $incident->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $incident->title }}</span>
                            <div class="flex flex-wrap gap-1.5">
                                @php($sevColor = match($incident->severity) { 'critical', 'high' => 'red', 'medium' => 'amber', default => 'zinc' })
                                <flux:badge :color="$sevColor" size="sm">{{ ucfirst($incident->severity) }}</flux:badge>
                                @php($statColor = match($incident->status) { 'resolved', 'closed' => 'emerald', 'investigating', 'under_review' => 'blue', default => 'amber' })
                                <flux:badge :color="$statColor" size="sm">{{ str_replace('_', ' ', ucfirst($incident->status)) }}</flux:badge>
                            </div>
                        </div>

                        <p class="mt-2 text-sm text-zinc-700 dark:text-zinc-300">{{ $incident->description }}</p>

                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                            <span><strong>{{ __('Reporter:') }}</strong> {{ $incident->reporter?->name }}</span>
                            <span><strong>{{ __('Category:') }}</strong> {{ str_replace('_', ' ', ucfirst($incident->category)) }}</span>
                            <span><strong>{{ __('Assignee:') }}</strong> {{ $incident->assignee?->name ?? __('Unassigned') }}</span>
                        </div>

                        @if ($this->canInvestigate)
                            <div class="mt-4 grid grid-cols-1 gap-3 border-t border-zinc-100 pt-3 dark:border-zinc-800 sm:grid-cols-3">
                                <flux:select wire:model="incidentStatuses.{{ $incident->id }}" :label="__('Update Status')">
                                    <flux:select.option value="pending">{{ __('Pending') }}</flux:select.option>
                                    <flux:select.option value="under_review">{{ __('Under Review') }}</flux:select.option>
                                    <flux:select.option value="investigating">{{ __('Investigating') }}</flux:select.option>
                                    <flux:select.option value="resolved">{{ __('Resolved') }}</flux:select.option>
                                    <flux:select.option value="closed">{{ __('Closed') }}</flux:select.option>
                                </flux:select>

                                <div class="sm:col-span-2">
                                    <flux:input wire:model="resolutionNotes.{{ $incident->id }}" :label="__('Investigation / Resolution Notes')" placeholder="Document findings or actions taken..." />
                                </div>

                                <div class="sm:col-span-3 flex justify-end">
                                    <flux:button wire:click="updateIncident({{ $incident->id }})" size="sm" variant="primary">
                                        {{ __('Save Investigation Update') }}
                                    </flux:button>
                                </div>
                            </div>
                        @elseif ($incident->resolution_notes)
                            <div class="mt-3 rounded bg-zinc-50 p-2.5 text-xs text-zinc-600 dark:bg-zinc-800/70 dark:text-zinc-300">
                                <strong>{{ __('Resolution Notes:') }}</strong> {{ $incident->resolution_notes }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-8 text-center">
                        <flux:text class="text-sm text-zinc-500">{{ __('No privacy incidents found.') }}</flux:text>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
