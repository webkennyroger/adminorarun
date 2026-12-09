{{--
    Painel de status do topo das listas (o "STATUS DO SISTEMA" da referência): título e, opcionalmente, um ponto de
    estado com texto à esquerda; depois 3 a 4 números em azul mono, cada um com rótulo em caixa alta. Com "action"
    o número vira botão (ex.: filtrar a lista).

    <x-admin.stat-tiles title="Status do sistema" status="ok" status-label="Pronto" note="Tudo normal" :tiles="[
        ['label' => 'Usuários', 'value' => 1284],
        ['label' => 'Desafios', 'value' => 12, 'sub' => 'ativos agora', 'action' => 'setFilter(\'active\')'],
        ['label' => 'Receita', 'value' => 125000, 'kind' => 'money'],
    ]" />

    tiles: lista de ['label', 'value' (int sobe de 0; texto sai pronto), 'sub'? (dica), 'kind'? int|money, 'action'? (expressão wire:click)]
    title · status: ok | warn | bad | idle (ponto de estado) · status-label · note · cols: classes de grid opcionais
--}}
@props(['tiles' => [], 'title' => null, 'status' => null, 'statusLabel' => null, 'note' => null, 'cols' => null])

@php
    $count = count($tiles);
    $cols ??= match (true) {
        $count <= 2 => 'grid-cols-2',
        $count === 3 => 'grid-cols-3',
        default => 'grid-cols-2 sm:grid-cols-4',
    };
    $hasLead = $title || $status || $note;
@endphp

<div {{ $attributes->merge(['class' => 'chamfer-alt']) }}>
    <div class="flex flex-col lg:flex-row lg:items-stretch">
        @if ($hasLead)
            <div class="flex shrink-0 flex-col justify-center gap-1.5 px-5 py-4 lg:w-60 lg:border-r lg:border-(--border-color)">
                @if ($title)
                    <p class="label-caps text-(--text-primary)">{{ $title }}</p>
                @endif
                @if ($status)
                    <p class="label-caps flex items-center gap-2 !text-[10px] text-(--accent-blue)">
                        <span class="status-dot" data-state="{{ $status }}" aria-hidden="true"></span>{{ $statusLabel ?? 'Pronto' }}
                    </p>
                @endif
                @if ($note)
                    <p class="text-[11px] leading-snug text-(--text-muted)">{{ $note }}</p>
                @endif
            </div>
        @endif

        <div class="grid min-w-0 flex-1 {{ $cols }} {{ $hasLead ? 'border-t border-(--border-color) lg:border-t-0' : '' }}">
            @foreach ($tiles as $i => $tile)
                @php
                    $animated = is_int($tile['value'] ?? null);
                    $tag = isset($tile['action']) ? 'button' : 'div';
                @endphp
                <{{ $tag }} @if ($tag === 'button') type="button" wire:click="{{ $tile['action'] }}" @endif
                    @if (! empty($tile['sub'])) title="{{ $tile['label'] }}: {{ $tile['sub'] }}" @endif
                    class="min-w-0 px-5 py-4 text-left {{ $i > 0 ? 'border-l border-(--border-color)' : '' }} {{ $tag === 'button' ? 'transition-colors hover:bg-(--bg-hover)' : '' }}">
                    <span class="label-caps block truncate !text-[10px] text-(--text-muted)">{{ $tile['label'] }}</span>
                    <span class="num mt-1 block truncate text-[1.375rem] leading-tight text-(--accent-blue)">@if ($animated)<x-admin.count :to="$tile['value']" :kind="$tile['kind'] ?? 'int'" />@else{{ $tile['value'] }}@endif</span>
                    @if (! empty($tile['sub']))
                        <span class="mt-0.5 block truncate text-[11px] text-(--text-muted)">{{ $tile['sub'] }}</span>
                    @endif
                </{{ $tag }}>
            @endforeach
        </div>
    </div>
</div>
