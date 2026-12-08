<?php

use App\Enums\SystemPermission;
use App\Models\AiDecisionRecord;
use App\Models\AuditLog;
use App\Models\FairnessReview;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('AI Bias & Accountability')] class extends Component {
    public ?int $selectedDecisionId = null;

    public string $assessmentStatus = 'fair';

    public string $biasCategory = '';

    public string $findings = '';

    public string $mitigationPlan = '';

    public string $statusFilter = '';

    public function mount(): void
    {
        $this->selectedDecisionId = AiDecisionRecord::query()->value('id');
    }

    #[Computed]
    public function canReview(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ReviewAiFairness) ?? false;
    }

    /**
     * @return Collection<int, AiDecisionRecord>
     */
    #[Computed]
    public function decisions(): Collection
    {
        return AiDecisionRecord::query()
            ->with(['reviews.reviewer'])
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->get();
    }

    /**
     * @return array<string, int|float>
     */
    #[Computed]
    public function metrics(): array
    {
        $all = AiDecisionRecord::query()->get();

        return [
            'total' => $all->count(),
            'avg_score' => $all->count() > 0 ? (int) round((float) $all->avg('fairness_score')) : 0,
            'flagged' => $all->where('bias_flag', true)->count(),
            'reviewed' => $all->where('status', 'reviewed')->count(),
        ];
    }

    public function submitReview(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ReviewAiFairness), 403);

        $validated = $this->validate([
            'selectedDecisionId' => ['required', 'integer', 'exists:ai_decision_records,id'],
            'assessmentStatus' => ['required', 'in:fair,needs_mitigation,biased'],
            'biasCategory' => ['nullable', 'string', 'max:120'],
            'findings' => ['required', 'string', 'max:1000'],
            'mitigationPlan' => ['nullable', 'string', 'max:1000'],
        ]);

        $decision = AiDecisionRecord::query()->findOrFail($validated['selectedDecisionId']);

        $review = FairnessReview::query()->create([
            'ai_decision_record_id' => $decision->id,
            'reviewer_id' => $user->id,
            'assessment_status' => $validated['assessmentStatus'],
            'bias_category' => $validated['biasCategory'] ?: null,
            'findings' => $validated['findings'],
            'mitigation_plan' => $validated['mitigationPlan'] ?: null,
            'reviewed_at' => now(),
        ]);

        $isBiased = in_array($validated['assessmentStatus'], ['needs_mitigation', 'biased'], true);

        $decision->update([
            'bias_flag' => $isBiased,
            'status' => $isBiased ? 'flagged' : 'reviewed',
        ]);

        AuditLog::record(
            action: 'ai_fairness_reviewed',
            module: 'AI Fairness',
            description: "{$user->name} reviewed '{$decision->model_name}' as '{$validated['assessmentStatus']}'.",
            user: $user,
            subject: $review,
        );

        $this->reset(['biasCategory', 'findings', 'mitigationPlan']);
        unset($this->decisions, $this->metrics);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Truera-inspired Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">{{ __('AI Bias & Accountability') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Monitor model fairness scores, disparate impact indicators, bias flags, and human-in-the-loop reviews.') }}
            </flux:text>
        </div>
        <flux:badge color="purple" size="sm">{{ __('Fairness & Parity Audit') }}</flux:badge>
    </div>

    <!-- Disparity Overview Metrics -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Average Fairness Score') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->metrics['avg_score'] }}%</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Target threshold: 80% parity') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Evaluated Decisions') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->metrics['total'] }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Sample AI models') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Flagged for Bias') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $this->metrics['flagged'] }}</p>
            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ __('Requires human mitigation') }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-medium text-zinc-500">{{ __('Approved / Reviewed') }}</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $this->metrics['reviewed'] }}</p>
            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ __('Within acceptable range') }}</p>
        </div>
    </div>

    <!-- Disparity Chart -->
    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900" wire:ignore>
        <div class="mb-4 flex items-center justify-between">
            <div>
                <flux:heading size="lg">{{ __('Model Fairness Score vs. 80% Parity Threshold') }}</flux:heading>
                <flux:text class="text-xs text-zinc-500">{{ __('Models below 80% require DPO human review and mitigation') }}</flux:text>
            </div>
        </div>
        <div class="h-56">
            <canvas id="aiFairnessChart"></canvas>
        </div>
    </div>

    <!-- Review Form + Decisions Table -->
    <div class="grid grid-cols-1 gap-6 {{ $this->canReview ? 'lg:grid-cols-3' : '' }}">
        @if ($this->canReview)
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
                <flux:heading size="lg">{{ __('Submit Human Fairness Review') }}</flux:heading>
                <form wire:submit="submitReview" class="mt-4 flex flex-col gap-4">
                    <flux:select wire:model="selectedDecisionId" :label="__('AI Decision Record')">
                        @foreach ($this->decisions as $decision)
                            <flux:select.option :value="$decision->id">{{ $decision->model_name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="assessmentStatus" :label="__('Fairness Assessment')">
                        <flux:select.option value="fair">{{ __('Fair / Within Threshold') }}</flux:select.option>
                        <flux:select.option value="needs_mitigation">{{ __('Needs Mitigation') }}</flux:select.option>
                        <flux:select.option value="biased">{{ __('Biased / High Disparity') }}</flux:select.option>
                    </flux:select>

                    <flux:input wire:model="biasCategory" :label="__('Potential Bias Category')" placeholder="e.g., Proxy Bias, Demographic Disparity" />

                    <flux:textarea wire:model="findings" :label="__('Review Findings')" rows="3" required />

                    <flux:textarea wire:model="mitigationPlan" :label="__('Mitigation Plan')" rows="2" />

                    <flux:button type="submit" variant="primary" class="w-full">
                        {{ __('Record Fairness Review') }}
                    </flux:button>
                </form>
            </div>
        @endif

        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 {{ $this->canReview ? 'lg:col-span-2' : '' }}">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <flux:heading size="lg">{{ __('Sample AI Decision Records') }}</flux:heading>
                <flux:select wire:model.live="statusFilter" class="sm:w-48">
                    <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                    <flux:select.option value="pending_review">{{ __('Pending Review') }}</flux:select.option>
                    <flux:select.option value="reviewed">{{ __('Reviewed') }}</flux:select.option>
                    <flux:select.option value="flagged">{{ __('Flagged') }}</flux:select.option>
                </flux:select>
            </div>

            <div class="space-y-4">
                @forelse ($this->decisions as $decision)
                    <div wire:key="ai-decision-{{ $decision->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $decision->model_name }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $decision->decision_context }} — {{ __('Group:') }} {{ $decision->applicant_group }}</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <flux:badge :color="$decision->fairness_score >= 80 ? 'emerald' : ($decision->fairness_score >= 65 ? 'amber' : 'red')" size="sm">
                                    {{ __('Fairness:') }} {{ $decision->fairness_score }}%
                                </flux:badge>
                                @php($statusColor = match($decision->status) { 'flagged' => 'red', 'reviewed' => 'emerald', default => 'amber' })
                                <flux:badge :color="$statusColor" size="sm">{{ str_replace('_', ' ', ucfirst($decision->status)) }}</flux:badge>
                            </div>
                        </div>

                        <!-- Progress bar indicator -->
                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div
                                class="h-full rounded-full {{ $decision->fairness_score >= 80 ? 'bg-emerald-500' : ($decision->fairness_score >= 65 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                style="width: {{ $decision->fairness_score }}%"
                            ></div>
                        </div>

                        <p class="mt-3 text-sm text-zinc-700 dark:text-zinc-300">
                            <strong>{{ __('Outcome:') }}</strong> {{ $decision->decision_outcome }} — {{ $decision->explanation }}
                        </p>

                        @if ($decision->reviews->isNotEmpty())
                            <div class="mt-3 space-y-2 border-t border-zinc-100 pt-3 dark:border-zinc-800">
                                @foreach ($decision->reviews as $review)
                                    <div class="rounded-lg bg-zinc-50 p-3 text-xs dark:bg-zinc-800/60">
                                        <div class="flex flex-wrap items-center justify-between gap-1">
                                            <span class="font-medium text-zinc-900 dark:text-white">
                                                {{ __('Reviewer:') }} {{ $review->reviewer?->name }} ({{ str_replace('_', ' ', ucfirst($review->assessment_status)) }})
                                            </span>
                                            <span class="text-zinc-500">{{ $review->reviewed_at?->format('M d, Y') }}</span>
                                        </div>
                                        <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $review->findings }}</p>
                                        @if ($review->mitigation_plan)
                                            <p class="mt-1 text-zinc-500 dark:text-zinc-400"><strong>{{ __('Mitigation:') }}</strong> {{ $review->mitigation_plan }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-8 text-center">
                        <flux:text class="text-sm text-zinc-500">{{ __('No AI decision records found.') }}</flux:text>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('livewire:navigated', renderFairnessChart);
        if (document.readyState !== 'loading') { renderFairnessChart(); } else { document.addEventListener('DOMContentLoaded', renderFairnessChart); }

        function renderFairnessChart() {
            if (typeof Chart === 'undefined') return;
            const canvas = document.getElementById('aiFairnessChart');
            if (!canvas) return;
            if (canvas._chartInstance) canvas._chartInstance.destroy();

            const labels = @json($this->decisions->pluck('model_name')->values());
            const scores = @json($this->decisions->pluck('fairness_score')->values());

            canvas._chartInstance = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Fairness Score (%)',
                        data: scores,
                        backgroundColor: scores.map(s => s >= 80 ? '#10b981' : (s >= 65 ? '#f59e0b' : '#ef4444')),
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { min: 0, max: 100 } },
                    plugins: { legend: { display: false } }
                }
            });
        }
    </script>
</div>
