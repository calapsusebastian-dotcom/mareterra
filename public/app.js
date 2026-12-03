// Mejoras de interfaz. El sistema funciona igual si este archivo no carga.
(function () {
    var body = document.body;

    // Menú lateral en celular
    document.querySelectorAll('[data-menu]').forEach(function (el) {
        el.addEventListener('click', function () { body.classList.toggle('open'); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') body.classList.remove('open'); });
    var current = document.querySelector('aside a.on');
    if (current) current.scrollIntoView({ block: 'nearest' });

    // Cerrar mensajes
    document.querySelectorAll('.flash .close').forEach(function (b) {
        b.addEventListener('click', function () { b.parentElement.remove(); });
    });

    // Nombre de cada columna, para mostrar las tablas como fichas en celular
    document.querySelectorAll('.tw table').forEach(function (table) {
        var rows = table.rows;
        if (!rows.length || rows[0].cells.length < 3) return;
        var heads = Array.from(rows[0].cells);
        if (!heads.every(function (c) { return c.tagName === 'TH' && c.colSpan === 1; })) return;
        // Las tablas para diligenciar valores se dejan como cuadrícula
        if (table.closest('form')) return;
        Array.from(rows).slice(1).forEach(function (tr) {
            Array.from(tr.cells).forEach(function (td, i) {
                td.setAttribute('data-label', heads[i] ? heads[i].textContent.trim() : '');
            });
        });
        table.classList.add('stack');
    });

    // Permisos de un rol: una acción exige "Ver" y quitar "Ver" quita las acciones
    document.querySelectorAll('.module').forEach(function (box) {
        box.addEventListener('change', function (e) {
            var view = box.querySelector('[data-view]');
            if (e.target.hasAttribute('data-action') && e.target.checked) view.checked = true;
            if (e.target === view && !view.checked) {
                box.querySelectorAll('[data-action]').forEach(function (a) { a.checked = false; });
            }
        });
    });

    // Mostrar u ocultar la contraseña
    document.querySelectorAll('[data-reveal]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.getElementById(b.dataset.reveal);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.textContent = show ? 'Ocultar' : 'Ver';
        });
    });

    // Listas que dependen de otra: solo las opciones del productor elegido, con la primera preseleccionada
    document.querySelectorAll('select[data-follows]').forEach(function (child) {
        var parent = document.getElementById(child.dataset.follows);
        if (!parent) return;
        var all = Array.from(child.options);
        function filter() {
            var current = child.value;
            var own = all.filter(function (o) { return o.value && (!parent.value || o.dataset.owner === parent.value); });
            child.replaceChildren.apply(child, [all[0]].concat(own));
            var keep = own.some(function (o) { return o.value === current; });
            child.value = keep ? current : (parent.value && own.length ? own[0].value : '');
        }
        parent.addEventListener('change', filter);
        filter();
    });

    // Formato de análisis físico: totales, pasilla, porcentajes y factor mientras se escribe
    var first = document.querySelector('form[data-physical] input[data-col]');
    if (first) {
        var sheet = first.closest('form');
        var read = function (input) { return parseFloat(String(input.value).replace(',', '.')) || 0; };
        var text = function (value, cut) {
            // Los porcentajes se cortan a dos decimales, como en el formato
            var v = cut ? Math.floor(value * 100 + 0.000001) / 100 : Math.round(value * 100) / 100;
            return v ? String(v).replace('.', ',') : '';
        };
        var write = function (selector, value, cut) { sheet.querySelector(selector).textContent = text(value, cut); };
        var recalc = function () {
            var totals = {}, sound = 0, all = 0, pasilla = 0;
            sheet.querySelectorAll('tr[data-mesh]').forEach(function (tr) {
                var row = 0;
                tr.querySelectorAll('input[data-col]').forEach(function (input) {
                    var col = input.dataset.col, v = read(input);
                    totals[col] = (totals[col] || 0) + v;
                    if (col === 'sana') { all += v; if (tr.hasAttribute('data-sound')) sound += v; }
                    else if (col.slice(-2) === '_g') row += v;
                });
                pasilla += row;
                tr.querySelector('[data-pasilla]').textContent = text(row);
            });
            totals.sana = sound;
            totals.pasilla = pasilla;
            Object.keys(totals).forEach(function (col) { write('[data-total="' + col + '"]', totals[col]); });
            var almondInput = sheet.querySelector('[name="almond_g"]');
            var almond = read(almondInput) || all + pasilla;
            almondInput.placeholder = text(all + pasilla);
            write('[data-sum="sound"]', sound);
            write('[data-sum="pasilla"]', pasilla);
            write('[data-sum="sound-pct"]', almond ? sound / almond * 100 : 0, true);
            write('[data-sum="pasilla-pct"]', almond ? pasilla / almond * 100 : 0, true);
            write('[data-sum="factor"]', sound ? read(sheet.querySelector('[name="sample_g"]')) / sound * 70 : 0);
        };
        sheet.addEventListener('input', recalc);
        recalc();
    }

    // Ingreso: aviso de bloqueo de mayúsculas y texto de espera
    var pass = document.querySelector('.lg input[type=password]');
    var caps = document.querySelector('[data-caps]');
    if (pass && caps) {
        var check = function (e) { caps.hidden = !(e.getModifierState && e.getModifierState('CapsLock')); };
        pass.addEventListener('keydown', check);
        pass.addEventListener('keyup', check);
        pass.addEventListener('blur', function () { caps.hidden = true; });
    }
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var b = form.querySelector('button:not([type=button])');
            if (b) b.firstChild.textContent = 'Ingresando… ';
        });
    });

    // Evitar envíos dobles
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.method !== 'post') return;
        if (form.dataset.sent) { e.preventDefault(); return; }
        form.dataset.sent = '1';
        setTimeout(function () {
            form.querySelectorAll('button:not([type=button])').forEach(function (b) { b.disabled = true; });
        }, 0);
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-sent]').forEach(function (form) {
            delete form.dataset.sent;
            form.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
        });
    });

    // Llevar al primer campo con error
    var bad = document.querySelector('.invalid input, .invalid select, .invalid textarea');
    if (bad) bad.focus();
})();
