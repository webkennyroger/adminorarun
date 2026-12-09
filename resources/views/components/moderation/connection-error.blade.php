<div class="p-4">
    <x-ui.alert variant="danger" title="Não foi possível carregar os dados do app">
        O banco do app não respondeu. Verifique a conexão e tente novamente.
        <button type="button" wire:click="$refresh"
            class="mt-2 block text-sm font-semibold underline underline-offset-2">
            Tentar novamente
        </button>
    </x-ui.alert>
</div>
