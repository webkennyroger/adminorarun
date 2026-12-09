<div class="space-y-5">
    @php
        $statusVariant = match ($status) {
            'resolved', 'solved' => 'success',
            'closed' => 'neutral',
            'pending' => 'warning',
            default => 'info',
        };
        $statusLabel = match ($status) {
            'open' => 'Aberto',
            'pending' => 'Pendente',
            'resolved', 'solved' => 'Resolvido',
            'closed' => 'Fechado',
            default => ucfirst($status),
        };
        $priorityVariant = match ($support->priority) {
            'high' => 'danger',
            'medium' => 'warning',
            default => 'success',
        };
        $priorityLabel = match ($support->priority) {
            'high' => 'Alta',
            'medium' => 'Média',
            'low' => 'Baixa',
            default => ucfirst($support->priority),
        };
        // A abertura do ticket é a primeira mensagem da conversa, seguida das respostas.
        $thread = collect([
            (object) ['user' => $support->user, 'user_id' => $support->user_id, 'message' => $support->message, 'created_at' => $support->created_at],
        ])->concat($support->replies);
    @endphp

    <x-admin.page-header :title="$support->ticket_id"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Suporte', 'href' => route('support.list')], ['label' => $support->ticket_id]]">
        <x-slot:actions>
            <x-ui.button variant="secondary" icon="arrow-left" :href="route('support.list')" wire:navigate>Voltar</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Conversa --}}
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card :padding="false">
                <x-slot:header>
                    <h2 class="min-w-0 truncate text-sm font-semibold text-(--text-primary)">{{ $support->subject }}</h2>
                    <x-ui.badge :variant="$statusVariant" dot>{{ $statusLabel }}</x-ui.badge>
                </x-slot:header>

                <div class="space-y-5 p-5" data-support-thread>
                    @foreach ($thread as $entry)
                        @php $own = $entry->user_id === auth()->id(); @endphp
                        <div class="flex gap-3 {{ $own ? 'flex-row-reverse' : '' }}">
                            <div class="shrink-0">
                                <x-ui.avatar :name="$entry->user?->name ?? 'Desconhecido'" size="md" />
                            </div>
                            <div class="flex min-w-0 max-w-[85%] flex-col {{ $own ? 'items-end' : 'items-start' }}">
                                <div class="mb-1.5 flex items-center gap-2 {{ $own ? 'flex-row-reverse' : '' }}">
                                    <span class="label-caps text-(--text-primary)">{{ $entry->user?->name ?? 'Desconhecido' }}</span>
                                    <span class="num text-xs text-(--text-muted)">{{ $entry->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <div class="{{ $own ? 'chamfer-alt-sm' : 'chamfer-sm' }} px-4 py-3"
                                    style="--chamfer-bg: {{ $own ? 'var(--accent-blue-soft)' : 'var(--bg-elevated)' }}; --chamfer-border: {{ $own ? 'color-mix(in srgb, var(--accent-blue) 35%, transparent)' : 'var(--border-color)' }};">
                                    <p class="whitespace-pre-wrap text-sm text-(--text-primary) [overflow-wrap:anywhere]">{{ $entry->message }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            {{-- Responder --}}
            <x-ui.card title="Responder">
                <form action="{{ route('support.reply', $support->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <x-ui.textarea name="message" rows="4" aria-label="Resposta" placeholder="Digite sua resposta…" :error="$errors->first('message')">{{ old('message') }}</x-ui.textarea>
                    <div class="flex justify-end">
                        <x-ui.button type="submit" icon="paper-airplane">Enviar resposta</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        {{-- Informações --}}
        <div class="xl:col-span-1">
            <x-ui.card class="xl:sticky xl:top-6" title="Informações">
                <dl class="space-y-4">
                    <div>
                        <dt class="label-caps mb-1.5 text-(--text-muted)">Status</dt>
                        <dd>
                            @if(auth()->user()->is_admin)
                                <form action="{{ route('support.update-status', $support->id) }}" method="POST" class="space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.select name="status" :placeholder="false" aria-label="Status do ticket">
                                        <option value="open" @selected($support->status === 'open')>Aberto</option>
                                        <option value="pending" @selected($support->status === 'pending')>Pendente</option>
                                        <option value="resolved" @selected($support->status === 'resolved')>Resolvido</option>
                                        <option value="closed" @selected($support->status === 'closed')>Fechado</option>
                                    </x-ui.select>
                                    <x-ui.button type="submit" variant="secondary" class="w-full !justify-center">Salvar status</x-ui.button>
                                </form>
                            @else
                                <x-ui.badge :variant="$statusVariant" dot>{{ $statusLabel }}</x-ui.badge>
                            @endif
                        </dd>
                    </div>
                    <div class="hairline-t pt-4">
                        <dt class="label-caps mb-1.5 text-(--text-muted)">Prioridade</dt>
                        <dd><x-ui.badge :variant="$priorityVariant">{{ $priorityLabel }}</x-ui.badge></dd>
                    </div>
                    <div class="hairline-t pt-4">
                        <dt class="label-caps mb-1.5 text-(--text-muted)">Solicitante</dt>
                        <dd class="text-sm">
                            <span class="font-semibold text-(--text-primary)">{{ $support->user?->name ?? 'Desconhecido' }}</span>
                            <span class="block text-xs text-(--text-muted)">{{ $support->user?->email ?? 'Sem e-mail' }}</span>
                        </dd>
                    </div>
                    <div class="hairline-t pt-4">
                        <dt class="label-caps mb-1.5 text-(--text-muted)">Aberto em</dt>
                        <dd class="num text-sm text-(--text-primary)">{{ $support->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="hairline-t pt-4">
                        <dt class="label-caps mb-1.5 text-(--text-muted)">Última atualização</dt>
                        <dd class="num text-sm text-(--text-primary)">{{ $support->updated_at->diffForHumans() }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</div>
