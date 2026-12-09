<x-layouts.app>
    <div class="p-4 mx-auto max-w-(--breakpoint-2xl) md:p-6">
        <x-common.page-breadcrumb title="Dashboard" :links="[['label' => 'Dashboard', 'url' => null]]" />

        <livewire:dashboard.overview />
    </div>
</x-layouts.app>
