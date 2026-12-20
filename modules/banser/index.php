<?php
require_once '../../config/koneksi.php';
require_login();

$page_title = 'Data Khusus Banser';
$role       = $_SESSION['role'];

$allowedJenjang = ['Diklatsar', 'Susbalan', 'Susbanpim', 'PKD', 'PKL', 'PKN', 'Belum Kaderisasi'];

$cari           = trim((string)($_GET['cari'] ?? ''));
$filter_jenjang = (string)($_GET['jenjang'] ?? '');
$filter_tahun   = trim((string)($_GET['tahun'] ?? ''));
$filter_tempat  = trim((string)($_GET['tempat'] ?? ''));

if (!in_array($filter_jenjang, $allowedJenjang, true)) {
    $filter_jenjang = '';
}

$filter_desa = ($role === 'ranting')
    ? (int)$_SESSION['id_desa']
    : (int)($_GET['desa'] ?? 0);

$scopeDesa = ($role === 'ranting') ? (int)$_SESSION['id_desa'] : ($filter_desa > 0 ? $filter_desa : null);

// Hitung statistik khusus Banser pada cakupan wilayah aktif
$allBanser = $store->getAllKaderForExport([
    'id_desa' => $filter_desa,
    'satuan'  => 'Banser',
]);
$banser_total     = count($allBanser);
$banser_aktif     = 0;
$banser_diklatsar = 0;
$banser_lanjutan  = 0;
$banser_belum     = 0;

foreach ($allBanser as $b) {
    if (($b['status_aktif'] ?? 'Aktif') === 'Aktif') {
        $banser_aktif++;
    }
    $j = (string)($b['jenjang_kaderisasi'] ?? 'Belum Kaderisasi');
    if ($j === 'Diklatsar') {
        $banser_diklatsar++;
    } elseif ($j === 'Susbalan' || $j === 'Susbanpim') {
        $banser_lanjutan++;
    } elseif ($j === '' || $j === 'Belum Kaderisasi') {
        $banser_belum++;
    }
}

$daftar_tahun  = $store->getKaderisasiYears($scopeDesa, 'Banser');
$daftar_tempat = $store->getKaderisasiPlaces($scopeDesa, 'Banser');
$daftar_desa   = ($role === 'pac') ? $store->getAllDesa() : [];

$per_page = 20;
$page     = max(1, (int)($_GET['page'] ?? 1));

$searchRes = $store->searchKader([
    'id_desa'           => $filter_desa,
    'satuan'            => 'Banser',
    'jenjang'           => $filter_jenjang,
    'tahun_kaderisasi'  => $filter_tahun,
    'tempat_kaderisasi' => $filter_tempat,
    'cari'              => $cari,
], $page, $per_page);

$banser_list = $searchRes['rows'];
$total_rows  = $searchRes['total'];
$page        = $searchRes['page'];
$total_pages = $searchRes['total_pages'];
$offset      = $searchRes['offset'];

$build_query = static function (int $targetPage) use ($cari, $filter_desa, $filter_jenjang, $filter_tahun, $filter_tempat, $role): array {
    $q = [];
    if ($cari !== '') $q['cari'] = $cari;
    if ($filter_jenjang !== '') $q['jenjang'] = $filter_jenjang;
    if ($filter_tahun !== '') $q['tahun'] = $filter_tahun;
    if ($filter_tempat !== '') $q['tempat'] = $filter_tempat;
    if ($role === 'pac' && $filter_desa > 0) $q['desa'] = $filter_desa;
    if ($targetPage > 1) $q['page'] = $targetPage;
    return $q;
};

$exportQuery           = $build_query(1);
$exportQuery['satuan'] = 'Banser';
$exportQs              = '?' . http_build_query($exportQuery);

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<!-- Banner Identitas Fokus Banser -->
<div class="bg-gradient-to-r from-emerald-950 via-emerald-900 to-amber-900/90 text-white rounded-xl shadow-sm p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <span class="inline-block text-[11px] font-extrabold uppercase tracking-widest bg-amber-400 text-emerald-950 px-2.5 py-0.5 rounded-full mb-1.5">
            Satkoryon Banser Cimerak
        </span>
        <h2 class="text-lg sm:text-xl font-extrabold">Inventaris Khusus Personel Banser</h2>
        <p class="text-xs text-emerald-100 mt-0.5">
            Halaman fokus pendataan kader Banser (Diklatsar, Susbalan, Susbanpim) terpisah dari satuan Ansor agar koordinasi personel lebih tertata.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
        <a href="../kader/tambah.php?satuan=Banser&return=banser"
           class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs sm:text-sm font-extrabold px-4 py-2.5 rounded-lg shadow transition">
            + Input Personel Banser
        </a>
    </div>
</div>

<!-- Ringkasan Statistik Banser -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500">
        <p class="text-xs font-semibold text-gray-500 uppercase">Total Personel Banser</p>
        <p class="text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($banser_total) ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= number_format($banser_aktif) ?> berstatus Aktif</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Lulus Diklatsar</p>
        <p class="text-3xl font-extrabold text-emerald-800 mt-1"><?= number_format($banser_diklatsar) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-700">
        <p class="text-xs font-semibold text-gray-500 uppercase">Susbalan &amp; Susbanpim</p>
        <p class="text-3xl font-extrabold text-teal-800 mt-1"><?= number_format($banser_lanjutan) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-gray-400">
        <p class="text-xs font-semibold text-gray-500 uppercase">Belum Diklatsar</p>
        <p class="text-3xl font-extrabold text-gray-700 mt-1"><?= number_format($banser_belum) ?></p>
    </div>
