<?php
/**
 * api/waste.php
 *
 * Endpoint AJAX penjualan sampah.
 *  - submit  : Customer mengirim pengajuan (multipart: ada foto JPG).
 *  - approve : Admin menyetujui (status otomatis menjadi "Selesai").
 *  - reject  : Admin menolak dengan alasan wajib.
 * Tidak ada aksi untuk mengubah harga atau tarif: harga selalu dihitung otomatis oleh sistem.
 */
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';

api_require_method('POST');
$user = api_require_login();
api_require_csrf();
$in     = api_input();
$action = input_str($in, 'action', 40);

switch ($action) {
    case 'submit':
        if ($user['role'] !== 'customer') {
            json_fail('Akses ditolak.', 403);
        }
        $categoryId  = input_int($in, 'category_id');
        $description = input_str($in, 'description', 1000, true);
        $rawWeight   = (isset($in['weight']) && is_scalar($in['weight'])) ? (string) $in['weight'] : '';
        $weight      = waste_parse_weight($rawWeight);

        if ($categoryId === null) {
            json_fail('Pilih kategori sampah terlebih dahulu.', 422);
        }
        if (mb_strlen($description) < 5) {
            json_fail('Deskripsi minimal 5 karakter.', 422);
        }
        if ($weight === null) {
            json_fail('Berat harus berupa angka antara 0,01 dan 1000 kg (maksimal 2 angka di belakang koma).', 422);
        }
        if (!has_uploaded_file('photo')) {
            json_fail('Foto sampah wajib diunggah.', 422);
        }

        // Foto hanya JPG/JPEG, divalidasi di server (ekstensi, tipe asli, dan isi gambar).
        $photo = save_uploaded_image($_FILES['photo'], UPLOAD_JPEG_ONLY, (int) cfg('max_waste_photo_bytes'), 'waste');
        try {
            $id = waste_submit($user['id'], $user['name'], $categoryId, $description, $weight, $photo);
        } catch (Throwable $e) {
            delete_uploaded_file('waste', $photo);   // jangan tinggalkan file yatim jika database gagal
            throw $e;
        }
        json_ok('Pengajuan sampah berhasil dikirim dan menunggu verifikasi.', ['id' => $id, 'redirect' => url('customer/waste.php')]);

    case 'approve':
    case 'reject':
        if ($user['role'] !== 'admin') {
            json_fail('Akses ditolak.', 403);
        }
        $id = input_int($in, 'id');
        if ($id === null) {
            json_fail('ID pengajuan tidak valid.', 422);
        }
        $approve = $action === 'approve';
        waste_review($id, $user['id'], $approve, input_str($in, 'note', 300));
        json_ok($approve ? 'Pengajuan #' . $id . ' disetujui dan diselesaikan.' : 'Pengajuan #' . $id . ' ditolak.');

    default:
        json_fail('Aksi tidak dikenal.', 400);
}
