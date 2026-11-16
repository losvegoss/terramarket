/*
 * TerraMarket - cart.js
 * Tombol "Tambah ke keranjang" (katalog, beranda, detail) dan halaman keranjang (ubah jumlah, hapus).
 * Angka subtotal/total yang tampil selalu berasal dari respons server, bukan dihitung ulang di browser.
 */
(function () {
    'use strict';

    function clampQty(v) {
        var n = parseInt(v, 10);
        if (isNaN(n) || n < 1) { return 1; }
        return n > 99 ? 99 : n;
    }

    function setNavCount(count) {
        document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = String(count); });
    }

    /* ---- Tambah ke keranjang ---- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('[data-add-to-cart]') : null;
        if (!btn || btn.disabled) { return; }
        ev.preventDefault();

        var qty = 1;
        var srcSelector = btn.getAttribute('data-qty-source');
        if (srcSelector) {
            var src = document.querySelector(srcSelector);
            if (src) { qty = clampQty(src.value); src.value = qty; }
        }

        btn.disabled = true;
        TM.api('api/cart.php', {
            action: 'add',
            product_id: parseInt(btn.getAttribute('data-product-id'), 10),
            quantity: qty
        }).then(function (res) {
            btn.disabled = false;
            if (res.handled) { return; }
            if (res.success) {
                TM.toast(res.message, 'success');
                setNavCount(res.data.count);
            } else {
                TM.toast(res.message, 'error');
            }
        });
    });

    /* ---- Tombol + / - pada pengatur jumlah ---- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('[data-qty-minus],[data-qty-plus]') : null;
        if (!btn) { return; }
        var box = btn.closest('.qty');
        var input = box ? box.querySelector('input') : null;
        if (!input) { return; }
        var delta = btn.hasAttribute('data-qty-plus') ? 1 : -1;
        var next = clampQty((parseInt(input.value, 10) || 1) + delta);
        if (String(next) !== String(input.value)) {
            input.value = next;
            input.dispatchEvent(new Event('change', { bubbles: true })); // memicu pembaruan di halaman keranjang
        }
    });

    /* ---- Halaman keranjang: ubah jumlah ---- */
    function applyCartPayload(data) {
        setNavCount(data.count);
        document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = TM.rupiah(data.total); });
        document.querySelectorAll('[data-cart-count-text]').forEach(function (el) { el.textContent = String(data.count); });
        data.lines.forEach(function (line) {
            var row = document.querySelector('[data-cart-row][data-item-id="' + line.item_id + '"]');
            if (!row) { return; }
            var sub = row.querySelector('[data-subtotal]');
            if (sub) { sub.textContent = TM.rupiah(line.subtotal); }
            var inp = row.querySelector('[data-cart-qty]');
            if (inp) { inp.value = line.quantity; inp.setAttribute('data-prev', String(line.quantity)); }
        });
    }

    document.addEventListener('change', function (ev) {
        var input = ev.target;
        if (!input.matches || !input.matches('[data-cart-qty]')) { return; }
        var row = input.closest('[data-cart-row]');
        if (!row) { return; }
        var prev = input.getAttribute('data-prev') || input.defaultValue;
        var qty = clampQty(input.value);
        input.value = qty;

        TM.api('api/cart.php', { action: 'update', item_id: parseInt(row.getAttribute('data-item-id'), 10), quantity: qty })
            .then(function (res) {
                if (res.handled) { return; }
                if (res.success) {
                    applyCartPayload(res.data);
                } else {
                    input.value = prev; // kembalikan ke jumlah sebelumnya jika server menolak
                    TM.toast(res.message, 'error');
                }
            });
    });

    /* ---- Halaman keranjang: hapus produk ---- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('[data-cart-remove]') : null;
        if (!btn) { return; }
        var row = btn.closest('[data-cart-row]');
        if (!row) { return; }
        btn.disabled = true;
        TM.api('api/cart.php', { action: 'remove', item_id: parseInt(row.getAttribute('data-item-id'), 10) })
            .then(function (res) {
                if (res.handled) { return; }
                if (res.success) {
                    TM.toastLater(res.message, 'success');
                    window.location.reload(); // muat ulang agar ringkasan dan status tombol checkout ikut diperbarui
                } else {
                    btn.disabled = false;
                    TM.toast(res.message, 'error');
                }
            });
    });
})();
