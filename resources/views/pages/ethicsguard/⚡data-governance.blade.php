<?php

use App\Enums\SystemPermission;
use App\Models\AuditLog;
use App\Models\DataRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Data Governance')] class extends Component {
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $dataCategory = 'Personal Information';

    public string $classification = 'confidential';

    public string $legalBasis = 'contract';

    public string $purpose = '';

    public string $responsibleDepartment = '';

    public string $retentionPeriod = '5 years';

    public string $classificationFilter = '';

    public string $search = '';

    #[Computed]
    public function canManage(): bool
    {
        return Auth::user()?->hasPermission(SystemPermission::ManageDataGovernance) ?? false;
    }

    /**
     * @return Collection<int, DataRecord>
     */
    #[Computed]
    public function records(): Collection
    {
        return DataRecord::query()
            ->with('owner')
            ->when($this->classificationFilter !== '', fn ($query) => $query->where('classification', $this->classificationFilter))
            ->when($this->search !== '', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->where('title', 'like', "%{$this->search}%")
                        ->orWhere('responsible_department', 'like', "%{$this->search}%")
                        ->orWhere('data_category', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->get();
    }

    public function startCreate(): void
    {
        $this->editingId = null;
        $this->reset(['title', 'purpose', 'responsibleDepartment']);
        $this->dataCategory = 'Personal Information';
        $this->classification = 'confidential';
        $this->legalBasis = 'contract';
        $this->retentionPeriod = '5 years';
        $this->showForm = true;
    }

    public function startEdit(int $recordId): void
    {
        abort_unless($this->canManage, 403);

        $record = DataRecord::query()->findOrFail($recordId);

        $this->editingId = $record->id;
        $this->title = $record->title;
        $this->dataCategory = $record->data_category;
        $this->classification = $record->classification;
        $this->legalBasis = $record->legal_basis;
        $this->purpose = $record->purpose;
        $this->responsibleDepartment = $record->responsible_department;
        $this->retentionPeriod = $record->retention_period;
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->editingId = null;
        $this->showForm = false;
    }

    public function createRecord(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ManageDataGovernance), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'dataCategory' => ['required', 'string', 'max:120'],
            'classification' => ['required', 'in:public,internal,confidential,sensitive_personal'],
            'legalBasis' => ['required', 'in:consent,contract,legal_obligation,legitimate_interest'],
            'purpose' => ['required', 'string', 'max:1000'],
            'responsibleDepartment' => ['required', 'string', 'max:150'],
            'retentionPeriod' => ['required', 'string', 'max:100'],
        ]);

        if ($this->editingId) {
            $record = DataRecord::query()->findOrFail($this->editingId);
            $record->update([
                'title' => $validated['title'],
                'data_category' => $validated['dataCategory'],
                'classification' => $validated['classification'],
                'legal_basis' => $validated['legalBasis'],
                'purpose' => $validated['purpose'],
                'responsible_department' => $validated['responsibleDepartment'],
                'retention_period' => $validated['retentionPeriod'],
            ]);

            AuditLog::record(
                action: 'data_record_updated',
                module: 'Data Governance',
                description: "Updated governed data record '{$record->title}' ({$record->classification}).",
                user: $user,
                subject: $record,
            );
        } else {
            $record = DataRecord::query()->create([
                'title' => $validated['title'],
                'data_category' => $validated['dataCategory'],
                'classification' => $validated['classification'],
                'legal_basis' => $validated['legalBasis'],
                'purpose' => $validated['purpose'],
                'responsible_department' => $validated['responsibleDepartment'],
                'retention_period' => $validated['retentionPeriod'],
                'owner_id' => $user->id,
                'status' => 'active',
            ]);

            AuditLog::record(
                action: 'data_record_created',
                module: 'Data Governance',
                description: "Added governed data record '{$record->title}' ({$record->classification}).",
                user: $user,
                subject: $record,
            );
        }

        $this->editingId = null;
        $this->showForm = false;
        $this->reset(['title', 'purpose', 'responsibleDepartment']);
        unset($this->records);
    }

    public function deleteRecord(int $recordId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission(SystemPermission::ManageDataGovernance), 403);

        $record = DataRecord::query()->findOrFail($recordId);
        $title = $record->title;
        $record->delete();

        AuditLog::record(
            action: 'data_record_deleted',
            module: 'Data Governance',
            description: "Deleted governed data record '{$title}'.",
            user: $user,
        );

        unset($this->records);
    }
}; ?>

