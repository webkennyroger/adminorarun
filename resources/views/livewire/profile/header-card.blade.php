@php
    $profile = $user->profile;
    $links = [
        'facebook' => ['Facebook', 'https://www.facebook.com/', 'M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z'],
        'x' => ['X', 'https://x.com/', 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
        'instagram' => ['Instagram', 'https://www.instagram.com/', null],
        'tiktok' => ['TikTok', 'https://www.tiktok.com/@', 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.65-1.58-1.02v4.95c.06 4.91-4.02 8.94-8.91 8.99-4.31.05-8.15-3.07-8.95-7.28C-2.02 8.16 2.05 2.76 8.35 2.53v4.03h-.16c-1.13.08-2.19.61-2.95 1.5-.78.96-1.07 2.25-.8 3.46.26 1.18 1.01 2.22 2.06 2.8 1.11.61 2.47.64 3.7.13 1.12-.49 1.95-1.51 2.24-2.7.27-1.1.09-2.27-.08-3.35-.02-.85-.02-1.71-.02-2.56V.03h.19z'],
    ];
    $linkClass = 'chamfer-sm flex size-9 items-center justify-center text-(--text-secondary) transition-colors hover:bg-(--bg-hover) hover:text-(--accent-blue)';
@endphp

<div>
    <x-ui.card>
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            @if ($image)
                <x-ui.avatar :src="$image->temporaryUrl()" :name="$name" size="xl" />
            @else
                <x-ui.avatar :src="$user->image_url" :name="$name" size="xl" />
            @endif

            <div class="min-w-0 flex-1">
                <h2 class="font-display truncate text-xl uppercase leading-tight">{{ $name }}</h2>
                <p class="num mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-(--text-secondary)">
                    @if ($phone)<span>{{ $phone }}</span>@endif
                    <span class="truncate">{{ $email }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach ($links as $field => [$label, $base, $path])
                    @if ($profile?->{$field})
                        @php $value = $profile->{$field}; @endphp
                        <a href="{{ str_starts_with($value, 'http') ? $value : $base.ltrim($value, '@') }}" target="_blank" rel="noopener noreferrer" class="{{ $linkClass }}" aria-label="{{ $label }}">
                            @if ($path)
                                <svg class="size-4 fill-current" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="{{ $path }}" /></svg>
                            @else
                                <svg class="size-4" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5" stroke="currentColor" stroke-width="2" fill="none" /><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" stroke="currentColor" stroke-width="2" fill="none" /><circle cx="17.5" cy="6.5" r="1.5" fill="currentColor" /></svg>
                            @endif
                        </a>
                    @endif
                @endforeach
                @if ($profile?->mere)
                    <a href="{{ $profile->mere }}" target="_blank" rel="noopener noreferrer" class="{{ $linkClass }}" aria-label="Link extra">
                        <x-ui.icon name="link" class="size-4" />
                    </a>
                @endif

                <x-ui.button variant="secondary" size="sm" icon="pencil-square" type="button" @click="$dispatch('open-modal', 'profile-info')">Editar</x-ui.button>
            </div>
        </div>
    </x-ui.card>
</div>
