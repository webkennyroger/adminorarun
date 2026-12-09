{{--
    Cartão de métrica do painel: número grande (Chakra Petch itálico, sobe de 0), variação, gráfico de área suave com
    um valor por dia (cursor mostra o valor do dia ao passar o mouse) e rodapé com média, pico e total.

    <x-admin.metric-card label="Usuários" :count="14" :values="[0, 1, 3]" kind="int" :changePercent="12.5" period="7 dias" hint="3 novos esta semana" />

    label · count (total grande; centavos se kind="money") · values: um valor por dia, do mais antigo para hoje
    kind: int | money · changePercent (variação %, opcional) · period (texto ao lado da variação) · hint (linha curta)
    color: cor CSS da série (padrão azul) · compact: versão baixa · split: [['label','value','color']] barra de partes
    icon: aceito por compatibilidade, não é desenhado · index/unit: legado
--}}
@props([
    'label',
    'count' => 0,
    'kind' => 'int',
    'values' => [],
    'changePercent' => null,
    'period' => '',
    'icon' => null,
    'color' => 'var(--accent-blue)',
    'hint' => null,
    'split' => [],
    'index' => 0,
    'unit' => '',
    'compact' => false,
])

@php
    $n = count($values);
    $fmt = fn (float $v) => $kind === 'money' ? 'R$ '.number_format($v, 2, ',', '.') : number_format($v, $v == floor($v) ? 0 : 1, ',', '.');
    $labels = $n > 0 ? collect(range($n - 1, 0))->map(fn ($i) => now()->subDays($i)->format('d/m'))->all() : [];
    $max = max($values ?: [0]);
    $min = min($values ?: [0]);
    $range = max($max - $min, 0.0001);
    $xs = $ys = [];
    foreach ($values as $i => $v) {
        $xs[] = $n > 1 ? round($i / ($n - 1) * 100, 2) : 50;
        $ys[] = $max == $min ? 70 : round(88 - (($v - $min) / $range) * 70, 2);
    }
    // curva suave (Catmull-Rom para Bézier)
    $path = '';
    if ($n > 1) {
        $path = 'M'.$xs[0].','.$ys[0];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = [$xs[max($i - 1, 0)], $ys[max($i - 1, 0)]];
            $p1 = [$xs[$i], $ys[$i]];
            $p2 = [$xs[$i + 1], $ys[$i + 1]];
            $p3 = [$xs[min($i + 2, $n - 1)], $ys[min($i + 2, $n - 1)]];
            $c1 = [round($p1[0] + ($p2[0] - $p0[0]) / 6, 2), round($p1[1] + ($p2[1] - $p0[1]) / 6, 2)];
            $c2 = [round($p2[0] - ($p3[0] - $p1[0]) / 6, 2), round($p2[1] - ($p3[1] - $p1[1]) / 6, 2)];
            $path .= ' C'.$c1[0].','.$c1[1].' '.$c2[0].','.$c2[1].' '.$p2[0].','.$p2[1];
        }
    }
    $area = $path ? $path.' L100,100 L0,100 Z' : '';
    $total = array_sum($values);
    $avg = $n ? $total / $n : 0;
    $peakAt = $n ? array_search($max, $values, true) : null;
    $up = ($changePercent ?? 0) >= 0;
    $trend = $up ? 'var(--c-success-ink)' : 'var(--c-danger-ink)';
    $uid = 'mc'.substr(md5($label.$index), 0, 6);
    $payload = ['xs' => $xs, 'ys' => $ys, 'labels' => $labels, 'texts' => array_map(fn ($v) => $fmt((float) $v), $values)];
@endphp