<div class="flex flex-col gap-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl">{{ __('Data Governance') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Classify personal and institutional datasets, document legal basis, ownership, and retention periods.') }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <flux:badge color="purple" size="sm">{{ __('Governance Registry') }}</flux:badge>
            @if ($this->canManage)
                <flux:button wire:click="startCreate" size="sm" variant="primary" icon="plus">
                    {{ __('Add Data Record') }}
                </flux:button>
            @endif
        </div>
    </div>

    <!-- Create / Edit Form Panel -->
    @if ($this->canManage && $showForm)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">
                    {{ $editingId ? __('Edit Governed Data Record') : __('Register Data Asset') }}
                </flux:heading>
                <flux:button wire:click="cancelForm" size="xs" variant="ghost">{{ __('Cancel') }}</flux:button>
            </div>

            <form wire:submit="createRecord" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <flux:input wire:model="title" :label="__('Dataset Title')" placeholder="e.g., Faculty Payroll Registry" required />
                <flux:input wire:model="dataCategory" :label="__('Data Category')" required />

                <flux:select wire:model="classification" :label="__('Classification')">
                    <flux:select.option value="public">{{ __('Public') }}</flux:select.option>
                    <flux:select.option value="internal">{{ __('Internal') }}</flux:select.option>
                    <flux:select.option value="confidential">{{ __('Confidential') }}</flux:select.option>
                    <flux:select.option value="sensitive_personal">{{ __('Sensitive Personal Information') }}</flux:select.option>
                </flux:select>

                <flux:select wire:model="legalBasis" :label="__('Legal Basis')">
                    <flux:select.option value="consent">{{ __('Consent') }}</flux:select.option>
                    <flux:select.option value="contract">{{ __('Contract') }}</flux:select.option>
                    <flux:select.option value="legal_obligation">{{ __('Legal Obligation') }}</flux:select.option>
                    <flux:select.option value="legitimate_interest">{{ __('Legitimate Interest') }}</flux:select.option>
                </flux:select>

                <flux:input wire:model="responsibleDepartment" :label="__('Responsible Department')" placeholder="e.g., Human Resources" required />
                <flux:input wire:model="retentionPeriod" :label="__('Retention Period')" placeholder="e.g., 5 years" required />

                <div class="sm:col-span-2 lg:col-span-3">
                    <flux:textarea wire:model="purpose" :label="__('Purpose of Processing')" rows="2" required />
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex justify-end gap-2">
                    <flux:button type="button" wire:click="cancelForm" variant="outline">{{ __('Cancel') }}</flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ $editingId ? __('Save Changes') : __('Add Governed Record') }}
                    </flux:button>
                </div>
            </form>
        </div>
    @endif

    <!-- Themis-style Structured Governance Table -->
    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-3 border-b border-zinc-200 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
            <flux:heading size="lg">{{ __('Governed Data Records') }}</flux:heading>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search datasets, departments, or categories..."
                    icon="magnifying-glass"
                    class="sm:w-72"
                />
                <flux:select wire:model.live="classificationFilter" class="sm:w-52">
                <flux:select.option value="">{{ __('All Classifications') }}</flux:select.option>
                <flux:select.option value="public">{{ __('Public') }}</flux:select.option>
                <flux:select.option value="internal">{{ __('Internal') }}</flux:select.option>
                <flux:select.option value="confidential">{{ __('Confidential') }}</flux:select.option>
                <flux:select.option value="sensitive_personal">{{ __('Sensitive Personal') }}</flux:select.option>
            </flux:select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                <thead class="bg-zinc-50 dark:bg-zinc-800/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Dataset & Purpose') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Classification') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Legal Basis') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Department Owner') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Retention') }}</th>
                        @if ($this->canManage)
                            <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->records as $record)
                        <tr wire:key="data-record-{{ $record->id }}" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $record->title }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $record->data_category }} — {{ Str::limit($record->purpose, 90) }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @php($classColor = match($record->classification) { 'sensitive_personal' => 'red', 'confidential' => 'amber', 'internal' => 'blue', default => 'zinc' })
                                <flux:badge :color="$classColor" size="sm">{{ str_replace('_', ' ', ucfirst($record->classification)) }}</flux:badge>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                {{ str_replace('_', ' ', ucfirst($record->legal_basis)) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-zinc-900 dark:text-white">{{ $record->responsible_department }}</div>
                                <div class="text-xs text-zinc-500">{{ $record->owner?->name ?? __('Unassigned') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-zinc-600 dark:text-zinc-300">
                                {{ $record->retention_period }}
                            </td>
                            @if ($this->canManage)
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <flux:button wire:click="startEdit({{ $record->id }})" size="xs" variant="outline">
                                            {{ __('Edit') }}
                                        </flux:button>
                                        <flux:button
                                            wire:click="deleteRecord({{ $record->id }})"
                                            wire:confirm="Delete this governed data record?"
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
                                {{ __('No governed data records found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
