{{-- Mensagem de status da sessão (ex.: link de redefinição enviado). Não aparece sem status. --}}
@props([
    'status',
])

@if ($status)
    <x-ui.alert variant="success" {{ $attributes }}>{{ $status }}</x-ui.alert>
@endif
