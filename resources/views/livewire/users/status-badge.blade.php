@if ($status === 'active')
    <x-ui.badge variant="success" size="sm">Ativa</x-ui.badge>
@elseif ($status === 'banned')
    <x-ui.badge variant="danger" size="sm">Suspensa</x-ui.badge>
@elseif ($status === 'inactive')
    <x-ui.badge variant="warning" size="sm">Inativa</x-ui.badge>
@else
    <x-ui.badge size="sm">Sem registro</x-ui.badge>
@endif
