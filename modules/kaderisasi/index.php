<?php
require_once '../../config/koneksi.php';
require_login();

$page_title = 'Data Kaderisasi';
$role       = $_SESSION['role'];

$allowedSatuan  = ['Ansor', 'Banser', 'MDS Rijalul Ansor'];
$allowedJenjang = ['PKD', 'Diklatsar', 'PKL', 'Susbalan', 'PKN', 'Susbanpim', 'Belum Kaderisasi'];

$cari           = trim((string)($_GET['cari'] ?? ''));
$filter_satuan  = (string)($_GET['satuan'] ?? '');
$filter_jenjang = (string)($_GET['jenjang'] ?? '');
$filter_tahun   = trim((string)($_GET['tahun'] ?? ''));
$filter_tempat  = trim((string)($_GET['tempat'] ?? ''));
// Default hanya tampilkan yang sudah kaderisasi kecuali admin memilih "Belum Kaderisasi" atau "semua"
$mode_tampil    = (string)($_GET['mode'] ?? 'terkader');
if (!in_array($mode_tampil, ['terkader', 'semua'], true)) {
    $mode_tampil = 'terkader';
}

if (!in_array($filter_satuan, $allowedSatuan, true)) {
    $filter_satuan = '';
}
if (!in_array($filter_jenjang, $allowedJenjang, true)) {
    $filter_jenjang = '';
}
if ($filter_jenjang === 'Belum Kaderisasi') {
    $mode_tampil = 'semua';
}

$filter_desa = ($role === 'ranting')
    ? (int)$_SESSION['id_desa']
    : (int)($_GET['desa'] ?? 0);

$scopeDesa      = ($role === 'ranting') ? (int)$_SESSION['id_desa'] : ($filter_desa > 0 ? $filter_desa : null);
$jenjangStats   = $store->getKaderJenjangStats($scopeDesa, false);
$total_terkader = $jenjangStats['total_terkaderisasi'];
$total_belum    = (int)($jenjangStats['jenjang']['Belum Kaderisasi'] ?? 0);

$daftar_tahun  = $store->getKaderisasiYears($scopeDesa);
$daftar_tempat = $store->getKaderisasiPlaces($scopeDesa);
$kaderGroups   = $store->getKaderisasiGroups($scopeDesa, $filter_satuan !== '' ? $filter_satuan : null);
$daftar_desa   = ($role === 'pac') ? $store->getAllDesa() : [];

$per_page = 20;
$page     = max(1, (int)($_GET['page'] ?? 1));

$hanyaTerkader = ($mode_tampil === 'terkader' && $filter_jenjang === '');

$searchRes = $store->searchKader([
    'id_desa'             => $filter_desa,
    'satuan'              => $filter_satuan,
    'jenjang'             => $filter_jenjang,
    'tahun_kaderisasi'    => $filter_tahun,
    'tempat_kaderisasi'   => $filter_tempat,
    'hanya_terkaderisasi' => $hanyaTerkader,
    'cari'                => $cari,
], $page, $per_page);

$kader_list  = $searchRes['rows'];
$total_rows  = $searchRes['total'];
$page        = $searchRes['page'];
$total_pages = $searchRes['total_pages'];
$offset      = $searchRes['offset'];

$build_query = static function (array $overrides = []) use ($cari, $filter_desa, $filter_satuan, $filter_jenjang, $filter_tahun, $filter_tempat, $mode_tampil, $role): array {
    $q = [];
    $vCari   = array_key_exists('cari', $overrides) ? $overrides['cari'] : $cari;
    $vSat    = array_key_exists('satuan', $overrides) ? $overrides['satuan'] : $filter_satuan;
    $vJen    = array_key_exists('jenjang', $overrides) ? $overrides['jenjang'] : $filter_jenjang;
    $vTahun  = array_key_exists('tahun', $overrides) ? $overrides['tahun'] : $filter_tahun;
    $vTempat = array_key_exists('tempat', $overrides) ? $overrides['tempat'] : $filter_tempat;
    $vMode   = array_key_exists('mode', $overrides) ? $overrides['mode'] : $mode_tampil;
    $vDesa   = array_key_exists('desa', $overrides) ? (int)$overrides['desa'] : $filter_desa;
    $vPage   = array_key_exists('page', $overrides) ? (int)$overrides['page'] : 1;

    if ($vCari !== '') $q['cari'] = $vCari;
    if ($vSat !== '') $q['satuan'] = $vSat;
    if ($vJen !== '') $q['jenjang'] = $vJen;
    if ($vTahun !== '') $q['tahun'] = $vTahun;
    if ($vTempat !== '') $q['tempat'] = $vTempat;
    if ($vMode !== 'terkader') $q['mode'] = $vMode;
    if ($role === 'pac' && $vDesa > 0) $q['desa'] = $vDesa;
    if ($vPage > 1) $q['page'] = $vPage;
    return $q;
};

