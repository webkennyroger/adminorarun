<div>
    @if ($unavailable)
        <x-ui.alert variant="warning" title="Banco do app indisponível">
            Não foi possível consultar o Supabase agora, então os números do dashboard não estão disponíveis.
            Verifique a conexão e recarregue a página.
        </x-ui.alert>
    @else
        @php
            $cards = [
                ['label' => 'Usuários do app', 'key' => 'users'],
                ['label' => 'Ativos nos últimos 7 dias', 'key' => 'active_7d'],
                ['label' => 'Novos cadastros (7 dias)', 'key' => 'new_7d'],
                ['label' => 'Novos cadastros (30 dias)', 'key' => 'new_30d'],
                ['label' => 'Atividades', 'key' => 'activities'],
                ['label' => 'Posts', 'key' => 'posts'],
                ['label' => 'Clubes', 'key' => 'clubs'],
                ['label' => 'Denúncias abertas', 'key' => 'open_reports'],
            ];
        @endphp

        <div class="grid grid-cols-2 gap-4 md:gap-6 xl:grid-cols-4">
            @foreach ($cards as $card)
                <x-ui.card wire:key="stat-{{ $card['key'] }}">
                    <x-ui.text size="sm" variant="muted">{{ $card['label'] }}</x-ui.text>
                    <p class="mt-2 text-3xl font-bold" style="color: var(--text-primary);">
                        {{ number_format($stats[$card['key']], 0, ',', '.') }}
                    </p>
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card class="mt-4 md:mt-6">
            <x-ui.heading size="md">Novos cadastros nos últimos 30 dias</x-ui.heading>

            <div class="max-w-full mt-4 overflow-x-auto custom-scrollbar" wire:ignore x-data="{
                chart: null,
                initChart() {
                    if (typeof ApexCharts === 'undefined') {
                        return;
                    }

                    if (this.chart) {
                        this.chart.destroy();
                    }

                    this.chart = new ApexCharts(this.$refs.chart, {
                        series: [{ name: 'Cadastros', data: @js($chartValues) }],
                        chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
                        plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
                        colors: ['#16b83e'],
                        dataLabels: { enabled: false },
                        xaxis: {
                            categories: @js($chartLabels),
                            tickAmount: 10,
                            labels: { rotate: 0, style: { colors: '#9ca3af', fontSize: '12px' } },
                        },
                        yaxis: { labels: { style: { colors: '#9ca3af' }, formatter: (value) => Math.round(value) }, forceNiceScale: true },
                        grid: { borderColor: '#e5e7eb', strokeDashArray: 3 },
                        tooltip: { y: { formatter: (value) => value + (value === 1 ? ' cadastro' : ' cadastros') } },
                    });
                    this.chart.render();
                },
            }" x-init="$nextTick(() => initChart())">
                <div x-ref="chart" class="min-w-[650px] xl:min-w-full" style="min-height: 265px;"></div>
            </div>
        </x-ui.card>
    @endif
</div>
