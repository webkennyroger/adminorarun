{{--
    Bloco de um formulário (normalmente dentro de x-ui.modal): título em caixa alta com um marcador azul e filete,
    campos logo abaixo, para o formulário não virar uma lista de campos soltos.

    <x-admin.form-section title="Local" icon="map-pin"> ...campos... </x-admin.form-section>

    title · icon: aceito por compatibilidade (o marcador do título já identifica o bloco)
--}}
@props(['title', 'icon' => null])

<section {{ $attributes->merge(['class' => 'space-y-3']) }}>
    <h3 class="label-caps flex items-center gap-2.5 !text-[10px] text-(--text-muted)">
        <span class="corner-mark shrink-0" style="background: var(--accent-blue);" aria-hidden="true"></span>
        {{ $title }}
        <span class="h-px flex-1 bg-(--border-color)" aria-hidden="true"></span>
    </h3>
    {{ $slot }}
</section>
