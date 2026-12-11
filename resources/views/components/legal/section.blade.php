{{--
    Seção de uma página legal: título (h2, em Chakra Petch) e o texto em parágrafos, listas (<ul>/<ol>) ou links.
    <x-legal.section title="1. Quem somos" id="quem-somos"><p>…</p></x-legal.section>
--}}
@props(['title', 'id' => null])

<section @if ($id) id="{{ $id }}" @endif class="scroll-mt-6 space-y-3">
    <h2 class="font-display text-lg uppercase tracking-[0.04em] text-(--text-primary)">{{ $title }}</h2>
    {{ $slot }}
</section>
