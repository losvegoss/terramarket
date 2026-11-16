<?php
/**
 * api/notification.php
 *
 * Endpoint AJAX daftar notifikasi (GET, hanya membaca sehingga tidak perlu token CSRF).
 * Query notifikasi memakai user_id dari session, jadi setiap pengguna hanya menerima notifikasinya sendiri.
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('GET');
$user = api_require_login();

if (($_GET['action'] ?? 'list') !== 'list') {
    json_fail('Aksi tidak dikenal.', 400);
}

$result = notifications_for_user($user['id'], get_int('page', 1, 1, 100000), 10);
$items  = [];
foreach ($result['items'] as $n) {
    $items[] = [
        'id'         => (int) $n['id'],
        'title'      => $n['title'],
        'message'    => $n['message'],
        'created_at' => format_datetime($n['created_at']),
    ];
}
$pg = $result['pagination'];
json_ok('OK', [
    'items'    => $items,
    'page'     => $pg['page'],
    'pages'    => $pg['pages'],
    'total'    => $pg['total'],
    'has_more' => $pg['page'] < $pg['pages'],
]);
