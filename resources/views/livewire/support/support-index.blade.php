<div class="space-y-5">
    <x-admin.page-header title="Suporte e Ajuda"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Suporte']]" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Novo ticket --}}
        <x-ui.card>
            <form action="{{ route('support.store') }}" method="POST" class="space-y-6">
                @csrf

                @if(session('status'))
                    <x-ui.alert variant="success">
                        {{ session('status') }}
                    </x-ui.alert>
                @endif

                <x-admin.form-section title="Abrir Novo Ticket">
                    <div class="space-y-4">
                        <x-ui.input label="Assunto" type="text" name="subject" value="{{ old('subject') }}"
                            placeholder="Ex: Problema com acesso ao sistema" :error="$errors->first('subject')" required />

                        <x-ui.select label="Prioridade" name="priority" :placeholder="false" :error="$errors->first('priority')">
                            <option value="low" @selected(old('priority', 'low') === 'low')>Baixa</option>
                            <option value="medium" @selected(old('priority', 'low') === 'medium')>Média</option>
                            <option value="high" @selected(old('priority', 'low') === 'high')>Alta</option>
                        </x-ui.select>

                        <x-ui.textarea label="Mensagem" name="message" rows="5"
                            placeholder="Descreva o problema com detalhes…" :error="$errors->first('message')">{{ old('message') }}</x-ui.textarea>
                    </div>
                </x-admin.form-section>

                <div class="flex justify-end">
                    <x-ui.button type="submit" icon="paper-airplane">Enviar solicitação</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Meus tickets --}}
        <x-ui.card :padding="false" title="Meus Tickets">
            @if($tickets->isEmpty())
                <x-ui.empty-state title="Nenhum ticket" icon="lifebuoy" description="Você ainda não abriu solicitações." />
            @else
                <ul class="custom-scrollbar max-h-[34rem] divide-y divide-(--border-subtle) overflow-y-auto">
                    @foreach($tickets as $ticket)
                        @php
                            $statusVariant = match ($ticket->status) {
                                'resolved', 'solved' => 'success',
                                'closed' => 'neutral',
                                'pending' => 'warning',
                                default => 'info',
                            };
                            $statusLabel = match ($ticket->status) {
                                'open' => 'Aberto',
                                'pending' => 'Pendente',
                                'resolved', 'solved' => 'Resolvido',
                                'closed' => 'Fechado',
                                default => ucfirst($ticket->status),
                            };
                        @endphp
                        <li>
                            <a href="{{ route('support.show', $ticket) }}" wire:navigate
                                class="block px-5 py-4 transition-colors hover:bg-(--bg-hover)">
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <span class="num text-xs font-semibold text-(--accent-blue)">{{ $ticket->ticket_id }}</span>
                                    <x-ui.badge :variant="$statusVariant" dot>{{ $statusLabel }}</x-ui.badge>
                                </div>
                                <h4 class="truncate text-sm font-semibold text-(--text-primary)">{{ $ticket->subject }}</h4>
                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <p class="line-clamp-1 text-xs text-(--text-secondary)">
                                        {{ Str::limit(strip_tags($ticket->message), 60) }}
                                    </p>
                                    <span class="num shrink-0 text-xs text-(--text-muted)">{{ $ticket->created_at->diffForHumans() }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</div>
