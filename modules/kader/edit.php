<?php
require_once '../../config/koneksi.php';
require_login();

$page_title = 'Edit Data Kader';
$role       = $_SESSION['role'];

$id_kader = (int)($_GET['id'] ?? 0);
if ($id_kader <= 0) {
    redirect_to('modules/kader/index.php');
}

$kader = $store->findKaderById($id_kader);

// Cek keberadaan data & isolasi hak akses Ranting sebelum mengirim output HTML
if (!$kader || ($role === 'ranting' && (int)$kader['id_desa'] !== (int)$_SESSION['id_desa'])) {
    set_flash('error', 'Data kader tidak ditemukan atau Anda tidak memiliki akses.');
    redirect_to('modules/kader/index.php');
}

$allowedPendidikan = ['SD', 'SMP/MTs', 'SMA/SMK/MA', 'D3', 'S1', 'S2/S3', 'Pesantren'];
$allowedSatuan     = ['Ansor', 'Banser', 'MDS Rijalul Ansor'];
$allowedJenjang    = ['Belum Kaderisasi', 'PKD', 'Diklatsar', 'PKL', 'Susbalan', 'PKN', 'Susbanpim'];
$allowedStatus     = ['Aktif', 'Tidak Aktif'];

$returnTarget = (string)($_REQUEST['return'] ?? '');
$returnMap    = [
    'banser'     => 'modules/banser/index.php',
    'kaderisasi' => 'modules/kaderisasi/index.php',
];
$backHref      = isset($returnMap[$returnTarget]) ? '../../' . $returnMap[$returnTarget] : 'index.php';
$daftar_tempat = $store->getKaderisasiPlaces();

