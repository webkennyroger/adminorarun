@php
    $periodLabel = ['monthly' => 'mês', 'quarterly' => 'trimestre', 'yearly' => 'ano'][$period];
    $axisLabel = ['monthly' => 'Últimos 12 dias', 'quarterly' => 'Últimas 12 semanas', 'yearly' => 'Últimos 12 meses'][$period];
    $series = [
        ['label' => 'Novos usuários', 'total' => $currentPeriodUsers, 'growth' => $usersGrowthPercentage, 'color' => 'var(--accent-blue)'],
        ['label' => 'Atividades', 'total' => $currentPeriodActivities, 'growth' => $activitiesGrowthPercentage, 'color' => 'var(--accent-gold)'],
    ];
@endphp

<x-ui.card :padding="false" title="Crescimento" class="min-w-0">
    <x-slot:header>
        <x-admin.filter-tabs action="setPeriod" :active="$period" :tabs="['monthly' => 'Mensal', 'quarterly' => 'Trimestral', 'yearly' => 'Anual']" class="!gap-x-5 !pb-0 [&>button]:!pb-0" />
    </x-slot:header>

    <div class="grid grid-cols-2">
        @foreach ($series as $s)
            <div class="px-5 py-4 {{ $loop->first ? '' : 'border-l border-(--border-color)' }}">
                <p class="label-caps flex items-center gap-2 !text-[10px] text-(--text-muted)">
                    <span class="size-2 shrink-0" style="background-color: {{ $s['color'] }};" aria-hidden="true"></span>
                    <span class="truncate">{{ $s['label'] }} no {{ $periodLabel }}</span>
                </p>
                <p class="mt-1.5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="font-display text-[2rem] leading-none tnum text-(--text-primary)">{{ number_format($s['total'], 0, ',', '.') }}</span>
                    <x-ui.badge :variant="$s['growth'] >= 0 ? 'success' : 'danger'" size="sm">{{ $s['growth'] >= 0 ? '+' : '' }}{{ number_format($s['growth'], 1, ',', '.') }}%</x-ui.badge>
                </p>
            </div>
        @endforeach
    </div>

    <div class="hairline-t px-3 pb-4 pt-3 sm:px-5"
        wire:key="growth-{{ $period }}"
        x-data="growthChart(@js(['labels' => $chartLabels, 'users' => $usersChartValues, 'activities' => $activitiesChartValues]))">
        <p class="label-caps mb-1 px-2 !text-[10px] text-(--text-muted)">{{ $axisLabel }}</p>
        <div x-ref="chart" class="min-h-[260px]" role="img" aria-label="Gráfico de novos usuários e atividades. {{ $axisLabel }}."></div>
    </div>
</x-ui.card>