</div>

<!-- Filter & Tabel Personel Banser -->
<div class="bg-white rounded-xl shadow-sm p-5">
    <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
            <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari Nama / NIK / NIA / Tempat..."
                   class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">

            <select name="jenjang" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                <option value="">-- Semua Jenjang --</option>
                <?php foreach ($allowedJenjang as $j): ?>
                    <option value="<?= e($j) ?>" <?= $filter_jenjang === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="tahun" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                <option value="">-- Semua Tahun --</option>
                <?php foreach ($daftar_tahun as $th): ?>
                    <option value="<?= (int)$th ?>" <?= $filter_tahun === (string)$th ? 'selected' : '' ?>>Tahun <?= (int)$th ?></option>
                <?php endforeach; ?>
                <option value="empty" <?= $filter_tahun === 'empty' ? 'selected' : '' ?>>Tahun Belum Diisi</option>
            </select>

            <?php if (!empty($daftar_tempat)): ?>
                <select name="tempat" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none max-w-[190px]">
                    <option value="">-- Semua Tempat --</option>
                    <?php foreach ($daftar_tempat as $tp): ?>
                        <option value="<?= e($tp) ?>" <?= strcasecmp($filter_tempat, $tp) === 0 ? 'selected' : '' ?>><?= e($tp) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <?php if ($role === 'pac'): ?>
                <select name="desa" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    <option value="0">-- Semua Ranting --</option>
                    <?php foreach ($daftar_desa as $d): ?>
                        <option value="<?= (int)$d['id_desa'] ?>" <?= $filter_desa === (int)$d['id_desa'] ? 'selected' : '' ?>>
                            <?= e($d['nama_desa']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit" class="bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                Filter
            </button>

            <?php if ($cari !== '' || $filter_jenjang !== '' || $filter_tahun !== '' || $filter_tempat !== '' || ($role === 'pac' && $filter_desa > 0)): ?>
                <a href="index.php" class="text-xs text-gray-500 hover:text-gray-800 underline px-1">Reset</a>
            <?php endif; ?>
        </form>

        <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
            <a href="../kader/export_csv.php<?= e($exportQs) ?>"
               class="border border-emerald-700 text-emerald-800 hover:bg-emerald-50 text-xs sm:text-sm font-semibold px-3 py-2 rounded-lg transition">
                Export Excel Banser
            </a>
            <a href="../kader/cetak_rekap.php<?= e($exportQs) ?>" target="_blank" rel="noopener noreferrer"
               class="border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm font-semibold px-3 py-2 rounded-lg transition">
                Cetak Rekap Banser
            </a>
        </div>
    </div>

    <div class="text-xs text-gray-500 mb-3">
        Menampilkan <strong><?= count($banser_list) ?></strong> dari total <strong><?= number_format($total_rows) ?></strong> personel Banser.
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-amber-50/70 border-b border-amber-200 text-gray-700 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">NIK / NIA</th>
                    <th class="py-3 px-4">Nama Personel</th>
                    <th class="py-3 px-4">Ranting / Desa</th>
                    <th class="py-3 px-4">Kaderisasi &amp; Tempat</th>
                    <th class="py-3 px-4">No. WA</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!empty($banser_list)): ?>
                    <?php $no = $offset + 1; foreach ($banser_list as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4"><?= $no++ ?></td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-900"><?= e($row['nik']) ?></div>
                                <?php if (!empty($row['nia'])): ?>
                                    <div class="text-xs text-gray-400">NIA: <?= e($row['nia']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 font-semibold text-gray-900">
                                <?= e($row['nama_lengkap']) ?>
                                <?php if (($row['status_aktif'] ?? 'Aktif') === 'Tidak Aktif'): ?>
                                    <span class="ml-1 text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4"><?= e($row['nama_desa']) ?></td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                                        <?= e($row['jenjang_kaderisasi']) ?>
                                    </span>
                                    <?php if (!empty($row['tahun_kaderisasi'])): ?>
                                        <span class="text-xs font-bold text-gray-700">(<?= (int)$row['tahun_kaderisasi'] ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($row['tempat_kaderisasi'])): ?>
                                    <div class="text-[11px] text-gray-500 mt-0.5"><?= e($row['tempat_kaderisasi']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap"><?= e($row['no_wa']) ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="../kader/edit.php?id=<?= (int)$row['id_kader'] ?>&return=banser"
                                   class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                    Edit
                                </a>
                                <form method="POST" action="../kader/hapus.php" class="inline-block ml-1"
                                      data-confirm="<?= e('Yakin ingin menghapus data personel Banser ' . $row['nama_lengkap'] . '?') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id_kader'] ?>">
                                    <input type="hidden" name="return" value="banser">
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="py-10 text-center text-gray-400">
                            Belum ada data personel Banser yang sesuai. Klik <strong>+ Input Personel Banser</strong> untuk menambahkan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="mt-5 pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-sm">
            <span class="text-xs text-gray-500">Halaman <?= $page ?> dari <?= $total_pages ?></span>
            <div class="flex items-center gap-1">
                <?php if ($page > 1): ?>
                    <a href="index.php?<?= e(http_build_query($build_query($page - 1))) ?>"
                       class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="index.php?<?= e(http_build_query($build_query($page + 1))) ?>"
                       class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
