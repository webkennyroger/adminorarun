{{--
Este arquivo existe apenas para compatibilidade.
O layout principal e unico fica em: resources/views/components/layouts/app.blade.php

NUNCA adicione codigo aqui. Edite apenas o arquivo acima.
--}}
<x-layouts.app :title="$title ?? null">
    {{ $slot }}
</x-layouts.app>
