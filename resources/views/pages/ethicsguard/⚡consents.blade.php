<?php

use App\Enums\SystemPermission;
use App\Models\AuditLog;
use App\Models\ConsentRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Privacy Notice & Consent Management')] class extends Component {
    public string $activeTab = 'services';

    public string $purpose = 'Account Processing & Service Notifications';

    public string $legalBasis = 'consent';

    public string $decision = 'granted';

    public string $notes = '';

    public string $statusFilter = '';

    #[Computed]
    public function canViewAll(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ViewAllConsents) ?? false;
    }

    /**
     * @return array<int, array{purpose: string, category: string, legal_basis: string, description: string}>
     */
    #[Computed]
    public function consentCatalog(): array
    {
        return [
            [
                'purpose' => 'Account Processing & Service Notifications',
                'category' => 'Essential',
                'legal_basis' => 'consent',
                'description' => 'Required for login, account security alerts, and role-based access.',
            ],
            [
                'purpose' => 'Optional Research & Analytics',
                'category' => 'Analytics',
                'legal_basis' => 'consent',
                'description' => 'Anonymized usage metrics to evaluate academic system usability.',
            ],
            [
                'purpose' => 'Internal Governance Communications',
                'category' => 'Governance',
                'legal_basis' => 'legitimate_interest',
                'description' => 'Policy updates, RA 10173 notices, and compliance reminders.',
            ],
            [
                'purpose' => 'Accessibility & Medical Accommodation',
                'category' => 'Sensitive Personal Data',
                'legal_basis' => 'consent',
                'description' => 'Voluntary support records handled under strict DPO access control.',
            ],
        ];
    }

    /**
     * @return Collection<int, ConsentRecord>
     */
    #[Computed]
    public function consentRecords(): Collection
    {
        $user = Auth::user();

        return ConsentRecord::query()
            ->with('user')
            ->when(! $this->canViewAll, fn ($query) => $query->where('user_id', $user?->id))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->latest()
            ->get();
    }

    public function quickConsent(string $purpose, string $legalBasis, string $decision): void
    {
        $this->purpose = $purpose;
        $this->legalBasis = $legalBasis;
        $this->decision = $decision;
        $this->notes = 'Updated via Privacy Settings.';
        $this->submitConsent();
    }

    public function submitConsent(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasPermission(SystemPermission::ManageOwnConsent) || $user->hasPermission(SystemPermission::ViewAllConsents)), 403);

        $validated = $this->validate([
            'purpose' => ['required', 'string', 'max:255'],
            'legalBasis' => ['required', 'in:consent,contract,legal_obligation,legitimate_interest'],
            'decision' => ['required', 'in:granted,declined,withdrawn'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $record = ConsentRecord::query()->create([
            'user_id' => $user->id,
            'purpose' => $validated['purpose'],
            'legal_basis' => $validated['legalBasis'],
            'status' => $validated['decision'],
            'privacy_notice_version' => 'v1.0',
            'consented_at' => $validated['decision'] === 'granted' ? now() : null,
            'withdrawn_at' => $validated['decision'] === 'withdrawn' ? now() : null,
            'ip_address' => request()->ip(),
            'notes' => $validated['notes'] ?: null,
        ]);

        AuditLog::record(
            action: "consent_{$validated['decision']}",
            module: 'Consent Management',
            description: "{$user->name} recorded consent status '{$validated['decision']}' for '{$validated['purpose']}'.",
            user: $user,
            subject: $record,
            metadata: ['legal_basis' => $validated['legalBasis'], 'status' => $validated['decision']],
        );

        $this->notes = '';
        unset($this->consentRecords);
    }

    public function withdrawConsent(int $recordId): void
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $original = ConsentRecord::query()->findOrFail($recordId);
        abort_unless($original->user_id === $user->id, 403);

        $withdrawal = ConsentRecord::query()->create([
            'user_id' => $user->id,
            'purpose' => $original->purpose,
            'legal_basis' => $original->legal_basis,
            'status' => 'withdrawn',
            'privacy_notice_version' => $original->privacy_notice_version,
            'consented_at' => $original->consented_at,
            'withdrawn_at' => now(),
            'ip_address' => request()->ip(),
            'notes' => 'Consent withdrawn by data subject.',
        ]);

        AuditLog::record(
            action: 'consent_withdrawn',
            module: 'Consent Management',
            description: "{$user->name} withdrew consent for '{$original->purpose}'.",
            user: $user,
            subject: $withdrawal,
        );

        unset($this->consentRecords);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Usercentrics-inspired Privacy Settings Card -->
    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 p-6 dark:border-zinc-800">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <flux:heading size="xl">{{ __('Privacy Settings & Consent Center') }}</flux:heading>
                    <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        {{ __('Manage how EthicsGuard processes your personal information under the Philippine Data Privacy Act (RA 10173).') }}
                    </flux:text>
                </div>
                <flux:badge color="emerald" size="sm">{{ __('Notice v1.0') }}</flux:badge>
            </div>

            <!-- Tabs -->
            <div class="mt-5 flex gap-6 border-b border-zinc-200 dark:border-zinc-800">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'services')"
                    class="border-b-2 pb-2.5 text-sm font-medium transition-colors {{ $activeTab === 'services' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-zinc-500 hover:text-zinc-800 dark:text-zinc-400' }}"
                >
                    {{ __('Services & Purposes') }}
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'notice')"
                    class="border-b-2 pb-2.5 text-sm font-medium transition-colors {{ $activeTab === 'notice' ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400' : 'border-transparent text-zinc-500 hover:text-zinc-800 dark:text-zinc-400' }}"
                >
                    {{ __('Privacy Policy & Custom Form') }}
                </button>
            </div>
        </div>

        @if ($activeTab === 'services')
            <div class="divide-y divide-zinc-200 p-6 dark:divide-zinc-800">
                @foreach ($this->consentCatalog as $item)
                    <div class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $item['purpose'] }}</span>
                                <flux:badge color="zinc" size="sm" variant="outline">{{ $item['category'] }}</flux:badge>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item['description'] }}</p>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2">
                            <flux:button
                                wire:click="quickConsent('{{ $item['purpose'] }}', '{{ $item['legal_basis'] }}', 'granted')"
                                size="sm"
                                variant="primary"
                            >
                                {{ __('Accept') }}
                            </flux:button>
                            <flux:button
                                wire:click="quickConsent('{{ $item['purpose'] }}', '{{ $item['legal_basis'] }}', 'withdrawn')"
                                size="sm"
                                variant="outline"
                            >
                                {{ __('Withdraw') }}
                            </flux:button>
                            <flux:button
                                wire:click="quickConsent('{{ $item['purpose'] }}', '{{ $item['legal_basis'] }}', 'declined')"
                                size="sm"
                                variant="ghost"
                            >
                                {{ __('Deny') }}
                            </flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 p-6 lg:grid-cols-2">
                <div class="space-y-3 rounded-lg border border-zinc-200 bg-zinc-50 p-4 text-sm text-zinc-700 dark:border-zinc-800 dark:bg-zinc-800/50 dark:text-zinc-300">
                    <flux:heading size="md">{{ __('RA 10173 Privacy Notice') }}</flux:heading>
                    <p><strong>{{ __('Transparency:') }}</strong> {{ __('We collect only data necessary for academic governance, consent tracking, and security auditing.') }}</p>
                    <p><strong>{{ __('Your Rights:') }}</strong> {{ __('You may access, correct, or withdraw consent at any time. Every choice is appended to an immutable history log.') }}</p>
                </div>

                <form wire:submit="submitConsent" class="flex flex-col gap-4">
                    <flux:select wire:model="purpose" :label="__('Processing Purpose')">
                        @foreach ($this->consentCatalog as $item)
                            <flux:select.option :value="$item['purpose']">{{ $item['purpose'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <flux:select wire:model="legalBasis" :label="__('Legal Basis')">
                            <flux:select.option value="consent">{{ __('Consent (Sec. 12a)') }}</flux:select.option>
                            <flux:select.option value="contract">{{ __('Contractual Necessity (Sec. 12b)') }}</flux:select.option>
                            <flux:select.option value="legal_obligation">{{ __('Legal Obligation (Sec. 12c)') }}</flux:select.option>
                            <flux:select.option value="legitimate_interest">{{ __('Legitimate Interest (Sec. 12f)') }}</flux:select.option>
                        </flux:select>

                        <flux:select wire:model="decision" :label="__('Consent Decision')">
                            <flux:select.option value="granted">{{ __('Grant Consent') }}</flux:select.option>
                            <flux:select.option value="declined">{{ __('Decline Consent') }}</flux:select.option>
                            <flux:select.option value="withdrawn">{{ __('Withdraw Consent') }}</flux:select.option>
                        </flux:select>
                    </div>

                    <flux:textarea wire:model="notes" :label="__('Notes (Optional)')" rows="2" placeholder="Reason or context..." />

                    <flux:button type="submit" variant="primary">{{ __('Record Consent Choice') }}</flux:button>
                </form>
            </div>
        @endif
    </div>

    <!-- Immutable Consent History Table -->
    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <flux:heading size="lg">
                    {{ $this->canViewAll ? __('All Consent History Records') : __('Your Consent History') }}
                </flux:heading>
                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ $this->canViewAll ? __('DPO / Admin compliance view across all users') : __('Showing only your personal consent records') }}
                </flux:text>
            </div>

            <flux:select wire:model.live="statusFilter" class="sm:w-44">
                <flux:select.option value="">{{ __('All Statuses') }}</flux:select.option>
                <flux:select.option value="granted">{{ __('Granted') }}</flux:select.option>
                <flux:select.option value="declined">{{ __('Declined') }}</flux:select.option>
                <flux:select.option value="withdrawn">{{ __('Withdrawn') }}</flux:select.option>
            </flux:select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Status') }}</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Purpose') }}</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('User') }}</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Legal Basis') }}</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Recorded') }}</th>
                        <th class="px-3 py-2.5 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->consentRecords as $record)
                        <tr wire:key="consent-{{ $record->id }}">
                            <td class="whitespace-nowrap px-3 py-2.5">
                                @php($color = match($record->status) { 'granted' => 'emerald', 'withdrawn' => 'amber', default => 'red' })
                                <flux:badge :color="$color" size="sm">{{ ucfirst($record->status) }}</flux:badge>
                            </td>
                            <td class="px-3 py-2.5 font-medium text-zinc-900 dark:text-white">{{ $record->purpose }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-zinc-600 dark:text-zinc-300">{{ $record->user?->name }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-zinc-600 dark:text-zinc-300">{{ str_replace('_', ' ', ucfirst($record->legal_basis)) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-xs text-zinc-500">{{ $record->created_at?->format('M d, Y H:i') }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right">
                                @if ($record->user_id === auth()->id() && $record->status === 'granted')
                                    <flux:button wire:click="withdrawConsent({{ $record->id }})" size="xs" variant="outline">
                                        {{ __('Withdraw') }}
                                    </flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-zinc-500">{{ __('No consent records found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
