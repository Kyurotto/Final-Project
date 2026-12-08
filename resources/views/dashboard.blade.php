<x-layouts::app :title="__('Dashboard')">
    <livewire:pages::teams.pending-invitations-modal />

    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <livewire:ethics-guard-dashboard />
    </div>
</x-layouts::app>
