<?php
/**
 * api/payment.php
 *
 * Endpoint AJAX verifikasi pembayaran - HANYA Admin.
 *  - approve : menyetujui bukti transfer/e-wallet atau mengonfirmasi pesanan COD (stok dikurangi di sini).
 *  - reject  : menolak dengan alasan wajib; pesanan menjadi "Dibatalkan" dan Customer diberi notifikasi.
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
$admin = api_require_admin();
api_require_csrf();
$in      = api_input();
$action  = input_str($in, 'action', 40);
$orderId = input_int($in, 'order_id');
if ($orderId === null) {
    json_fail('ID pesanan tidak valid.', 422);
}

switch ($action) {
    case 'approve':
        order_approve_payment($orderId, $admin['id']);
        json_ok('Pembayaran pesanan #' . $orderId . ' berhasil diverifikasi.');

    case 'reject':
        order_reject_payment($orderId, $admin['id'], input_str($in, 'note', 300));
        json_ok('Pembayaran pesanan #' . $orderId . ' ditolak dan Customer telah diberi tahu.');

    default:
        json_fail('Aksi tidak dikenal.', 400);
}
