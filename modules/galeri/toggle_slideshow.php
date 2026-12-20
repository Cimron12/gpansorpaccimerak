<?php
require_once '../../config/koneksi.php';
require_role('pac');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan perubahan status slideshow tidak valid.');
    redirect_to('modules/galeri/index.php');
}

$id_galeri = (int)($_POST['id'] ?? 0);
if ($id_galeri <= 0) {
    set_flash('error', 'ID foto galeri tidak valid.');
    redirect_to('modules/galeri/index.php');
}

$newState = $store->toggleGaleriSlideshow($id_galeri);
if ($newState === true) {
    set_flash('success', 'Foto sekarang aktif ditampilkan di Slideshow Beranda.');
} elseif ($newState === false) {
    set_flash('info', 'Foto disembunyikan dari Slideshow Beranda (tetap tampil di Galeri Arsip).');
} else {
    set_flash('error', 'Foto galeri tidak ditemukan.');
}

// Kembali ke halaman/filter sebelumnya secara aman (hanya index.php lokal)
$returnUrl = trim((string)($_POST['return_url'] ?? 'index.php'));
if (preg_match('/^index\.php(\?[A-Za-z0-9_=&%\-\+]+)?$/', $returnUrl)) {
    redirect_to('modules/galeri/' . $returnUrl);
}
redirect_to('modules/galeri/index.php');
