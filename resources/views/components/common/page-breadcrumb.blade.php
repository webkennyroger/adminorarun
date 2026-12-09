{{--
    Compatibilidade: as telas ainda não migradas chamam x-common.page-breadcrumb. Ele agora desenha o cabeçalho padrão
    (x-admin.page-header) com o mesmo título e a trilha; telas novas devem usar x-admin.page-header direto.
    title / pageTitle · links: lista de ['label', 'url'?]
--}}
@props([
    'title' => null,
    'pageTitle' => null,
    'links' => [],
])

@php
    $displayTitle = $title ?? $pageTitle ?? 'Página';

    $crumbs = ! empty($links)
        ? collect($links)->map(fn ($l) => ['label' => $l['label'], 'href' => $l['url'] ?? ($l['href'] ?? null)])->all()
        : [['label' => 'Painel', 'href' => url('/dashboard')], ['label' => $displayTitle]];
@endphp

<x-admin.page-header :title="$displayTitle" :breadcrumbs="$crumbs" />
