<!-- Toast Container - All toasts in top center -->
<script>
    if (!window.toastManager) {
        window.toastManager = function () {
            return {
                toasts: [],
                addToast(data) {
                    if (Array.isArray(data) && data.length > 0) data = data[0];
                    if (typeof data === 'string') data = { message: data, type: 'info' };

                    const id = Date.now() + Math.random();
                    const type = data.type || 'success';
                    const bgClasses = { success: 'bg-(--c-success)', info: 'bg-(--accent-blue)', warning: 'bg-(--c-warning)', error: 'bg-(--c-danger)', custom: 'bg-(--c-warning)' };
                    const textClasses = { success: 'text-(--c-success-ink)', info: 'text-(--accent-blue)', warning: 'text-(--c-warning-ink)', error: 'text-(--c-danger-ink)', custom: 'text-(--c-warning-ink)' };
                    const defaultTitles = { success: 'Sucesso!', info: 'Informação', warning: 'Atenção!', error: 'Erro!', custom: 'Atenção' };

                    let normalizedType = type;
                    if (!bgClasses[normalizedType]) normalizedType = 'success';

                    const toast = {
                        id,
                        type: normalizedType,
                        title: data.title || defaultTitles[normalizedType] || 'Notificação',
                        message: data.message || '',
                        bgClass: bgClasses[normalizedType],
                        textClass: textClasses[normalizedType],
                        show: false
                    };
                    this.toasts.push(toast);
                    setTimeout(() => { if (this.toasts.find(t => t.id === id)) this.toasts.find(t => t.id === id).show = true; }, 100);
                    setTimeout(() => this.removeToast(id), data.duration || 5000);
                },
                removeToast(id) {
                    const toast = this.toasts.find(t => t.id === id);
                    if (toast) {
                        toast.show = false;
                        setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 300);
                    }
                }
            }
        }
    }

    // Global helper
    if (!window.showToast) {
        window.showToast = function (type, message, title = null, duration = 5000) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, message, title, duration } }));
        }
    }
</script>
<div x-data="toastManager()" @toast.window="addToast($event.detail)">
    <div class="fixed top-4 right-4 z-[999999] space-y-4 pointer-events-none w-full max-w-sm px-4 sm:px-0">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="toast.show" x-transition:enter="transform ease-out duration-300"
                x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" x-transition:leave-end="opacity-0"
                class="chamfer-sm pointer-events-auto w-full shadow-(--overlay-shadow)">
                <div class="p-4">
                    <div class="flex items-start">
                        <div class="shrink-0">
                            <div class="p-2" :class="toast.bgClass">
                                <!-- Success Icon -->
                                <svg x-show="toast.type === 'success'" class="h-5 w-5 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                <!-- Info Icon -->
                                <svg x-show="toast.type === 'info'" class="h-5 w-5 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <!-- Warning/Custom Icon -->
                                <svg x-show="toast.type === 'warning' || toast.type === 'custom'"
                                    class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <!-- Error Icon -->
                                <svg x-show="toast.type === 'error'" class="h-5 w-5 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </div>
                        </div>
                        <div class="ml-3 w-0 flex-1 pt-0.5">
                            <p class="label-caps" :class="toast.textClass" x-text="toast.title"></p>
                            <p class="mt-1 text-[13px] text-(--text-secondary)" x-text="toast.message"></p>
                        </div>
                        <button @click="removeToast(toast.id)"
                            class="ml-4 shrink-0 text-(--text-muted) hover:text-(--text-primary)">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>