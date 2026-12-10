/*
 * Selects con buscador (Tom Select) para listas que crecen: procedimientos,
 * productos, proveedores, profesionales, categorías, clínicas…
 *
 * Uso: <select data-search …>. Nada más: el select original sigue en el
 * formulario (se envía igual) y recibe los eventos «change» nativos, así que
 * el JS de cada pantalla (addEventListener('change'), onchange="…") no cambia.
 *
 * - Si el JS de la pantalla cambia el valor del select a mano (por ejemplo,
 *   lo deja en blanco después de agregar un ítem), el buscador se pone al día.
 * - select.focus() abre el buscador.
 * - Los selects que aparecen después (modales armados con JS) se activan con
 *   DexiSelect.init(contenedor).
 */
(function () {
    if (!window.TomSelect) return;

    const plain = (s) => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

    function enhance(select) {
        if (select.tomselect) return;

        // La opción vacía puede ser una opción real («Todos», «Todo el equipo»,
        // «Sin consultorio») o solo un texto de ayuda («Elige…», «+ Agregar
        // producto…»). En el segundo caso no se muestra como elegida.
        const empty = select.querySelector('option[value=""]');
        const emptyText = empty ? empty.textContent.trim() : '';
        const placeholderOnly = !!empty && (select.required || emptyText === '' || /(…|\.\.\.)$/.test(emptyText));
        const ts = new TomSelect(select, {
            allowEmptyOption: !!empty && !placeholderOnly,
            maxOptions: null,
            create: false,
            placeholder: select.dataset.placeholder || emptyText || 'Buscar…',
            searchField: ['text', 'optgroup'],
            // Sin tildes ni mayúsculas: «endodoncia» encuentra «Endodóncia».
            score(search) {
                const words = plain(search).split(/\s+/).filter(Boolean);
                return (item) => {
                    const text = plain(item.text + ' ' + (item.optgroup || ''));
                    return words.every((w) => text.includes(w)) ? 1 : 0;
                };
            },
            render: {
                no_results: (data, escape) => `<div class="no-results">Sin resultados para «${escape(data.input)}»</div>`,
            },
        });

        // El JS de la pantalla manda: si cambió el valor a mano, el buscador lo refleja.
        const reconcile = () => {
            const value = select.value;
            if (String(ts.getValue()) !== value) ts.setValue(value, true);
        };
        select.addEventListener('change', () => setTimeout(reconcile));
        select.focus = () => ts.focus();

        // Un formulario que se limpia (reset) también limpia el buscador.
        select.form?.addEventListener('reset', () => setTimeout(() => ts.setValue(select.value, true)));
    }

    function init(root) {
        (root || document).querySelectorAll('select[data-search]').forEach(enhance);
    }

    window.DexiSelect = { init };
    init(document);
})();

/* Un modal de formulario cuyo envío falló vuelve a abrirse con los errores. */
document.querySelectorAll('.modal[data-reopen]').forEach((el) => window.bootstrap?.Modal.getOrCreateInstance(el).show());
