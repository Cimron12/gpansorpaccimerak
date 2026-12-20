<?php
require_once '../../config/koneksi.php';
require_role('pac');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan hapus foto galeri tidak valid.');
    redirect_to('modules/galeri/index.php');
}

$id_galeri = (int)($_POST['id'] ?? 0);
if ($id_galeri <= 0) {
    set_flash('error', 'ID foto galeri tidak valid.');
    redirect_to('modules/galeri/index.php');
}

$delRes = $store->deleteGaleri($id_galeri);

if (!empty($delRes['deleted'])) {
    if (!empty($delRes['gambar'])) {
        delete_media_file((string)$delRes['gambar'], __DIR__ . '/../../assets/uploads/galeri');
    }
    set_flash('success', 'Foto dokumentasi berhasil dihapus dari galeri!');
} else {
    set_flash('error', 'Foto galeri tidak ditemukan.');
}

redirect_to('modules/galeri/index.php');
