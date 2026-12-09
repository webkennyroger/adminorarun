// Gráfico de crescimento do painel (livewire/dashboard/charts/user-growth-chart.blade.php):
// <div x-data="growthChart({ labels, users, activities })">. Lê as cores dos tokens CSS e se redesenha quando o
// tema claro/escuro muda (classe "dark" no <html>).
window.growthChart = (data) => ({
    chart: null,
    observer: null,

    palette() {
        const css = getComputedStyle(document.documentElement);
        const v = (name) => css.getPropertyValue(name).trim();

        return { blue: v('--accent-blue'), gold: v('--accent-gold'), line: v('--border-color'), muted: v('--text-muted') };
    },

    options() {
        const c = this.palette();
        const font = 'JetBrains Mono Variable, monospace';
        const axis = { style: { colors: c.muted, fontSize: '11px', fontFamily: font } };
        const whole = (n) => Math.round(n);

        return {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: font, background: 'transparent', animations: { speed: 300 } },
            series: [{ name: 'Novos usuários', data: data.users }, { name: 'Atividades', data: data.activities }],
            colors: [c.blue, c.gold],
            plotOptions: { bar: { borderRadius: 0, columnWidth: '60%' } },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            xaxis: { categories: data.labels, labels: { ...axis, rotate: 0, hideOverlappingLabels: true }, axisBorder: { color: c.line }, axisTicks: { show: false } },
            yaxis: [
                { min: 0, labels: { ...axis, style: { ...axis.style, colors: c.blue }, formatter: whole } },
                { min: 0, opposite: true, labels: { ...axis, style: { ...axis.style, colors: c.gold }, formatter: whole } },
            ],
            grid: { borderColor: c.line, strokeDashArray: 3 },
            legend: { position: 'bottom', horizontalAlign: 'left', fontFamily: font, fontSize: '11px', labels: { colors: c.muted }, markers: { size: 5, shape: 'square', strokeWidth: 0 }, itemMargin: { horizontal: 12 } },
            tooltip: { theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light', shared: true, intersect: false },
            states: { hover: { filter: { type: 'none' } } },
        };
    },

    init() {
        this.$nextTick(() => {
            if (typeof ApexCharts === 'undefined' || ! this.$refs.chart) return;

            this.chart = new ApexCharts(this.$refs.chart, this.options());
            this.chart.render();

            this.observer = new MutationObserver(() => this.chart?.updateOptions(this.options(), false, false));
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        });
    },

    destroy() {
        this.observer?.disconnect();
        this.chart?.destroy();
    },
});
