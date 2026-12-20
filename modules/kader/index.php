<?php
require_once '../../config/koneksi.php';
require_login();

$page_title = 'Data Kader';
$role       = $_SESSION['role'];

// Pencarian, Filter & Pagination
$cari          = trim((string)($_GET['cari'] ?? ''));
$filter_satuan = (string)($_GET['satuan'] ?? '');
$allowedSatuan = ['Ansor', 'Banser', 'MDS Rijalul Ansor'];
if (!in_array($filter_satuan, $allowedSatuan, true)) {
    $filter_satuan = '';
}

$filter_desa = ($role === 'ranting')
    ? (int)$_SESSION['id_desa']
    : (int)($_GET['desa'] ?? 0);

$per_page = 20;
$page     = max(1, (int)($_GET['page'] ?? 1));

$searchRes   = $store->searchKader([
    'id_desa' => $filter_desa,
    'satuan'  => $filter_satuan,
    'cari'    => $cari,
], $page, $per_page);

$kader_list  = $searchRes['rows'];
$total_rows  = $searchRes['total'];
$page        = $searchRes['page'];
$total_pages = $searchRes['total_pages'];
$offset      = $searchRes['offset'];

// Daftar desa hanya dibutuhkan untuk filter Admin PAC
$daftar_desa = ($role === 'pac') ? $store->getAllDesa() : [];

$build_page_url = static function (int $targetPage) use ($cari, $filter_desa, $filter_satuan, $role): string {
    $query = ['page' => $targetPage];
    if ($cari !== '') {
        $query['cari'] = $cari;
    }
    if ($filter_satuan !== '') {
        $query['satuan'] = $filter_satuan;
    }
    if ($role === 'pac' && $filter_desa > 0) {
        $query['desa'] = $filter_desa;
    }
    return 'index.php?' . http_build_query($query);
};

$export_query = [];
if ($cari !== '') {
    $export_query['cari'] = $cari;
}
if ($filter_satuan !== '') {
    $export_query['satuan'] = $filter_satuan;
}
if ($role === 'pac' && $filter_desa > 0) {
    $export_query['desa'] = $filter_desa;
}
$export_qs = !empty($export_query) ? '?' . http_build_query($export_query) : '';

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="bg-white rounded-xl shadow-sm p-5">
    <!-- Pintasan Fokus Satuan -->
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="index.php" class="px-3 py-1.5 rounded-full font-bold transition <?= $filter_satuan === '' ? 'bg-emerald-800 text-white' : 'bg-gray-100 text-gray-700 hover:bg-emerald-50 hover:text-emerald-800' ?>">
                Semua Satuan
            </a>
            <a href="index.php?satuan=Ansor<?= ($role === 'pac' && $filter_desa > 0) ? '&desa=' . $filter_desa : '' ?>"
               class="px-3 py-1.5 rounded-full font-bold transition <?= $filter_satuan === 'Ansor' ? 'bg-teal-700 text-white' : 'bg-gray-100 text-gray-700 hover:bg-teal-50 hover:text-teal-800' ?>">
                Fokus Ansor
            </a>
            <a href="index.php?satuan=<?= urlencode('MDS Rijalul Ansor') ?><?= ($role === 'pac' && $filter_desa > 0) ? '&desa=' . $filter_desa : '' ?>"
               class="px-3 py-1.5 rounded-full font-bold transition <?= $filter_satuan === 'MDS Rijalul Ansor' ? 'bg-indigo-700 text-white' : 'bg-gray-100 text-gray-700 hover:bg-indigo-50 hover:text-indigo-800' ?>">
                MDS Rijalul Ansor
            </a>
            <a href="../banser/index.php" class="px-3 py-1.5 rounded-full font-bold bg-amber-100 text-amber-900 hover:bg-amber-200 transition">
                Buka Menu Khusus Banser &rarr;
            </a>
        </div>
        <a href="../kaderisasi/index.php" class="text-xs font-bold text-emerald-700 hover:underline">
            Inventaris Data Kaderisasi &rarr;
        </a>
    </div>

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2 w-full md:w-auto">
            <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari Nama / NIK / NIA..."
                   class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">

            <select name="satuan" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="">-- Semua Satuan --</option>
                <?php foreach ($allowedSatuan as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filter_satuan === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>

            <?php if ($role === 'pac'): ?>
                <select name="desa" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <option value="0">-- Semua Desa --</option>
                    <?php foreach ($daftar_desa as $d): ?>
                        <option value="<?= (int)$d['id_desa'] ?>" <?= $filter_desa === (int)$d['id_desa'] ? 'selected' : '' ?>>
                            <?= e($d['nama_desa']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                Filter
            </button>

            <?php if ($cari !== '' || $filter_satuan !== '' || ($role === 'pac' && $filter_desa > 0)): ?>
                <a href="index.php" class="text-xs text-gray-500 hover:text-gray-800 underline px-2">Reset</a>
            <?php endif; ?>
        </form>

        <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
            <a href="export_csv.php<?= e($export_qs) ?>"
               class="border border-emerald-700 text-emerald-800 hover:bg-emerald-50 text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-lg transition">
                Export Excel (CSV)
            </a>
            <a href="cetak_rekap.php<?= e($export_qs) ?>" target="_blank" rel="noopener noreferrer"
               class="border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm font-semibold px-3.5 py-2 rounded-lg transition">
                Cetak Rekap
            </a>
            <a href="tambah.php" class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs sm:text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition">
                + Input Kader Baru
            </a>
        </div>
    </div>

    <div class="text-xs text-gray-500 mb-3">
        Menampilkan <strong><?= count($kader_list) ?></strong> dari total <strong><?= number_format($total_rows) ?></strong> kader.
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">NIK / NIA</th>
                    <th class="py-3 px-4">Nama Lengkap</th>
                    <th class="py-3 px-4">Ranting / Desa</th>
                    <th class="py-3 px-4">Satuan</th>
                    <th class="py-3 px-4">Kaderisasi</th>
                    <th class="py-3 px-4">No. WA</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!empty($kader_list)): ?>
                    <?php $no = $offset + 1; foreach ($kader_list as $row): ?>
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
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    <?= e($row['satuan']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-800">
                                    <?= e($row['jenjang_kaderisasi']) ?><?= !empty($row['tahun_kaderisasi']) ? ' (' . (int)$row['tahun_kaderisasi'] . ')' : '' ?>
                                </div>
                                <?php if (!empty($row['tempat_kaderisasi'])): ?>
                                    <div class="text-[11px] text-gray-500"><?= e($row['tempat_kaderisasi']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4"><?= e($row['no_wa']) ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="edit.php?id=<?= (int)$row['id_kader'] ?>" class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                    Edit
                                </a>
                                <form method="POST" action="hapus.php" class="inline-block ml-1"
                                      data-confirm="<?= e('Yakin ingin menghapus data kader ' . $row['nama_lengkap'] . '?') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id_kader'] ?>">
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="py-8 text-center text-gray-400">Belum ada data kader yang sesuai.</td>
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
                    <a href="<?= e($build_page_url($page - 1)) ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="<?= e($build_page_url($page + 1)) ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
