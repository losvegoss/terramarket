<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
$user = api_require_login();
api_require_csrf();
$in     = api_input();
$action = input_str($in, 'action', 40);

switch ($action) {
    case 'checkout':
        if ($user['role'] !== 'customer') {
            json_fail('Akses ditolak.', 403);
        }

        $recipient = input_str($in, 'recipient_name', 100);
        $phone     = normalize_phone(input_str($in, 'recipient_phone', 30));
        $address   = input_str($in, 'shipping_address', 500, true);
        $method    = input_str($in, 'payment_method', 20);

        $error = validate_name($recipient) ?? validate_phone($phone) ?? validate_address($address);
        if ($error === null && !isset(PAYMENT_METHODS[$method])) {
            $error = 'Pilih metode pembayaran terlebih dahulu.';
        }
        if ($error !== null) {
            json_fail($error, 422);
        }

        $proof = null;
        if ($method !== 'cod') {
            if (!has_uploaded_file('proof')) {
                json_fail('Bukti pembayaran wajib diunggah untuk metode transfer bank atau e-wallet.', 422);
            }
            $proof = save_uploaded_image($_FILES['proof'], UPLOAD_JPEG_PNG, (int) cfg('max_payment_proof_bytes'), 'payments');
        }

        try {
            $orderId = order_create($user['id'], $user['name'], $recipient, $phone, $address, $method, $proof);
        } catch (Throwable $e) {
            delete_uploaded_file('payments', $proof);
            throw $e;
        }
        json_ok('Pesanan berhasil dibuat. Admin akan segera memverifikasinya.', [
            'order_id' => $orderId,
            'redirect' => url('customer/orders.php'),
        ]);

    case 'update_status':
        if ($user['role'] !== 'admin') {
            json_fail('Akses ditolak.', 403);
        }
        $orderId = input_int($in, 'order_id');
        $status  = input_str($in, 'status', 40);
        $note    = input_str($in, 'note', 300);
        if ($orderId === null) {
            json_fail('ID pesanan tidak valid.', 422);
        }
        order_change_status($orderId, $status, $user['id'], $note);
        json_ok('Status pesanan diubah menjadi "' . $status . '".');

    default:
        json_fail('Aksi tidak dikenal.', 400);
}
