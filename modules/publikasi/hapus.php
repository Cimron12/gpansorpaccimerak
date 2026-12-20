<?php
require_once '../../config/koneksi.php';
require_role('pac');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan hapus publikasi tidak valid.');
    redirect_to('modules/publikasi/index.php');
}

$id_berita = (int)($_POST['id'] ?? 0);
if ($id_berita <= 0) {
    set_flash('error', 'ID publikasi tidak valid.');
    redirect_to('modules/publikasi/index.php');
}

$delRes = $store->deletePublikasi($id_berita);

if (!empty($delRes['deleted'])) {
    if (!empty($delRes['gambar'])) {
        $file_path = __DIR__ . '/../../assets/uploads/' . basename((string)$delRes['gambar']);
        if (is_file($file_path)) {
            @unlink($file_path);
        }
    }
    set_flash('success', 'Publikasi berhasil dihapus!');
} else {
    set_flash('error', 'Publikasi tidak ditemukan.');
}

redirect_to('modules/publikasi/index.php');