$exportQuery = $build_query(['page' => 1]);
if ($hanyaTerkader) {
    $exportQuery['only_terkader'] = '1';
}
unset($exportQuery['mode']);
$exportQs = !empty($exportQuery) ? '?' . http_build_query($exportQuery) : '';

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<!-- Ringkasan Inventaris Kaderisasi -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Sudah Kaderisasi</p>
        <p class="text-3xl font-extrabold text-emerald-800 mt-1"><?= number_format($total_terkader) ?></p>
        <p class="text-xs text-gray-400 mt-1">PKD, Diklatsar, PKL, Susbalan, dll.</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500">
        <p class="text-xs font-semibold text-gray-500 uppercase">Belum Kaderisasi</p>
        <p class="text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($total_belum) ?></p>
        <a href="index.php?jenjang=<?= urlencode('Belum Kaderisasi') ?>&mode=semua" class="inline-block text-xs text-amber-700 font-semibold hover:underline mt-1">
            Lihat daftar anggota &rarr;
        </a>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Tahun Tercatat</p>
        <p class="text-3xl font-extrabold text-teal-800 mt-1"><?= count($daftar_tahun) ?></p>
        <p class="text-xs text-gray-400 mt-1">
            <?= !empty($daftar_tahun) ? (count($daftar_tahun) === 1 ? 'Tahun ' . $daftar_tahun[0] : min($daftar_tahun) . ' – ' . max($daftar_tahun)) : 'Belum ada data tahun' ?>
        </p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-indigo-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Tempat Pelaksanaan</p>
        <p class="text-3xl font-extrabold text-indigo-700 mt-1"><?= count($daftar_tempat) ?></p>
        <p class="text-xs text-gray-400 mt-1">Lokasi kaderisasi terinventarisir</p>
    </div>
</div>

<!-- Rekap Angkatan / Pelaksanaan per Tahun & Tempat -->
<?php if (!empty($kaderGroups)): ?>
    <div class="bg-white rounded-xl shadow-sm p-5 mb-6 border border-emerald-100">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-bold text-gray-800">Inventaris Pelaksanaan Kaderisasi (Berdasarkan Tahun &amp; Tempat)</h2>
                <p class="text-xs text-gray-500">Klik salah satu angkatan/pelaksanaan di bawah untuk langsung menampilkan seluruh peserta kaderisasinya.</p>
            </div>
            <?php if ($filter_tahun !== '' || $filter_tempat !== '' || $filter_jenjang !== ''): ?>
                <a href="index.php" class="text-xs font-semibold text-emerald-700 hover:underline">Tampilkan Semua Angkatan</a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 max-h-64 overflow-y-auto pr-1">
            <?php foreach ($kaderGroups as $grp): ?>
                <?php
                $grpTahunParam  = $grp['tahun'] > 0 ? (string)$grp['tahun'] : 'empty';
                $grpTempatParam = $grp['tempat'] !== '' ? $grp['tempat'] : '__empty__';
                $grpUrl         = 'index.php?' . http_build_query($build_query([
                    'tahun'   => $grpTahunParam,
                    'jenjang' => $grp['jenjang'],
                    'tempat'  => $grpTempatParam,
                    'mode'    => 'terkader',
                    'page'    => 1,
                ]));
                $isActiveGrp = ($filter_tahun === $grpTahunParam && $filter_jenjang === $grp['jenjang'] && $filter_tempat === $grpTempatParam);
                ?>
                <a href="<?= e($grpUrl) ?>"
                   class="block p-3.5 rounded-xl border transition <?= $isActiveGrp ? 'bg-emerald-50 border-emerald-600 ring-1 ring-emerald-500' : 'bg-gray-50/70 border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40' ?>">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded bg-emerald-900 text-amber-300 font-extrabold text-[11px]">
                                <?= $grp['tahun'] > 0 ? (int)$grp['tahun'] : 'Tahun ?' ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">
                                <?= e($grp['jenjang']) ?>
                            </span>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-900"><?= number_format($grp['total']) ?> kader</span>
                    </div>
                    <p class="text-xs font-semibold text-gray-800 truncate" title="<?= e($grp['tempat'] !== '' ? $grp['tempat'] : 'Tempat belum dicatat') ?>">
                        <?= $grp['tempat'] !== '' ? e($grp['tempat']) : '<span class="text-amber-600 italic">Tempat belum dicatat</span>' ?>
                    </p>
                    <p class="text-[11px] text-gray-500 mt-1">
                        Ansor: <?= (int)$grp['ansor'] ?> &bull; Banser: <?= (int)$grp['banser'] ?> &bull; MDS: <?= (int)$grp['mds'] ?>
                    </p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Tabel Peserta Kaderisasi -->
