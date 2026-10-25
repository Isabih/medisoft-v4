/* Saves inpatient forms as JSON. The server decides the result; this file only sends the form. */
(function () {
    function msg(form, text, ok) {
        var el = form.querySelector('.hz-ipd-ok');
        if (!el) return;
        el.textContent = text || '';
        el.style.color = ok ? '' : 'var(--hz-danger)';
    }
    function payload(form) {
        var data = {};
        new FormData(form).forEach(function (value, key) {
            if (data[key] === undefined) data[key] = value;
            else if (Array.isArray(data[key])) data[key].push(value);
            else data[key] = [data[key], value];
        });
        return data;
    }
    function send(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        }).then(function (r) {
            return r.text().then(function (t) {
                var d = null;
                try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
                if (!d) throw new Error('The server did not answer properly');
                if (!r.ok || d.status === 'error' || d.ok === false) throw new Error(d.message || d.error || 'The change was not saved');
                return d;
            });
        });
    }
    function syncWhen(root) {
        root.querySelectorAll('[data-ipd-when]').forEach(function (el) {
            var spec = el.getAttribute('data-ipd-when').split('=');
            var form = el.closest('form') || root;
            var src = form.querySelector('[data-ipd-field="' + spec[0] + '"], [name="' + spec[0] + '"]');
            var hide = !src || String(src.value) !== spec[1];
            el.hidden = hide;
            el.querySelectorAll('input, select, textarea').forEach(function (inp) { inp.disabled = hide; });
        });
    }
    function bind(root) {
        syncWhen(root);
        root.addEventListener('change', function () { syncWhen(root); });
        root.querySelectorAll('form[data-ipd-action]').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var bed = form.querySelector('select[name="bed_id"]');
                var room = form.querySelector('input[name="room_id"]');
                if (bed && room && bed.selectedOptions.length) room.value = bed.selectedOptions[0].getAttribute('data-room') || '';
                var button = ev.submitter;
                var data = payload(form);
                if (button && button.name) data[button.name] = button.value;
                msg(form, 'Saving…', true);
                send(form.getAttribute('data-ipd-action'), data).then(function () {
                    if (form.hasAttribute('data-ipd-reload')) window.location.reload();
                    else msg(form, 'Saved', true);
                }).catch(function (e) { msg(form, e.message, false); });
            });
        });
        root.querySelectorAll('[data-ipd-field]').forEach(function (el) {
            el.addEventListener('change', function () {
                var form = el.form;
                if (!form) return;
                var data = payload(form);
                data.field = el.getAttribute('data-ipd-field');
                data.value = el.value;
                msg(form, 'Saving…', true);
                send(form.getAttribute('data-ipd-action'), data).then(function () {
                    msg(form, 'Saved', true);
                }).catch(function (e) { msg(form, e.message, false); });
            });
        });
        root.querySelectorAll('[data-ipd-reveal]').forEach(function (button) {
            button.addEventListener('click', function () {
                var panel = root.querySelector(button.getAttribute('data-ipd-reveal'));
                if (panel) panel.hidden = false;
                button.hidden = true;
            });
        });
    }
    window.HZ_IPD_APP = { bind: bind };
    var page = document.getElementById('hzIpdRoot');
    if (page) bind(page);
})();
