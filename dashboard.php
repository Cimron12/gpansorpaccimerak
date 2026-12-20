<?php
require_once 'config/koneksi.php';
require_login();

$page_title = 'Dashboard';
$role       = $_SESSION['role'];

$scopeDesa    = ($role === 'ranting') ? (int)$_SESSION['id_desa'] : null;
$stats        = $store->getKaderStats($scopeDesa, false);
$total_kader  = $stats['total_kader'];
$total_aktif  = $stats['total_aktif'];
$total_ansor  = $stats['total_ansor'];
$total_banser = $stats['total_banser'];
$total_mds    = $stats['total_mds'];

// Jika PAC, ambil daftar akun ranting, sebaran per desa, serta ringkasan publikasi & galeri
$daftar_ranting  = ($role === 'pac') ? $store->getRantingUsersWithStats() : [];
$sebaran_desa    = ($role === 'pac') ? $store->getKaderSebaranDesa(false) : [];
$total_publikasi = ($role === 'pac') ? $store->getPublikasiList(1, 1)['total'] : 0;
$total_galeri    = ($role === 'pac') ? $store->countGaleri(false) : 0;
$max_kader_desa  = 0;
foreach ($sebaran_desa as $sd) {
    if ($sd['total'] > $max_kader_desa) {
        $max_kader_desa = $sd['total'];
    }
}

require_once 'layouts/admin_header.php';
require_once 'layouts/admin_sidebar.php';
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Total Kader Terdata</p>
        <p class="text-3xl font-extrabold text-emerald-800 mt-1"><?= number_format($total_kader) ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= number_format($total_aktif) ?> berstatus Aktif</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Satuan Ansor</p>
        <p class="text-3xl font-extrabold text-teal-800 mt-1"><?= number_format($total_ansor) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500">
        <p class="text-xs font-semibold text-gray-500 uppercase">Satuan Banser</p>
        <p class="text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($total_banser) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-indigo-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">MDS Rijalul Ansor</p>
        <p class="text-3xl font-extrabold text-indigo-700 mt-1"><?= number_format($total_mds) ?></p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-800 mb-2">Selamat Datang, <?= e($nama_user) ?></h2>
    <p class="text-sm text-gray-600 mb-4">
        <?= $role === 'pac'
            ? 'Anda memiliki akses penuh sebagai Admin PAC untuk memantau dan mengelola data kader seluruh desa di Kecamatan Cimerak, atau masuk otomatis ke akun Ranting tertentu.'
            : 'Anda masuk sebagai Admin Ranting Desa ' . e($nama_desa) . '. Data kader yang Anda tambah, ubah, atau hapus otomatis tercatat di bawah wilayah Ranting ' . e($nama_desa) . '.' ?>
    </p>
    <div class="flex flex-wrap gap-3">
        <a href="modules/kader/index.php" class="inline-block bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            Lihat Data Kader
        </a>
        <a href="modules/banser/index.php" class="inline-block bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            Data Banser
        </a>
        <a href="modules/kaderisasi/index.php" class="inline-block bg-indigo-700 hover:bg-indigo-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            Data Kaderisasi
        </a>
        <a href="modules/kader/tambah.php" class="inline-block bg-amber-400 hover:bg-amber-500 text-emerald-950 text-sm font-bold px-4 py-2 rounded-lg transition">
            + Input Kader Baru
        </a>
        <?php if ($role === 'pac'): ?>
            <a href="modules/galeri/index.php" class="inline-block bg-teal-700 hover:bg-teal-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                Kelola Galeri Masa ke Masa
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($role === 'pac' && !empty($daftar_ranting)): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-emerald-100 mb-6">
        <h3 class="text-base font-bold text-gray-800 mb-1">Akses Cepat ke Akun Admin Ranting</h3>
        <p class="text-xs text-gray-500 mb-4">
            Pilih Ranting untuk langsung masuk sebagai Admin Ranting tersebut tanpa perlu mengetik ulang password. Anda dapat melakukan input, ubah, dan hapus data kader ranting terkait lalu kembali ke akun PAC kapan saja.
        </p>
        <form method="POST" action="modules/users/masuk_ranting.php" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="kader">
            <select name="id_user" required class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none sm:w-72">
                <option value="">-- Pilih Akun Ranting / Desa --</option>
                <?php foreach ($daftar_ranting as $r): ?>
                    <option value="<?= (int)$r['id_user'] ?>">
                        Ranting <?= e($r['nama_desa']) ?> (<?= e($r['username']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold px-5 py-2 rounded-lg transition">
                Masuk Otomatis ke Ranting &rarr;
            </button>
        </form>
    </div>

    <!-- Pantauan Pendataan 11 Ranting & Status Konten Publik -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800">Pantauan Pendataan per 11 Ranting</h3>
                    <p class="text-xs text-gray-500">Ringkasan jumlah kader terdata, komposisi satuan, dan capaian kaderisasi tiap desa.</p>
                </div>
                <a href="modules/kader/cetak_rekap.php" target="_blank" rel="noopener noreferrer"
                   class="text-xs font-bold text-emerald-700 hover:underline">
                    Cetak Rekap PAC &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase">
                            <th class="py-2.5 px-3">Ranting / Desa</th>
                            <th class="py-2.5 px-3 text-center">Ansor</th>
                            <th class="py-2.5 px-3 text-center">Banser</th>
                            <th class="py-2.5 px-3 text-center">MDS</th>
                            <th class="py-2.5 px-3 w-36">Proporsi</th>
                            <th class="py-2.5 px-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($sebaran_desa as $sd): ?>
                            <?php $pct = $max_kader_desa > 0 ? (int)round(($sd['total'] / $max_kader_desa) * 100) : 0; ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-2.5 px-3 font-semibold text-gray-800">
                                    <a href="modules/kader/index.php?desa=<?= (int)$sd['id_desa'] ?>" class="hover:text-emerald-700 hover:underline">
                                        <?= e($sd['nama_desa']) ?>
                                    </a>
                                </td>
                                <td class="py-2.5 px-3 text-center text-teal-800"><?= (int)$sd['ansor'] ?></td>
                                <td class="py-2.5 px-3 text-center text-amber-700"><?= (int)$sd['banser'] ?></td>
                                <td class="py-2.5 px-3 text-center text-indigo-700"><?= (int)$sd['mds'] ?></td>
                                <td class="py-2.5 px-3">
                                    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                                        <div class="bg-emerald-600 h-2 rounded-full" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-extrabold text-emerald-900"><?= number_format($sd['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Galeri Masa ke Masa</p>
                <p class="text-3xl font-extrabold text-emerald-800 mt-1"><?= number_format($total_galeri) ?> <span class="text-xs font-medium text-gray-400">foto</span></p>
                <a href="modules/galeri/tambah.php" class="inline-block mt-3 text-xs font-bold text-emerald-700 hover:underline">
                    + Upload Foto Dokumentasi &rarr;
                </a>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase">Publikasi &amp; Berita Terbit</p>
                <p class="text-3xl font-extrabold text-teal-800 mt-1"><?= number_format($total_publikasi) ?> <span class="text-xs font-medium text-gray-400">artikel</span></p>
                <a href="modules/publikasi/tambah.php" class="inline-block mt-3 text-xs font-bold text-teal-700 hover:underline">
                    + Tulis Publikasi Baru &rarr;
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'layouts/admin_footer.php'; ?>
