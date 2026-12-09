@props([
    'bucket',
    'paths' => [],
    'type' => null,
])

@php
    $paths = array_values(array_filter((array) $paths));
@endphp

@if ($paths !== [])
    <div class="flex flex-wrap gap-2">
        @foreach ($paths as $path)
            @php
                $url = \App\Support\SupabaseStorage::publicUrl($bucket, $path);
                $isVideo = $type === 'video' || preg_match('/\.(mp4|mov)$/i', $path);
            @endphp
            @if ($isVideo)
                <video src="{{ $url }}" controls preload="none" class="object-cover w-40 h-40 rounded-lg"></video>
            @else
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ $url }}" alt="Mídia" loading="lazy" class="object-cover w-40 h-40 rounded-lg"
                        style="border: 1px solid var(--border-color);">
                </a>
            @endif
        @endforeach
    </div>
@endif
