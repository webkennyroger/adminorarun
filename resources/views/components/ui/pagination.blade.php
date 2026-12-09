{{--
    Paginação numérica (com resumo "Mostrando 1 a 10 de 57"). Recebe o paginator.
    <x-ui.pagination :paginator="$rows" />   ·   compact: esconde o resumo
--}}
@props([
    'paginator' => null,
    'compact' => false,
])

@php
    $btn = 'tnum inline-flex h-8 min-w-8 items-center justify-center border px-2 text-xs transition-colors';
@endphp

@if ($paginator && $paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Paginação">
        @if (! $compact)
            <p class="text-xs text-(--text-muted)">
                Mostrando <span class="tnum text-(--text-secondary)">{{ $paginator->firstItem() }}</span> a <span class="tnum text-(--text-secondary)">{{ $paginator->lastItem() }}</span> de <span class="tnum text-(--text-secondary)">{{ $paginator->total() }}</span>
            </p>
        @endif

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="{{ $btn }} cursor-not-allowed border-transparent text-(--text-muted) opacity-50" aria-disabled="true"><x-ui.icon name="chevron-left" class="size-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="{{ $btn }} border-transparent text-(--text-secondary) hover:border-(--border-color) hover:bg-(--bg-hover)" aria-label="Página anterior"><x-ui.icon name="chevron-left" class="size-4" /></a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="{{ $btn }} border-(--accent-gold-edge) bg-[color-mix(in_srgb,var(--accent-gold)_18%,transparent)] font-semibold text-(--text-primary)" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" class="{{ $btn }} border-transparent text-(--text-secondary) hover:border-(--border-color) hover:bg-(--bg-hover)">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="{{ $btn }} border-transparent text-(--text-secondary) hover:border-(--border-color) hover:bg-(--bg-hover)" aria-label="Próxima página"><x-ui.icon name="chevron-right" class="size-4" /></a>
            @else
                <span class="{{ $btn }} cursor-not-allowed border-transparent text-(--text-muted) opacity-50" aria-disabled="true"><x-ui.icon name="chevron-right" class="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
