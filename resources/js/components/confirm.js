// Dispara o modal de confirmação (x-ui.confirm-modal, incluído uma vez no layout) em vez do confirm() nativo.
// Uso nos botões:
//   @click="confirmAction('Confirma a exclusão?', () => $wire.delete(123))"
window.confirmAction = (message, callback) => {
    window.dispatchEvent(new CustomEvent('request-confirm', { detail: { message, callback } }));
};

// Número que sobe de 0 até o valor ao aparecer (x-admin.count). O HTML já traz o valor final: sem JavaScript,
// ou com "reduzir movimento", nada muda. kind: 'int' ou 'money' (centavos em R$).
window.countUp = (to, kind = 'int') => ({
    init() {
        const el = this.$el;
        const format = (n) =>
            kind === 'money'
                ? (n / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
                : Math.round(n).toLocaleString('pt-BR');
        if (!to || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const start = performance.now();
        const duration = 700;
        const tick = (now) => {
            const t = Math.min((now - start) / duration, 1);
            el.textContent = format(to * (1 - Math.pow(1 - t, 3)));
            if (t < 1) requestAnimationFrame(tick);
        };
        el.textContent = format(0);
        requestAnimationFrame(tick);
    },
});
