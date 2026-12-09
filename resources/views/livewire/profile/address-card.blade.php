<div>
    <x-ui.card title="Endereço">
        <x-slot:header>
            <x-ui.button variant="ghost" size="xs" icon="pencil-square" type="button" @click="$dispatch('open-modal', 'address')">Editar</x-ui.button>
        </x-slot:header>

        <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'Endereço' => $user->profile?->address,
                'Cidade' => $user->profile?->city,
                'Estado' => $user->profile?->state,
                'CEP' => $user->profile?->zip_code,
            ] as $label => $value)
                <div class="min-w-0">
                    <dt class="label-caps !text-[10px] text-(--text-muted)">{{ $label }}</dt>
                    <dd class="num mt-1.5 truncate text-[13px] text-(--text-primary)">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    <x-ui.modal name="address" maxWidth="2xl" icon="map-pin" title="Endereço" form="address-form" submit="Salvar alterações" target="saveAddress">
        <form wire:submit="saveAddress" id="address-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Localização">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.input wire:model="address" type="text" label="Endereço" :error="$errors->first('address')" />
                    <x-ui.input wire:model="city" type="text" label="Cidade" :error="$errors->first('city')" />
                    <x-ui.input wire:model="state" type="text" label="Estado" :error="$errors->first('state')" />
                    <x-ui.input wire:model.blur="zip_code" type="text" label="CEP" :error="$errors->first('zip_code')" />
                </div>
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