$daftar_desa  = [];
$validDesaIds = [];
if ($role === 'pac') {
    $daftar_desa = $store->getAllDesa();
    foreach ($daftar_desa as $d) {
        $validDesaIds[(int)$d['id_desa']] = true;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $nia              = trim((string)($_POST['nia'] ?? '')) ?: null;
        $nik              = trim((string)($_POST['nik'] ?? ''));
        $nama_lengkap     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $tempat_lahir     = trim((string)($_POST['tempat_lahir'] ?? ''));
        $tanggal_lahir    = trim((string)($_POST['tanggal_lahir'] ?? ''));
        $no_wa            = trim((string)($_POST['no_wa'] ?? ''));
        $dusun_alamat     = trim((string)($_POST['dusun_alamat'] ?? ''));
        $pendidikan       = (string)($_POST['pendidikan_terakhir'] ?? 'SMA/SMK/MA');
        $pekerjaan        = trim((string)($_POST['pekerjaan'] ?? ''));
        $satuan            = (string)($_POST['satuan'] ?? 'Ansor');
        $jenjang           = (string)($_POST['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
        $tahun_raw         = trim((string)($_POST['tahun_kaderisasi'] ?? ''));
        $tahun_kaderisasi  = $tahun_raw !== '' ? (int)$tahun_raw : null;
        $tempat_kaderisasi = trim((string)($_POST['tempat_kaderisasi'] ?? ''));
        $status_aktif      = (string)($_POST['status_aktif'] ?? 'Aktif');
        $id_desa          = ($role === 'ranting')
            ? (int)$_SESSION['id_desa']
            : (int)($_POST['id_desa'] ?? 0);

        $currentYear = (int)date('Y');

        if (strlen($nik) !== 16 || !ctype_digit($nik)) {
            $error = 'NIK harus terdiri dari 16 digit angka.';
        } elseif ($nama_lengkap === '' || $no_wa === '' || $tempat_lahir === '' || $dusun_alamat === '') {
            $error = 'Nama lengkap, No. WhatsApp, Tempat Lahir, dan Dusun/Alamat wajib diisi.';
        } elseif (!is_valid_date($tanggal_lahir)) {
            $error = 'Format Tanggal Lahir tidak valid.';
        } elseif ($id_desa <= 0 || ($role === 'pac' && !isset($validDesaIds[$id_desa]))) {
            $error = 'Ranting / Desa tidak valid.';
        } elseif (!in_array($pendidikan, $allowedPendidikan, true)) {
            $error = 'Pilihan pendidikan terakhir tidak valid.';
        } elseif (!in_array($satuan, $allowedSatuan, true)) {
            $error = 'Pilihan satuan tidak valid.';
        } elseif (!in_array($jenjang, $allowedJenjang, true)) {
            $error = 'Pilihan jenjang kaderisasi tidak valid.';
        } elseif (!in_array($status_aktif, $allowedStatus, true)) {
            $error = 'Status keaktifan tidak valid.';
        } elseif ($tahun_kaderisasi !== null && ($tahun_kaderisasi < 1980 || $tahun_kaderisasi > $currentYear)) {
            $error = "Tahun kaderisasi harus berada di antara 1980 dan {$currentYear}.";
        } else {
            $restrictDesa = ($role === 'ranting') ? (int)$_SESSION['id_desa'] : null;
            $updRes = $store->updateKader($id_kader, [
                'nia'                 => $nia,
                'nik'                 => $nik,
                'nama_lengkap'        => $nama_lengkap,
                'tempat_lahir'        => $tempat_lahir,
                'tanggal_lahir'       => $tanggal_lahir,
                'no_wa'               => $no_wa,
                'dusun_alamat'        => $dusun_alamat,
                'pendidikan_terakhir' => $pendidikan,
                'pekerjaan'           => $pekerjaan,
                'id_desa'             => $id_desa,
                'satuan'              => $satuan,
                'jenjang_kaderisasi'  => $jenjang,
                'tahun_kaderisasi'    => $tahun_kaderisasi,
                'tempat_kaderisasi'   => $tempat_kaderisasi,
                'status_aktif'        => $status_aktif,
            ], $restrictDesa);

            if (!empty($updRes['ok'])) {
                set_flash('success', 'Data kader berhasil diperbarui!');
                redirect_to($returnMap[$returnTarget] ?? 'modules/kader/index.php');
            }

            $error = $updRes['error'] ?? 'Terjadi kesalahan saat memperbarui data kader.';
        }
    }
}

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="max-w-4xl bg-white rounded-xl shadow-sm p-6">
    <?php if ($error !== ''): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-5">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-5">
        <?= csrf_field() ?>
        <?php if ($returnTarget !== ''): ?>
            <input type="hidden" name="return" value="<?= e($returnTarget) ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">NIK (16 Digit) *</label>
                <input type="text" name="nik" maxlength="16" pattern="\d{16}" required value="<?= e($_POST['nik'] ?? $kader['nik']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">NIA (Opsional)</label>
                <input type="text" name="nia" value="<?= e($_POST['nia'] ?? $kader['nia']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama_lengkap" required value="<?= e($_POST['nama_lengkap'] ?? $kader['nama_lengkap']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">No. WhatsApp *</label>
                <input type="text" name="no_wa" required value="<?= e($_POST['no_wa'] ?? $kader['no_wa']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tempat Lahir *</label>
                <input type="text" name="tempat_lahir" required value="<?= e($_POST['tempat_lahir'] ?? $kader['tempat_lahir']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Lahir *</label>
                <input type="date" name="tanggal_lahir" required value="<?= e($_POST['tanggal_lahir'] ?? $kader['tanggal_lahir']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Pendidikan Terakhir</label>
                <select name="pendidikan_terakhir" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php $cur_p = $_POST['pendidikan_terakhir'] ?? $kader['pendidikan_terakhir']; ?>
                    <?php foreach ($allowedPendidikan as $p): ?>
                        <option value="<?= e($p) ?>" <?= $cur_p === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Pekerjaan</label>
                <input type="text" name="pekerjaan" value="<?= e($_POST['pekerjaan'] ?? $kader['pekerjaan']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Dusun / Alamat Lengkap *</label>
            <textarea name="dusun_alamat" rows="2" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"><?= e($_POST['dusun_alamat'] ?? $kader['dusun_alamat']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 pt-2 border-t border-gray-100">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Ranting / Desa *</label>
                <?php if ($role === 'ranting'): ?>
                    <input type="text" value="<?= e($nama_desa) ?>" disabled class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg text-sm text-gray-600">
                <?php else: ?>
                    <?php $cur_d = (int)($_POST['id_desa'] ?? $kader['id_desa']); ?>
                    <select name="id_desa" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                        <?php foreach ($daftar_desa as $d): ?>
                            <option value="<?= (int)$d['id_desa'] ?>" <?= $cur_d === (int)$d['id_desa'] ? 'selected' : '' ?>>
                                <?= e($d['nama_desa']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Satuan</label>
                <?php $cur_s = $_POST['satuan'] ?? $kader['satuan']; ?>
                <select name="satuan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedSatuan as $s): ?>
                        <option value="<?= e($s) ?>" <?= $cur_s === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Jenjang Kaderisasi</label>
                <?php $cur_j = $_POST['jenjang_kaderisasi'] ?? $kader['jenjang_kaderisasi']; ?>
                <select name="jenjang_kaderisasi" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedJenjang as $j): ?>
                        <option value="<?= e($j) ?>" <?= $cur_j === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tahun Kaderisasi</label>
                <input type="number" name="tahun_kaderisasi" min="1980" max="<?= date('Y') ?>" value="<?= e($_POST['tahun_kaderisasi'] ?? $kader['tahun_kaderisasi']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Status Keaktifan</label>
                <?php $cur_st = $_POST['status_aktif'] ?? ($kader['status_aktif'] ?? 'Aktif'); ?>
                <select name="status_aktif" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedStatus as $st): ?>
                        <option value="<?= e($st) ?>" <?= $cur_st === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Tempat / Lokasi Kaderisasi (Opsional)</label>
            <input type="text" name="tempat_kaderisasi" list="daftar-tempat-kaderisasi" value="<?= e($_POST['tempat_kaderisasi'] ?? ($kader['tempat_kaderisasi'] ?? '')) ?>"
                   placeholder="Contoh: Ponpes Al-Hidayah Cimerak / Desa Masawah / PC Pangandaran"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            <datalist id="daftar-tempat-kaderisasi">
                <?php foreach ($daftar_tempat as $tp): ?>
                    <option value="<?= e($tp) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>

        <div class="flex justify-end gap-3 pt-4">
            <a href="<?= e($backHref) ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-6 py-2 rounded-lg shadow transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
