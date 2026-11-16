/*
 * TerraMarket - notifications.js
 * Memuat daftar notifikasi dari api/notification.php (GET, JSON) dengan tombol "Muat lebih banyak".
 * Semua teks dimasukkan dengan textContent sehingga aman dari XSS.
 */
(function () {
    'use strict';

    var list = document.querySelector('[data-notif-list]');
    var empty = document.querySelector('[data-notif-empty]');
    var more = document.querySelector('[data-notif-more]');
    if (!list || !more) { return; }

    var page = 0;
    var loading = false;

    function render(item) {
        var li = document.createElement('li');

        var title = document.createElement('p');
        title.className = 'notif-title';
        title.textContent = item.title;

        var text = document.createElement('p');
        text.className = 'notif-text';
        text.textContent = item.message;

        var time = document.createElement('time');
        time.textContent = item.created_at;

        li.appendChild(title);
        li.appendChild(text);
        li.appendChild(time);
        list.appendChild(li);
    }

    function load() {
        if (loading) { return; }
        loading = true;
        more.disabled = true;
        page += 1;

        fetch(TM.url('api/notification.php?action=list&page=' + page), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (res) {
            return res.json().then(function (body) { body.status = res.status; return TM.afterApi(body); });
        }).then(function (body) {
            if (body.handled) { return; }
            if (!body.success) { TM.toast(body.message || 'Notifikasi gagal dimuat.', 'error'); return; }
            body.data.items.forEach(render);
            if (empty) { empty.hidden = body.data.total > 0; }
            more.hidden = !body.data.has_more;
        }).catch(function () {
            TM.toast('Notifikasi gagal dimuat. Periksa koneksi Anda.', 'error');
        }).then(function () {
            loading = false;
            more.disabled = false;
        });
    }

    more.addEventListener('click', load);
    load();
})();
