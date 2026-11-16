/*
 * TerraMarket - app.js (dimuat di semua halaman)
 * Isi: helper umum (TM), toast, dialog konfirmasi/alasan, pengiriman form via Fetch API (JSON),
 * tombol aksi admin (data-api), dan perilaku navbar.
 * Keamanan: teks dari server selalu dimasukkan lewat textContent (bukan innerHTML) sehingga aman dari XSS.
 */
(function () {
    'use strict';

    var TOAST_KEY = 'tm_pending_toast';

    function meta(name) {
        var el = document.querySelector('meta[name="' + name + '"]');
        return el ? (el.getAttribute('content') || '') : '';
    }

    var TM = (window.TM = {});
    TM.baseUrl = meta('base-url');
    TM.csrfToken = function () { return meta('csrf-token'); };
    TM.url = function (path) { return TM.baseUrl + '/' + String(path).replace(/^\/+/, ''); };
    TM.rupiah = function (n) { return 'Rp' + Number(n || 0).toLocaleString('id-ID'); };

    /* ------------------------------ Toast ------------------------------ */
    TM.toast = function (message, type, timeout) {
        var wrap = document.getElementById('toast-wrap');
        if (!wrap || !message) { return; }
        type = type || 'info';

        var el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');

        var text = document.createElement('span');
        text.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Tutup pesan');
        close.textContent = '\u00d7';

        function remove() { if (el.parentNode) { el.parentNode.removeChild(el); } }
        close.addEventListener('click', remove);

        el.appendChild(text);
        el.appendChild(close);
        wrap.appendChild(el);
        window.setTimeout(remove, timeout || (type === 'error' ? 6000 : 4000));
    };

    /** Menyimpan toast untuk ditampilkan setelah halaman berpindah/dimuat ulang. */
    TM.toastLater = function (message, type) {
        try { window.sessionStorage.setItem(TOAST_KEY, JSON.stringify({ message: message, type: type || 'info' })); } catch (e) { /* abaikan */ }
    };

    /* ------------------------------ Fetch API (JSON) ------------------------------ */
    /**
     * Mengirim POST ke endpoint api/*.php dan mengembalikan respons JSON { success, message, data, status }.
     * payload berupa FormData (untuk upload file) atau object biasa (dikirim sebagai JSON).
     * Token CSRF dikirim lewat header X-CSRF-Token.
     */
    TM.api = function (path, payload) {
        var opts = {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-CSRF-Token': TM.csrfToken() }
        };
        if (typeof FormData !== 'undefined' && payload instanceof FormData) {
            opts.body = payload; // browser mengatur Content-Type multipart beserta boundary-nya
        } else {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(payload || {});
        }

        return fetch(TM.url(path), opts).then(function (res) {
            return res.json().then(function (body) {
                body.status = res.status;
                return TM.afterApi(body);
            }, function () {
                return { success: false, message: 'Respons server tidak valid.', data: null, status: res.status };
            });
        }, function () {
            return { success: false, message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.', data: null, status: 0 };
        });
    };

    /** Penanganan umum: belum login (401) -> arahkan ke halaman login. */
    TM.afterApi = function (body) {
        if (body.status === 401 && body.data && body.data.redirect) {
            TM.toastLater(body.message || 'Silakan login terlebih dahulu.', 'error');
            window.location.href = body.data.redirect + '?next=' + encodeURIComponent(window.location.pathname + window.location.search);
            body.handled = true;
        }
        return body;
    };

    /* ------------------------------ Dialog ------------------------------ */
    /**
     * Dialog konfirmasi / input alasan berbasis <dialog>.
     * opts: { message, prompt: boolean, okLabel }. Mengembalikan Promise<boolean|string|null>.
     */
    TM.dialog = function (opts) {
        return new Promise(function (resolve) {
            var dlg = document.createElement('dialog');
            if (typeof dlg.showModal !== 'function') { // browser lama: pakai dialog bawaan
                if (opts.prompt) {
                    var v = window.prompt(opts.message);
                    resolve(v === null ? null : String(v).trim());
                } else {
                    resolve(window.confirm(opts.message));
                }
                return;
            }

            dlg.className = 'modal';
            var form = document.createElement('form');
            form.method = 'dialog';

            var p = document.createElement('p');
            p.className = 'modal-text';
            p.textContent = opts.message;
            form.appendChild(p);

            var input = null;
            var errorEl = document.createElement('p');
            errorEl.className = 'modal-error';
            errorEl.hidden = true;
            if (opts.prompt) {
                input = document.createElement('textarea');
                input.className = 'textarea';
                input.rows = 3;
                input.maxLength = 300;
                input.setAttribute('aria-label', opts.message);
                form.appendChild(input);
                form.appendChild(errorEl);
            }

            var actions = document.createElement('div');
            actions.className = 'modal-actions';
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'btn btn-ghost';
            cancel.textContent = 'Batal';
            var ok = document.createElement('button');
            ok.type = 'submit';
            ok.className = 'btn btn-primary';
            ok.textContent = opts.okLabel || (opts.prompt ? 'Kirim' : 'Ya, lanjutkan');
            actions.appendChild(cancel);
            actions.appendChild(ok);
            form.appendChild(actions);
            dlg.appendChild(form);
            document.body.appendChild(dlg);

            var result = opts.prompt ? null : false;
            cancel.addEventListener('click', function () { dlg.close(); });
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                if (opts.prompt) {
                    var val = input.value.trim();
                    if (val.length < 3) {
                        errorEl.textContent = 'Alasan wajib diisi (minimal 3 karakter).';
                        errorEl.hidden = false;
                        input.focus();
                        return;
                    }
                    result = val;
                } else {
                    result = true;
                }
                dlg.close();
            });
            dlg.addEventListener('close', function () {
                if (dlg.parentNode) { dlg.parentNode.removeChild(dlg); }
                resolve(result);
            });
            dlg.showModal();
            if (input) { input.focus(); } else { ok.focus(); }
        });
    };
    TM.confirm = function (message) { return TM.dialog({ message: message, prompt: false }); };
    TM.prompt = function (message) { return TM.dialog({ message: message, prompt: true }); };

    /* ------------------------------ Form AJAX: <form data-ajax="api/xxx.php"> ------------------------------ */
    function formToPayload(form) {
        // Form yang memiliki input file harus dikirim sebagai multipart (FormData); selain itu dikirim sebagai JSON.
        if (form.querySelector('input[type="file"]')) {
            return new FormData(form);
        }
        var obj = {};
        new FormData(form).forEach(function (value, key) { obj[key] = value; });
        return obj;
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!(form instanceof HTMLFormElement)) { return; }
        var endpoint = form.getAttribute('data-ajax');
        if (!endpoint) { return; }
        ev.preventDefault();
        if (form.getAttribute('data-busy') === '1') { return; }

        form.setAttribute('data-busy', '1');
        var buttons = form.querySelectorAll('button[type="submit"]');
        buttons.forEach(function (b) { b.disabled = true; });

        TM.api(endpoint, formToPayload(form)).then(function (res) {
            if (res.handled) { return; }
            if (res.success) {
                var redirect = res.data && res.data.redirect;
                if (redirect) {
                    TM.toastLater(res.message, 'success');
                    window.location.href = redirect;
                    return;
                }
                if (form.hasAttribute('data-reload')) {
                    TM.toastLater(res.message, 'success');
                    window.location.reload();
                    return;
                }
                TM.toast(res.message, 'success');
                if (form.hasAttribute('data-reset-on-success')) { form.reset(); form.dispatchEvent(new Event('tm:reset')); }
            } else {
                TM.toast(res.message, 'error');
            }
        }).then(function () {
            form.removeAttribute('data-busy');
            buttons.forEach(function (b) { b.disabled = false; });
        });
    });

    /* ------------------------------ Tombol aksi: <button data-api data-action data-payload> ------------------------------ */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('[data-api]') : null;
        if (!btn || btn.disabled) { return; }
        ev.preventDefault();

        var payload = {};
        try { payload = JSON.parse(btn.getAttribute('data-payload') || '{}'); } catch (e) { payload = {}; }
        payload.action = btn.getAttribute('data-action') || '';

        var confirmText = btn.getAttribute('data-confirm');
        var promptText = btn.getAttribute('data-prompt');

        var step = Promise.resolve(true);
        if (confirmText) { step = TM.confirm(confirmText); }
        step.then(function (ok) {
            if (!ok) { return null; }
            if (promptText) {
                return TM.prompt(promptText).then(function (note) {
                    if (note === null) { return null; }
                    payload.note = note;
                    return true;
                });
            }
            return true;
        }).then(function (go) {
            if (!go) { return; }
            btn.disabled = true;
            return TM.api(btn.getAttribute('data-api'), payload).then(function (res) {
                btn.disabled = false;
                if (res.handled) { return; }
                if (res.success) {
                    TM.toastLater(res.message, 'success');
                    window.location.reload();
                } else {
                    TM.toast(res.message, 'error');
                }
            });
        });
    });

    /* ------------------------------ Navbar ------------------------------ */
    document.addEventListener('click', function (ev) {
        var toggle = ev.target.closest ? ev.target.closest('[data-nav-toggle]') : null;
        if (toggle) {
            var header = document.querySelector('.site-header');
            if (header) {
                var open = header.classList.toggle('nav-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            return;
        }
        // Menu akun ditutup saat klik di luar menu.
        document.querySelectorAll('details[data-user-menu][open]').forEach(function (d) {
            if (!d.contains(ev.target)) { d.removeAttribute('open'); }
        });
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            document.querySelectorAll('details[data-user-menu][open]').forEach(function (d) { d.removeAttribute('open'); });
        }
    });

    /* ------------------------------ Tampilkan toast tertunda & flash dari server ------------------------------ */
    function showInitialToasts() {
        var flash = document.getElementById('flash-data');
        if (flash) { TM.toast(flash.getAttribute('data-message'), flash.getAttribute('data-type') || 'info'); }
        try {
            var raw = window.sessionStorage.getItem(TOAST_KEY);
            if (raw) {
                window.sessionStorage.removeItem(TOAST_KEY);
                var t = JSON.parse(raw);
                if (t && t.message) { TM.toast(t.message, t.type || 'info'); }
            }
        } catch (e) { /* abaikan */ }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', showInitialToasts);
    } else {
        showInitialToasts();
    }
})();
