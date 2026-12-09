<x-layouts.app title="Painel">
    <x-admin.page-header title="Painel" />

    <div class="space-y-6">
        <livewire:dashboard.stats.stats />

        <livewire:dashboard.user-growth-chart />

        <livewire:dashboard.recent />
    </div>
</x-layouts.app>