<div {{ $attributes->merge(['class' => 'chamfer relative flex flex-col '.($compact ? 'p-4' : 'p-5')]) }}>
    <p class="label-caps truncate !text-[10px] text-(--text-muted)">{{ $label }}</p>
    <p class="font-display {{ $compact ? 'mt-1.5 text-3xl' : 'mt-2 text-[2.5rem]' }} truncate leading-none tnum text-(--text-primary)"><x-admin.count :to="$count" :kind="$kind" /></p>

    @if ($changePercent !== null || $period)
        <div class="mt-2.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
            @if ($changePercent !== null)
                <span class="num inline-flex items-center gap-1 font-semibold" style="color: {{ $trend }};">
                    <x-ui.icon :name="$up ? 'arrow-trending-up' : 'arrow-trending-down'" class="size-3.5" />{{ number_format(abs($changePercent), 1, ',', '.') }}%
                </span>
            @endif
            @if ($period)<span class="text-(--text-muted)">{{ $period }}</span>@endif
        </div>
    @endif
    @if ($hint)<p class="mt-1 truncate text-xs text-(--text-secondary)">{{ $hint }}</p>@endif

    @if ($split)
        @php $splitTotal = max(1, array_sum(array_column($split, 'value'))); @endphp
        <div class="mt-3">
            <div class="flex h-2 gap-0.5 overflow-hidden">
                @foreach ($split as $part)
                    <span class="block h-full" style="width: {{ round($part['value'] / $splitTotal * 100) }}%; background-color: {{ $part['color'] }};" title="{{ $part['label'] }}: {{ $part['value'] }}"></span>
                @endforeach
            </div>
            <div class="mt-1.5 flex flex-wrap gap-x-3 text-[11px] text-(--text-muted)">
                @foreach ($split as $part)
                    <span class="flex items-center gap-1"><span class="size-1.5" style="background-color: {{ $part['color'] }};"></span>{{ $part['label'] }} <strong class="tnum text-(--text-secondary)">{{ $part['value'] }}</strong></span>
                @endforeach
            </div>
        </div>
    @endif

    @if ($n > 1 && (array_sum($values) > 0 || $compact))
        <div class="relative {{ $compact ? 'mt-3 h-14' : 'mt-4 h-24' }} select-none"
            x-data="{ d: @js($payload), i: null, move(e) { const r = this.$el.getBoundingClientRect(); this.i = Math.max(0, Math.min(this.d.xs.length - 1, Math.round((e.clientX - r.left) / r.width * (this.d.xs.length - 1)))); } }"
            @mousemove="move($event)" @mouseleave="i = null">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                <defs>
                    <linearGradient id="g-{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="{{ $color }}" stop-opacity=".22" />
                        <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0" />
                    </linearGradient>
                </defs>
                @foreach ([25, 50, 75] as $g)
                    <line x1="0" x2="100" y1="{{ $g }}" y2="{{ $g }}" stroke="var(--border-color)" stroke-width="1" stroke-dasharray="3 4" vector-effect="non-scaling-stroke" />
                @endforeach
                <path d="{{ $area }}" fill="url(#g-{{ $uid }})" />
                <path d="{{ $path }}" fill="none" stroke="{{ $color }}" stroke-width="2" stroke-linecap="square" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
            </svg>

            <template x-if="i !== null">
                <div class="pointer-events-none absolute inset-0">
                    <span class="absolute bottom-0 top-0 w-px" :style="`left: ${d.xs[i]}%; background-color: {{ $color }}; opacity: .5;`"></span>
                    <span class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2" :style="`left: ${d.xs[i]}%; top: ${d.ys[i]}%; background-color: {{ $color }}; box-shadow: 0 0 0 3px var(--bg-panel);`"></span>
                    <span class="num absolute -top-7 z-10 -translate-x-1/2 whitespace-nowrap border border-(--border-strong) bg-(--bg-panel) px-2 py-1 text-[11px] text-(--text-primary)"
                        :style="`left: ${Math.min(Math.max(d.xs[i], 14), 86)}%;`">
                        <span class="text-(--text-muted)" x-text="d.labels[i]"></span> · <span x-text="d.texts[i]"></span>
                    </span>
                </div>
            </template>
        </div>
        @unless ($compact)
            <div class="mt-1 flex justify-between text-[10px] text-(--text-muted)"><span>{{ $labels[0] }}</span><span>{{ $labels[$n - 1] }}</span></div>
        @endunless

        <dl class="{{ $compact ? 'mt-2 flex items-baseline justify-between gap-2 pt-2' : 'mt-3 grid grid-cols-3 gap-2 pt-3 text-center' }} hairline-t">
            <div><dt class="label-caps !text-[9px] text-(--text-muted)">Média/dia</dt><dd class="num text-sm text-(--accent-blue)">{{ $fmt($avg) }}</dd></div>
            <div><dt class="label-caps !text-[9px] text-(--text-muted)">Pico</dt><dd class="num text-sm text-(--accent-blue)">{{ $fmt((float) $max) }}<span class="{{ $compact ? 'ml-1 inline' : 'block' }} text-[10px] font-normal text-(--text-muted)">{{ $peakAt !== null && $max > 0 ? $labels[$peakAt] : '—' }}</span></dd></div>
            <div><dt class="label-caps !text-[9px] text-(--text-muted)">{{ $n }} dias</dt><dd class="num text-sm text-(--accent-blue)">{{ $fmt((float) $total) }}</dd></div>
        </dl>
    @elseif ($n > 1 && ! $compact)
        <p class="mt-4 py-6 text-center text-xs text-(--text-muted)">Sem dados no período.</p>
    @endif
</div>
