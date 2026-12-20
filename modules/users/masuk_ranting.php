<?php
require_once '../../config/koneksi.php';

// Hanya Admin PAC asli yang boleh masuk otomatis ke akun Ranting
require_role('pac');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan tidak valid. Silakan coba lagi.');
    redirect_to('modules/users/index.php');
}

$target_id = (int)($_POST['id_user'] ?? 0);
if ($target_id <= 0) {
    set_flash('error', 'Akun ranting tidak valid.');
    redirect_to('modules/users/index.php');
}

$target = $store->findUserById($target_id, 'ranting');

if (!$target || empty($target['id_desa'])) {
    set_flash('error', 'Akun Admin Ranting tidak ditemukan atau belum terhubung ke desa.');
    redirect_to('modules/users/index.php');
}

// Simpan identitas Admin PAC asli agar bisa kembali dengan 1 klik tanpa login ulang
$pacSession = [
    'id_user'      => (int)$_SESSION['id_user'],
    'username'     => $_SESSION['username'],
    'nama_lengkap' => $_SESSION['nama_lengkap'],
    'role'         => 'pac',
    'id_desa'      => $_SESSION['id_desa'] ?? null,
    'nama_desa'    => $_SESSION['nama_desa'] ?? 'PAC Cimerak',
];

session_regenerate_id(true);

$_SESSION['impersonator'] = $pacSession;
$_SESSION['id_user']      = (int)$target['id_user'];
$_SESSION['username']     = $target['username'];
$_SESSION['nama_lengkap'] = $target['nama_lengkap'];
$_SESSION['role']         = 'ranting';
$_SESSION['id_desa']      = (int)$target['id_desa'];
$_SESSION['nama_desa']    = $target['nama_desa'] ?? ('Desa #' . $target['id_desa']);
$_SESSION['_csrf_token']  = bin2hex(random_bytes(32));

set_flash(
    'info',
    'Anda sekarang masuk sebagai Admin Ranting ' . $_SESSION['nama_desa']
    . ' (' . $_SESSION['username'] . '). Anda dapat menambah, mengubah, dan menghapus data kader ranting ini.'
);

$tujuan = $_POST['redirect'] ?? 'dashboard';
if ($tujuan === 'kader') {
    redirect_to('modules/kader/index.php');
}
redirect_to('dashboard.php');
