/*
 * TerraMarket - checkout.js
 * Menampilkan panel informasi pembayaran sesuai metode yang dipilih, dan kolom unggah bukti
 * hanya untuk Transfer Bank / E-Wallet (COD tidak memerlukan bukti).
 * Validasi sebenarnya tetap dilakukan di server (api/order.php).
 */
(function () {
    'use strict';

    var radios = document.querySelectorAll('[data-pay-method]');
    var panels = document.querySelectorAll('[data-pay-panel]');
    var proofBox = document.querySelector('[data-proof-box]');
    if (!radios.length) { return; }

    function update() {
        var selected = '';
        radios.forEach(function (r) { if (r.checked) { selected = r.value; } });
        panels.forEach(function (p) { p.hidden = p.getAttribute('data-pay-panel') !== selected; });
        if (proofBox) { proofBox.hidden = !(selected === 'transfer' || selected === 'ewallet'); }
    }

    radios.forEach(function (r) { r.addEventListener('change', update); });
    update();
})();