<div class="bg-white rounded-xl shadow-sm p-5">
    <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2 w-full xl:w-auto">
            <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari Nama / NIK / Tempat..."
                   class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">

            <select name="tahun" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="">-- Semua Tahun --</option>
                <?php foreach ($daftar_tahun as $th): ?>
                    <option value="<?= (int)$th ?>" <?= $filter_tahun === (string)$th ? 'selected' : '' ?>>Tahun <?= (int)$th ?></option>
                <?php endforeach; ?>
                <option value="empty" <?= $filter_tahun === 'empty' ? 'selected' : '' ?>>Tahun Belum Diisi</option>
            </select>

            <select name="tempat" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none max-w-[200px]">
                <option value="">-- Semua Tempat --</option>
                <?php foreach ($daftar_tempat as $tp): ?>
                    <option value="<?= e($tp) ?>" <?= strcasecmp($filter_tempat, $tp) === 0 ? 'selected' : '' ?>><?= e($tp) ?></option>
                <?php endforeach; ?>
                <option value="__empty__" <?= $filter_tempat === '__empty__' ? 'selected' : '' ?>>Tempat Belum Diisi</option>
            </select>

            <select name="jenjang" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="">-- Semua Jenjang Terkader --</option>
                <?php foreach ($allowedJenjang as $j): ?>
                    <option value="<?= e($j) ?>" <?= $filter_jenjang === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="satuan" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="">-- Semua Satuan --</option>
                <?php foreach ($allowedSatuan as $s): ?>
                    <option value="<?= e($s) ?>" <?= $filter_satuan === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>

            <?php if ($role === 'pac'): ?>
                <select name="desa" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <option value="0">-- Semua Ranting --</option>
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

            <?php if ($cari !== '' || $filter_satuan !== '' || $filter_jenjang !== '' || $filter_tahun !== '' || $filter_tempat !== '' || ($role === 'pac' && $filter_desa > 0)): ?>
                <a href="index.php" class="text-xs text-gray-500 hover:text-gray-800 underline px-1">Reset</a>
            <?php endif; ?>
        </form>

        <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
            <a href="../kader/export_csv.php<?= e($exportQs) ?>"
               class="border border-emerald-700 text-emerald-800 hover:bg-emerald-50 text-xs sm:text-sm font-semibold px-3 py-2 rounded-lg transition">
                Export Excel
            </a>
            <a href="../kader/cetak_rekap.php<?= e($exportQs) ?>" target="_blank" rel="noopener noreferrer"
               class="border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm font-semibold px-3 py-2 rounded-lg transition">
                Cetak Daftar
            </a>
            <a href="../kader/tambah.php?from=kaderisasi&return=kaderisasi"
               class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs sm:text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition">
                + Input Peserta Kaderisasi
            </a>
        </div>
    </div>

    <div class="text-xs text-gray-500 mb-3">
        Menampilkan <strong><?= count($kader_list) ?></strong> dari total <strong><?= number_format($total_rows) ?></strong> peserta kaderisasi.
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">Nama &amp; NIK/NIA</th>
                    <th class="py-3 px-4">Ranting / Desa</th>
                    <th class="py-3 px-4">Satuan</th>
                    <th class="py-3 px-4">Jenjang</th>
                    <th class="py-3 px-4">Tahun</th>
                    <th class="py-3 px-4">Tempat Kaderisasi</th>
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
                                <div class="font-semibold text-gray-900">
                                    <?= e($row['nama_lengkap']) ?>
                                    <?php if (($row['status_aktif'] ?? 'Aktif') === 'Tidak Aktif'): ?>
                                        <span class="ml-1 text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded">Non-Aktif</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-gray-400">
                                    NIK: <?= e($row['nik']) ?><?= !empty($row['nia']) ? ' &bull; NIA: ' . e($row['nia']) : '' ?>
                                </div>
                            </td>
                            <td class="py-3 px-4"><?= e($row['nama_desa']) ?></td>
                            <td class="py-3 px-4">
                                <?php
                                $satColor = 'bg-teal-100 text-teal-800';
                                if (($row['satuan'] ?? '') === 'Banser') {
                                    $satColor = 'bg-amber-100 text-amber-900';
                                } elseif (($row['satuan'] ?? '') === 'MDS Rijalul Ansor') {
                                    $satColor = 'bg-indigo-100 text-indigo-800';
                                }
                                ?>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold <?= $satColor ?>">
                                    <?= e($row['satuan']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-emerald-900"><?= e($row['jenjang_kaderisasi']) ?></td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <?php if (!empty($row['tahun_kaderisasi'])): ?>
                                    <span class="px-2 py-0.5 rounded bg-emerald-900 text-amber-300 font-bold text-xs">
                                        <?= (int)$row['tahun_kaderisasi'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs text-amber-600 italic">Belum diisi</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <?php if (!empty($row['tempat_kaderisasi'])): ?>
                                    <span class="text-gray-800 font-medium"><?= e($row['tempat_kaderisasi']) ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-amber-600 italic">Belum dicatat</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap"><?= e($row['no_wa']) ?></td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="../kader/edit.php?id=<?= (int)$row['id_kader'] ?>&return=kaderisasi"
                                   class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                    Lengkapi / Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="py-10 text-center text-gray-400">
                            Belum ada data peserta kaderisasi yang sesuai filter.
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
                    <a href="index.php?<?= e(http_build_query($build_query(['page' => $page - 1]))) ?>"
                       class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="index.php?<?= e(http_build_query($build_query(['page' => $page + 1]))) ?>"
                       class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
