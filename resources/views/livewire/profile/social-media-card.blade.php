@php
    $profile = $user->profile;
    $networks = [
        'instagram' => ['Instagram', 'https://www.instagram.com/'],
        'facebook' => ['Facebook', 'https://www.facebook.com/'],
        'x' => ['X (Twitter)', 'https://x.com/'],
        'youtube' => ['YouTube', 'https://www.youtube.com/'],
        'tiktok' => ['TikTok', 'https://www.tiktok.com/@'],
        'mere' => ['Link extra', null],
    ];
@endphp

<div>
    <x-ui.card title="Redes sociais">
        <x-slot:header>
            <x-ui.button variant="ghost" size="xs" icon="pencil-square" type="button" @click="$dispatch('open-modal', 'social-media')">Editar</x-ui.button>
        </x-slot:header>

        <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($networks as $field => [$label, $base])
                @php $value = $profile?->{$field}; @endphp
                <div class="min-w-0">
                    <dt class="label-caps !text-[10px] text-(--text-muted)">{{ $label }}</dt>
                    <dd class="num mt-1.5 truncate text-[13px]">
                        @if ($value)
                            <a href="{{ $base === null || str_starts_with($value, 'http') ? $value : $base.ltrim($value, '@') }}" target="_blank" rel="noopener noreferrer"
                                class="text-(--accent-blue) underline-offset-4 hover:underline">{{ $value }}</a>
                        @else
                            <span class="text-(--text-primary)">—</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    <x-ui.modal name="social-media" maxWidth="2xl" icon="share" title="Redes sociais" form="social-media-form" submit="Salvar" target="updateSocialMedia">
        <form wire:submit="updateSocialMedia" id="social-media-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Links">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.input wire:model="instagram" type="text" label="Instagram" placeholder="seu.usuario" :error="$errors->first('instagram')" />
                    <x-ui.input wire:model="facebook" type="text" label="Facebook" placeholder="seu.usuario" :error="$errors->first('facebook')" />
                    <x-ui.input wire:model="x" type="text" label="X (Twitter)" placeholder="seu_usuario" :error="$errors->first('x')" />
                    <x-ui.input wire:model="youtube" type="text" label="YouTube" placeholder="seu_canal" :error="$errors->first('youtube')" />
                    <x-ui.input wire:model="tiktok" type="text" label="TikTok" placeholder="@seu_usuario" :error="$errors->first('tiktok')" />
                    <x-ui.input wire:model="mere" type="text" label="Link extra" placeholder="URL ou usuário" :error="$errors->first('mere')" />
                </div>
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
