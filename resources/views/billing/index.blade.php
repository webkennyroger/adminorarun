<x-layouts.app title="Assinatura">
    @php $subscription = $user->subscribed('default') ? $user->subscription('default') : null; @endphp

    <x-admin.page-header title="Minha assinatura" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            @if (session('success'))
                <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
            @endif

            <x-ui.card title="Status da assinatura">
                @if ($subscription)
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="label-caps !text-[10px] text-(--text-muted)">Plano atual</p>
                            <p class="font-display mt-1.5 text-2xl uppercase leading-none text-(--accent-blue)">
                                {{ $subscription->stripe_price ? 'Assinatura ativa' : 'Plano personalizado' }}
                            </p>
                            @if ($subscription->onGracePeriod())
                                <x-ui.badge variant="warning" dot class="mt-3">Cancelada: acesso até <span class="num">{{ $subscription->ends_at->format('d/m/Y') }}</span></x-ui.badge>
                            @else
                                @php $periodEnd = $subscription->asStripeSubscription()->current_period_end; @endphp
                                <p class="mt-3 text-xs text-(--text-muted)">
                                    Renova em <span class="num text-(--text-secondary)">{{ $periodEnd ? \Carbon\Carbon::createFromTimestamp($periodEnd)->format('d/m/Y') : 'data desconhecida' }}</span>
                                </p>
                            @endif
                        </div>

                        <div class="shrink-0">
                            @if ($subscription->onGracePeriod())
                                <form action="{{ route('billing.resume') }}" method="POST">
                                    @csrf
                                    <x-ui.button type="submit" icon="arrow-path">Reativar assinatura</x-ui.button>
                                </form>
                            @else
                                <form action="{{ route('billing.cancel') }}" method="POST" x-ref="cancelForm">
                                    @csrf
                                    <x-ui.button type="button" variant="danger" icon="x-circle"
                                        @click="confirmAction('Tem certeza que deseja cancelar a assinatura?', () => $refs.cancelForm.submit())">Cancelar</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="hairline-t mt-5 pt-4">
                        <a href="{{ route('billing.portal') }}" class="label-caps inline-flex items-center gap-2 text-(--accent-blue) hover:underline">
                            Método de pagamento e faturas
                            <x-ui.icon name="arrow-right" class="size-3.5" />
                        </a>
                    </div>
                @else
                    <x-ui.empty-state title="Sem assinatura ativa" icon="credit-card" description="Escolha um plano ao lado." class="!py-8" />
                @endif
            </x-ui.card>

            <div>
                <h2 class="label-caps mb-3 text-(--text-secondary)">Histórico de pagamentos</h2>

                <x-ui.data-table>
                    <x-slot:header>
                        <th>Data</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th class="admin-col-actions">Fatura</th>
                    </x-slot:header>

                    @forelse ($user->invoices() as $invoice)
                        <tr>
                            <td class="num whitespace-nowrap">{{ $invoice->date()->format('d/m/Y') }}</td>
                            <td class="num whitespace-nowrap">{{ $invoice->total() }}</td>
                            <td>
                                @if ($invoice->paid)
                                    <x-ui.badge variant="success" dot>Pago</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" dot>Pendente</x-ui.badge>
                                @endif
                            </td>
                            <td class="admin-col-actions">
                                <a href="{{ $invoice->hosted_invoice_url }}" target="_blank" rel="noopener noreferrer" class="label-caps text-(--accent-blue) hover:underline">Ver fatura</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-ui.empty-state title="Nenhum pagamento registrado" description="As faturas aparecem aqui." icon="banknotes" class="!py-8" />
                            </td>
                        </tr>
                    @endforelse
                </x-ui.data-table>
            </div>
        </div>

        <div class="min-w-0 space-y-4">
            <h2 class="label-caps text-(--text-secondary)">Planos disponíveis</h2>

            @forelse ($plans as $plan)
                @php $current = $user->subscribedToPrice($plan->stripe_plan_id, 'default'); @endphp
                <x-ui.card :shape="$loop->odd ? 'tl' : 'alt'" :tone="$current ? 'gold' : null" class="flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-display text-xl uppercase leading-tight">{{ $plan->name }}</h3>
                        @if ($current)
                            <x-ui.badge variant="primary" size="sm">Atual</x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-3 flex items-baseline gap-2">
                        <span class="font-display text-[2rem] leading-none tnum text-(--accent-blue)">{{ $plan->formatted_price }}</span>
                        <span class="label-caps !text-[10px] text-(--text-muted)">/ {{ $plan->billing_period == 'monthly' ? 'mês' : 'ano' }}</span>
                    </p>

                    @if (! empty($plan->features))
                        <ul class="mt-4 space-y-2 text-[13px] text-(--text-secondary)">
                            @foreach ($plan->features as $feature)
                                <li class="flex items-start gap-2">
                                    <x-ui.icon name="check" class="mt-0.5 size-4 shrink-0 text-(--c-success-ink)" />
                                    <span>{{ trim($feature) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-5">
                        @if (! $current)
                            <form action="{{ route('billing.subscribe', $plan->id) }}" method="POST">
                                @csrf
                                <x-ui.button type="submit" class="w-full">
                                    {{ $user->subscribed('default') ? 'Trocar para este plano' : 'Assinar' }}
                                </x-ui.button>
                            </form>
                        @else
                            <x-ui.button variant="secondary" class="w-full" disabled>Plano atual</x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card>
                    <x-ui.empty-state title="Nenhum plano disponível" description="Volte mais tarde." icon="clipboard-document-list" class="!py-6" />
                </x-ui.card>
            @endforelse
        </div>
    </div>
</x-layouts.app>
