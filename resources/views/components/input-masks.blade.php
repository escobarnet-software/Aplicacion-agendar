{{--
    Formatea mientras se escribe:
      data-mask="dui"          → 01234567-8 (el guion se pone solo)
      data-mask="phone"        → 7000-1234
      data-mask="dui-or-phone" → teléfono hasta 8 dígitos, DUI al llegar a 9
    Corre en fase de captura, antes de que Livewire lea el valor.
    Además, si al enviar hay errores, lleva la pantalla al primero.
--}}
<script>
(() => {
    const fmt = {
        dui: (d) => (d = d.slice(0, 9)).length > 8 ? d.slice(0, 8) + '-' + d.slice(8) : d,
        phone: (d) => (d = d.replace(/^503/, '').slice(0, 8)).length > 4 ? d.slice(0, 4) + '-' + d.slice(4) : d,
    };
    fmt['dui-or-phone'] = (d) => d.length >= 9 && !d.startsWith('503') ? fmt.dui(d) : fmt.phone(d);

    document.addEventListener('input', (e) => {
        const el = e.target;
        const type = el?.dataset?.mask;
        if (!type || !fmt[type]) return;
        const digits = el.value.replace(/\D/g, '');
        const next = fmt[type](digits);
        if (next !== el.value) {
            const atEnd = el.selectionStart === el.value.length;
            el.value = next;
            if (atEnd) el.setSelectionRange(next.length, next.length);
        }
    }, true);

    document.addEventListener('livewire:init', () => {
        Livewire.hook('commit', ({ succeed }) => succeed(() => requestAnimationFrame(() => {
            const bad = document.querySelector('[aria-invalid="true"], [role="alert"]');
            if (!bad) return;
            const rect = bad.getBoundingClientRect();
            if (rect.top < 80 || rect.bottom > window.innerHeight - 80) {
                bad.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            }
            if (bad.matches('input, textarea, select')) bad.focus({ preventScroll: true });
        })));
    });
})();
</script>
