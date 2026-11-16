/*
 * TerraMarket - waste.js
 * Perkiraan harga penjualan sampah (berat x tarif per kg) sebagai bantuan tampilan saja.
 * Harga resmi dihitung ulang oleh server (includes/waste.php) dan tidak pernah diambil dari browser.
 */
(function () {
    'use strict';

    var category = document.querySelector('[data-waste-category]');
    var weight = document.querySelector('[data-waste-weight]');
    var output = document.querySelector('[data-waste-price]');
    if (!category || !weight || !output) { return; }

    function update() {
        var opt = category.options[category.selectedIndex];
        var rate = opt ? parseInt(opt.getAttribute('data-rate'), 10) || 0 : 0;
        var raw = String(weight.value).trim().replace(',', '.');
        var valid = /^\d{1,4}(\.\d{1,2})?$/.test(raw);
        if (!valid || rate === 0) { output.textContent = TM.rupiah(0); return; }
        var hundredths = Math.round(parseFloat(raw) * 100);
        output.textContent = TM.rupiah(Math.round(hundredths * rate / 100));
    }

    category.addEventListener('change', update);
    weight.addEventListener('input', update);
    var form = category.closest('form');
    if (form) { form.addEventListener('tm:reset', function () { window.setTimeout(update, 0); }); }
    update();
})();
