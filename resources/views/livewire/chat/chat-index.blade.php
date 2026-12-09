<div>
    <x-admin.page-header title="Chat" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Chat']]" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="w-28">
                <x-ui.select wire:model.live="perPage" :placeholder="null" aria-label="Itens por página">
                    @foreach ([5, 10, 25, 50, 100, -1] as $option)
                        <option value="{{ $option }}" @selected($perPage == $option)>{{ $option === -1 ? 'Todos' : $option }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="w-full sm:w-96">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por participante ou grupo…" label="Buscar conversas" />
            </div>
        </div>

        <x-ui.data-table>
            <x-slot:header>
                <th>Tipo</th>
                <th>Conversa</th>
                <th>Última mensagem</th>
                <th>Quando</th>
                <th class="admin-col-actions">Ações</th>
            </x-slot:header>

            @forelse ($conversations as $conversation)
                <tr wire:key="{{ $conversation['key'] }}">
                    <td>
                        @if ($conversation['type'] === 'group')
                            <x-ui.badge variant="info">Grupo</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral">Direto</x-ui.badge>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar
                                :name="$conversation['type'] === 'group' ? Str::after($conversation['title'], 'Grupo: ') : Str::before($conversation['title'], ' & ')"
                                size="sm" />
                            <span class="font-semibold text-(--text-primary)">{{ $conversation['title'] }}</span>
                        </div>
                    </td>
                    <td class="max-w-xs truncate text-(--text-secondary)">{{ Str::limit($conversation['last_message'] ?? '', 60) }}</td>
                    <td class="num whitespace-nowrap text-(--text-secondary)">{{ \Illuminate\Support\Carbon::parse($conversation['last_at'])->format('d/m/Y H:i') }}</td>
                    <td class="admin-col-actions">
                        <div class="flex justify-end gap-1.5">
                            @if ($conversation['type'] === 'direct')
                                <x-admin.row-button icon="eye" tip="Ver conversa"
                                    wire:click="openThread('direct', {{ $conversation['user_a_id'] }}, {{ $conversation['user_b_id'] }})" />
                            @else
                                <x-admin.row-button icon="eye" tip="Ver conversa"
                                    wire:click="openThread('group', null, null, {{ $conversation['group_id'] }})" />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-0">
                        <x-ui.empty-state title="Nenhuma conversa encontrada" icon="chat-bubble-left-right" description="Ajuste a busca." />
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                @if ($conversations->hasPages())
                    <x-ui.pagination :paginator="$conversations" />
                @else
                    <span class="num text-xs text-(--text-muted)">{{ number_format($conversations->total(), 0, ',', '.') }} {{ $conversations->total() === 1 ? 'conversa' : 'conversas' }}</span>
                @endif
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    {{-- Conversa (somente leitura) --}}
    <x-ui.modal name="chat-thread" maxWidth="2xl" icon="chat-bubble-left-right" :title="$threadTitle ?? 'Conversa'"
        :subtitle="$showThreadModal ? 'Somente leitura · últimas '.count($threadMessages).' mensagens' : null">
        <ul class="max-h-[55vh] divide-y divide-(--border-color) overflow-y-auto border border-(--border-color)">
            @forelse ($threadMessages as $message)
                <li wire:key="thread-message-{{ $message['id'] }}" class="flex items-start justify-between gap-3 px-4 py-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <x-ui.avatar :name="$message['author']" size="sm" />
                        <div class="min-w-0 text-[13px]">
                            <p class="flex flex-wrap items-baseline gap-x-3">
                                <span class="font-semibold text-(--text-primary)">{{ $message['author'] }}</span>
                                <span class="num text-xs text-(--text-muted)">{{ \Illuminate\Support\Carbon::parse($message['created_at'])->format('d/m/Y H:i') }}</span>
                            </p>
                            <p class="mt-1 whitespace-pre-wrap break-words text-(--text-secondary)">{{ $message['content'] }}</p>
                        </div>
                    </div>
                    <x-admin.row-button icon="trash" tip="Excluir mensagem (abuso)" tone="red"
                        @click="confirmAction('Excluir esta mensagem? Esta ação é permanente e deve ser usada apenas em casos de abuso.', async () => { await $wire.confirmMessageDeletion({{ $message['id'] }}); $wire.deleteMessage(); })" />
                </li>
            @empty
                <li><x-ui.empty-state title="Sem mensagens" icon="chat-bubble-left-right" description="Nenhuma mensagem nesta conversa." /></li>
            @endforelse
        </ul>

        <x-slot:footer>
            <x-ui.button variant="secondary" type="button" @click="open = false">Fechar</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
