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
        phone: (d) => (d = d.slice(0, 8)).length > 4 ? d.slice(0, 4) + '-' + d.slice(4) : d,
    };
    fmt['dui-or-phone'] = (d) => d.length >= 9 ? fmt.dui(d) : fmt.phone(d);

    // Da formato sin mover el cursor: cuenta cuántos dígitos había antes del cursor
    // y lo vuelve a poner después de ese mismo dígito (así se puede corregir en medio).
    const apply = (el) => {
        const type = el?.dataset?.mask;
        if (!type || !fmt[type]) return;
        const raw = el.value;
        const caret = el.selectionStart ?? raw.length;
        const digitsBefore = raw.slice(0, caret).replace(/\D/g, '').length;
        let digits = raw.replace(/\D/g, '');
        // Autocompletado de Android: «+503 7123-4567» → 71234567
        if (type !== 'dui' && digits.length === 11 && digits.startsWith('503')) digits = digits.slice(3);
        const next = fmt[type](digits);
        if (next === raw) return;
        el.value = next;
        let pos = 0, seen = 0;
        while (pos < next.length && seen < digitsBefore) {
            if (/\d/.test(next[pos])) seen++;
            pos++;
        }
        if (document.activeElement === el) el.setSelectionRange(pos, pos);
    };

    document.addEventListener('input', (e) => {
        if (e.isComposing) return; // teclados con predicción: se formatea al terminar
        apply(e.target);
    }, true);
    document.addEventListener('compositionend', (e) => apply(e.target), true);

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
