<div>
    <x-ui.card title="Informações pessoais">
        <x-slot:header>
            <x-ui.button variant="ghost" size="xs" icon="pencil-square" type="button" @click="$dispatch('open-modal', 'profile-info')">Editar</x-ui.button>
        </x-slot:header>

        <dl class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                'Nome' => $user->name,
                'Sobrenome' => $user->profile?->last_name,
                'Nome de usuário' => $user->profile?->nickname ? '@'.$user->profile->nickname : null,
                'E-mail' => $user->email,
                'Telefone' => $user->profile?->phone,
            ] as $label => $value)
                <div class="min-w-0">
                    <dt class="label-caps !text-[10px] text-(--text-muted)">{{ $label }}</dt>
                    <dd class="num mt-1.5 truncate text-[13px] text-(--text-primary)">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>

    <x-ui.modal name="profile-info" maxWidth="2xl" icon="user" title="Informações pessoais" form="profile-info-form" submit="Salvar alterações" target="updateProfileInformation">
        <form wire:submit="updateProfileInformation" id="profile-info-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Foto de perfil">
                <x-ui.file-upload model="image" remove-model="removePhoto" :file="$image" :current="$user->profile?->image ? Storage::url($user->profile->image) : null"
                    accept="image/*" hint="PNG ou JPG, até 1 MB." :error="$errors->first('image')" />
            </x-admin.form-section>

            <x-admin.form-section title="Dados">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-ui.input wire:model="name" type="text" label="Nome" :error="$errors->first('name')" />
                    <x-ui.input wire:model="last_name" type="text" label="Sobrenome" :error="$errors->first('last_name')" />
                    <x-ui.input wire:model="nickname" type="text" label="Nome de usuário" placeholder="seu.usuario" icon="at-symbol" :error="$errors->first('nickname')" />
                    <x-ui.input wire:model="email" type="email" label="E-mail" :error="$errors->first('email')" />
                    <x-ui.input wire:model="phone" type="text" label="Telefone" :error="$errors->first('phone')" />
                </div>
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
