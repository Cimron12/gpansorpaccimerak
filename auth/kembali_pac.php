<?php
require_once '../config/koneksi.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Permintaan kembali ke akun PAC tidak valid.');
    redirect_to('dashboard.php');
}

if (!is_impersonating()) {
    redirect_to('dashboard.php');
}

$pacId   = (int)$_SESSION['impersonator']['id_user'];
$pacUser = $store->findUserById($pacId, 'pac');

if (!$pacUser) {
    session_destroy();
    redirect_to('auth/login.php');
}

$prevRanting = $_SESSION['nama_desa'] ?? 'Ranting';

session_regenerate_id(true);
unset($_SESSION['impersonator']);

$_SESSION['id_user']      = (int)$pacUser['id_user'];
$_SESSION['username']     = $pacUser['username'];
$_SESSION['nama_lengkap'] = $pacUser['nama_lengkap'];
$_SESSION['role']         = 'pac';
$_SESSION['id_desa']      = $pacUser['id_desa'] !== null ? (int)$pacUser['id_desa'] : null;
$_SESSION['nama_desa']    = $pacUser['nama_desa'] ?? 'PAC Cimerak';
$_SESSION['_csrf_token']  = bin2hex(random_bytes(32));

set_flash('success', "Berhasil keluar dari akun Ranting {$prevRanting} dan kembali ke akun Admin PAC.");
redirect_to('modules/users/index.php');
