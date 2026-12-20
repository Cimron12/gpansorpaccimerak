<?php
require_once '../../config/koneksi.php';
require_login();

$returnMap = [
    'banser'     => 'modules/banser/index.php',
    'kaderisasi' => 'modules/kaderisasi/index.php',
];
$redirectTarget = $returnMap[(string)($_POST['return'] ?? '')] ?? 'modules/kader/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan hapus tidak valid.');
    redirect_to($redirectTarget);
}

$id_kader = (int)($_POST['id'] ?? 0);
$role     = $_SESSION['role'];

if ($id_kader <= 0) {
    set_flash('error', 'ID kader tidak valid.');
    redirect_to($redirectTarget);
}

$restrictDesa = ($role === 'ranting') ? (int)$_SESSION['id_desa'] : null;
$deleted      = $store->deleteKader($id_kader, $restrictDesa);

if ($deleted) {
    set_flash('success', 'Data kader berhasil dihapus!');
} else {
    set_flash('error', 'Data kader tidak ditemukan atau Anda tidak memiliki akses untuk menghapusnya.');
}

redirect_to($redirectTarget);
