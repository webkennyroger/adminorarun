@props([
    'author' => null,
])

<div class="flex items-center gap-2">
    <x-ui.avatar size="sm" :name="$author['name'] ?? 'Usuário removido'" :src="$author['avatar_url'] ?? null" />
    <div class="leading-tight">
        <x-ui.text size="md" variant="strong">{{ $author['name'] ?? 'Usuário removido' }}</x-ui.text>
        @if (! empty($author['nickname']))
            <x-ui.text size="sm" variant="muted">{{ '@'.$author['nickname'] }}</x-ui.text>
        @endif
        @if (($author['status'] ?? null) === 'banned')
            <x-ui.badge variant="danger" size="xs">Conta suspensa</x-ui.badge>
        @elseif (($author['status'] ?? null) === 'inactive')
            <x-ui.badge variant="warning" size="xs">Conta inativa</x-ui.badge>
        @endif
    </div>
</div>
