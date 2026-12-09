{{-- A agenda é montada por resources/js/components/calendar-init.js, que usa os ids e as classes abaixo (campos, botões e modais). --}}
<div wire:ignore>
    <x-admin.page-header title="Calendário"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Calendário']]">
        <x-slot:actions>
            <x-ui.button icon="plus" class="btn-create-main">Novo evento</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-ui.card :padding="false">
        <div class="overflow-x-auto">
            <div id="calendar" class="min-h-[600px] min-w-[640px] pb-2"></div>
        </div>
    </x-ui.card>

    {{-- Modal de criar/editar evento --}}
    <div id="eventModal" class="fixed inset-0 z-[60] items-center justify-center overflow-y-auto p-4"
        style="display: none; background-color: var(--bg-overlay);" role="dialog" aria-modal="true" aria-labelledby="eventModalLabel">
        <div class="chamfer-alt relative flex max-h-[90vh] w-full max-w-lg flex-col"
            style="--c: 12px; --chamfer-bg: var(--bg-panel); --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));">
            <div class="flex shrink-0 items-center justify-between gap-4 px-6 py-4 hairline">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="chamfer-sm flex size-9 shrink-0 items-center justify-center text-(--accent-blue)" style="--chamfer-bg: var(--accent-blue-soft); --chamfer-border: color-mix(in srgb, var(--accent-blue) 40%, transparent);">
                        <x-ui.icon name="calendar-days" class="size-[18px]" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="eventModalLabel" class="font-display truncate text-lg uppercase leading-tight">Adicionar Evento</h2>
                        <p class="label-caps mt-0.5 truncate !text-[10px] text-(--text-muted)">Agenda</p>
                    </div>
                </div>
                <button type="button" class="modal-close-btn shrink-0 p-1.5 text-(--text-secondary) transition-colors hover:text-(--text-primary)" aria-label="Fechar">
                    <x-ui.icon name="x-mark" class="size-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-6 py-5">
                <x-admin.form-section title="Evento">
                    <div class="space-y-4">
                        <x-ui.input id="event-title" label="Título do evento *" type="text" placeholder="Digite o título do evento" />
                        <x-ui.textarea id="event-description" label="Descrição" rows="3" placeholder="Descrição do evento" />
                    </div>
                </x-admin.form-section>

                <x-admin.form-section title="Data e hora">
                    <div class="grid grid-cols-2 gap-4">
                        <x-form.date-picker label="Data *" name="event-start-date" id="event-start-date"
                            placeholder="Selecione a data" />
                        <x-form.date-picker label="Hora" name="event-time" id="event-time" mode="time" dateFormat="H:i"
                            placeholder="Selecione a hora" />
                    </div>
                </x-admin.form-section>

                <x-admin.form-section title="Aparência">
                    <div class="space-y-4">
                        <fieldset>
                            <legend class="label-caps mb-2 block text-(--text-secondary)">Tipo de evento</legend>
                            <div class="flex flex-wrap gap-x-5 gap-y-2 text-[13px] font-medium">
                                <label class="flex cursor-pointer items-center gap-2 text-(--c-danger-ink)">
                                    <input type="radio" name="event-level" value="Danger" class="event-radio size-4">Urgente
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-(--c-success-ink)">
                                    <input type="radio" name="event-level" value="Success" class="event-radio size-4">Sucesso
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-(--accent-blue)">
                                    <input type="radio" name="event-level" value="Primary" class="event-radio size-4" checked>Normal
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 text-(--c-warning-ink)">
                                    <input type="radio" name="event-level" value="Warning" class="event-radio size-4">Aviso
                                </label>
                            </div>
                        </fieldset>

                        <div class="space-y-1.5">
                            <label for="event-photo" class="label-caps block text-(--text-secondary)">Foto do evento</label>
                            <input type="file" id="event-photo" accept="image/*"
                                class="field-control cursor-pointer !p-0 text-xs text-(--text-secondary) file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-(--border-color) file:bg-(--bg-elevated) file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-(--text-primary)">
                        </div>
                    </div>
                </x-admin.form-section>
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-end gap-3 px-6 py-4 hairline-t">
                <x-ui.button type="button" variant="ghost" class="modal-close-btn">Cancelar</x-ui.button>
                <x-ui.button type="button" variant="danger" icon="trash" class="btn-delete-event" style="display: none;">Excluir</x-ui.button>
                <x-ui.button type="button" icon="check" class="btn-add-event">Adicionar evento</x-ui.button>
                <x-ui.button type="button" icon="check" class="btn-update-event" style="display: none;">Atualizar evento</x-ui.button>
            </div>
        </div>
    </div>

    {{-- Modal de visualização de evento --}}
    <div id="viewEventModal" class="fixed inset-0 z-[60] items-center justify-center overflow-y-auto p-4"
        style="display: none; background-color: var(--bg-overlay);" role="dialog" aria-modal="true" aria-label="Detalhes do evento">
        <div class="chamfer-alt relative flex max-h-[90vh] w-full max-w-md flex-col"
            style="--c: 12px; --chamfer-bg: var(--bg-panel); --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));">
            <div class="flex shrink-0 items-center justify-between gap-4 px-6 py-4 hairline">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="chamfer-sm flex size-9 shrink-0 items-center justify-center text-(--accent-blue)" style="--chamfer-bg: var(--accent-blue-soft); --chamfer-border: color-mix(in srgb, var(--accent-blue) 40%, transparent);">
                        <x-ui.icon name="calendar-days" class="size-[18px]" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display truncate text-lg uppercase leading-tight">Detalhes do evento</h2>
                        <p class="label-caps mt-0.5 truncate !text-[10px] text-(--text-muted)">Agenda</p>
                    </div>
                </div>
                <button type="button" class="view-modal-close-btn shrink-0 p-1.5 text-(--text-secondary) transition-colors hover:text-(--text-primary)" aria-label="Fechar">
                    <x-ui.icon name="x-mark" class="size-5" />
                </button>
            </div>

            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                <h3 id="view-event-title" class="text-base font-semibold text-(--text-primary) [overflow-wrap:anywhere]"></h3>

                <dl class="grid grid-cols-2 gap-4">
                    <div>
                        <dt class="label-caps mb-1 text-(--text-muted)">Data</dt>
                        <dd id="view-event-date" class="num text-[13px] text-(--text-primary)"></dd>
                    </div>
                    <div id="view-event-time-container" class="hidden">
                        <dt class="label-caps mb-1 text-(--text-muted)">Hora</dt>
                        <dd id="view-event-time" class="num text-[13px] text-(--text-primary)"></dd>
                    </div>
                    <div>
                        <dt class="label-caps mb-1 text-(--text-muted)">Tipo</dt>
                        <dd id="view-event-type" class="text-[13px] text-(--text-primary)"></dd>
                    </div>
                </dl>

                <div id="view-event-description-container" class="hidden">
                    <p class="label-caps mb-1 text-(--text-muted)">Descrição</p>
                    <p id="view-event-description" class="text-[13px] text-(--text-secondary) [overflow-wrap:anywhere]"></p>
                </div>

                <div id="view-event-photo-container" class="hidden">
                    <p class="label-caps mb-1 text-(--text-muted)">Foto</p>
                    <img id="view-event-photo" src="" alt="Foto do evento" class="max-h-48 w-full border border-(--border-color) object-cover">
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-end gap-3 px-6 py-4 hairline-t">
                <x-ui.button type="button" variant="ghost" class="view-modal-close-btn">Fechar</x-ui.button>
                <x-ui.button type="button" variant="secondary" icon="pencil-square" class="btn-edit-from-view">Editar</x-ui.button>
                <x-ui.button type="button" variant="danger" icon="trash" class="btn-delete-event-view">Excluir</x-ui.button>
            </div>
        </div>
    </div>

    {{-- Confirmação de exclusão (mesmo visual do modal de confirmação global) --}}
    <div id="confirmDeleteModal" class="fixed inset-0 z-[65] items-center justify-center p-4"
        style="display: none; background-color: var(--bg-overlay);" role="alertdialog" aria-modal="true" aria-label="Confirmação">
        <div class="chamfer-alt relative w-full max-w-sm p-6"
            style="--c: 12px; --chamfer-bg: var(--bg-panel); --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));">
            <div class="flex items-start gap-3">
                <span class="chamfer-sm flex size-9 shrink-0 items-center justify-center text-(--c-danger-ink)" style="--chamfer-bg: var(--c-danger-soft); --chamfer-border: color-mix(in srgb, var(--c-danger) 45%, transparent);">
                    <x-ui.icon name="exclamation-triangle" class="size-[18px]" />
                </span>
                <p class="pt-1.5 text-[13px] leading-relaxed text-(--text-primary)">Excluir este evento? Esta ação não pode ser desfeita.</p>
            </div>
            <div class="mt-6 flex items-center justify-end gap-3">
                <x-ui.button type="button" variant="ghost" size="sm" class="cancel-delete-btn">Cancelar</x-ui.button>
                <x-ui.button type="button" variant="danger" size="sm" class="confirm-delete-btn">Excluir</x-ui.button>
            </div>
        </div>
    </div>
</div>
