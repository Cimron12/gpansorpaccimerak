<?php
require_once '../../config/koneksi.php';
require_login();

$role           = $_SESSION['role'];
$cari           = trim((string)($_GET['cari'] ?? ''));
$filter_satuan  = (string)($_GET['satuan'] ?? '');
$filter_jenjang = (string)($_GET['jenjang'] ?? '');
$filter_tahun   = trim((string)($_GET['tahun'] ?? ''));
$filter_tempat  = trim((string)($_GET['tempat'] ?? ''));
$only_terkader  = (string)($_GET['only_terkader'] ?? '') === '1';

$allowedSatuan  = ['Ansor', 'Banser', 'MDS Rijalul Ansor'];
$allowedJenjang = ['Belum Kaderisasi', 'PKD', 'Diklatsar', 'PKL', 'Susbalan', 'PKN', 'Susbanpim'];
if (!in_array($filter_satuan, $allowedSatuan, true)) {
    $filter_satuan = '';
}
if (!in_array($filter_jenjang, $allowedJenjang, true)) {
    $filter_jenjang = '';
}

$filter_desa = ($role === 'ranting')
    ? (int)$_SESSION['id_desa']
    : (int)($_GET['desa'] ?? 0);

$desaMap     = $store->getDesaMap();
$namaWilayah = $filter_desa > 0
    ? 'Pimpinan Ranting Desa ' . ($desaMap[$filter_desa] ?? '-')
    : 'Seluruh Wilayah PAC Kecamatan Cimerak (11 Ranting)';

$kader_list = $store->getAllKaderForExport([
    'id_desa'             => $filter_desa,
    'satuan'              => $filter_satuan,
    'jenjang'             => $filter_jenjang,
    'tahun_kaderisasi'    => $filter_tahun,
    'tempat_kaderisasi'   => $filter_tempat,
    'hanya_terkaderisasi' => $only_terkader,
    'cari'                => $cari,
]);

$isFilteredDetail = ($filter_satuan !== '' || $filter_jenjang !== '' || $filter_tahun !== '' || $filter_tempat !== '' || $only_terkader);
$scopeDesa    = $filter_desa > 0 ? $filter_desa : null;
$stats        = $store->getKaderStats($scopeDesa, false);
$jenjangStats = $store->getKaderJenjangStats($scopeDesa, false);
$sebaranDesa  = ($role === 'pac' && $filter_desa === 0 && !$isFilteredDetail) ? $store->getKaderSebaranDesa(false) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi Kader - GP Ansor PAC Cimerak</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .print-sheet { box-shadow: none !important; border: none !important; padding: 0 !important; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 font-sans py-6 px-4">

    <!-- Bar Aksi Non-Cetak -->
    <div class="no-print max-w-6xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-emerald-900 text-white px-5 py-3 rounded-xl shadow">
        <div class="text-sm">
            <strong>Pratinjau Laporan Siap Cetak</strong>
            <span class="text-emerald-200 ml-2 text-xs">Gunakan "Save as PDF" di dialog cetak untuk menyimpan sebagai PDF.</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="index.php" class="px-3.5 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-xs font-semibold transition">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs font-extrabold transition shadow">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Lembar Laporan -->
    <div class="print-sheet max-w-6xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10">
        <!-- Kop Resmi -->
        <div class="flex items-center gap-4 pb-5 border-b-4 border-double border-emerald-900">
            <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-16 w-auto object-contain">
            <div class="flex-1 text-center sm:text-left">
                <p class="text-xs font-bold uppercase tracking-widest text-emerald-800">Pimpinan Anak Cabang</p>
                <h1 class="text-xl sm:text-2xl font-extrabold uppercase tracking-wide text-gray-900">
                    Gerakan Pemuda Ansor Kecamatan Cimerak
                </h1>
                <p class="text-xs text-gray-600 mt-0.5">
                    Laporan Rekapitulasi &amp; Data Kader &bull; Wilayah: <strong><?= e($namaWilayah) ?></strong>
                    <?php if ($filter_satuan !== ''): ?>
                        &bull; Satuan: <strong><?= e($filter_satuan) ?></strong>
                    <?php endif; ?>
                    <?php if ($filter_jenjang !== ''): ?>
                        &bull; Jenjang: <strong><?= e($filter_jenjang) ?></strong>
                    <?php endif; ?>
                    <?php if ($filter_tahun !== ''): ?>
                        &bull; Tahun: <strong><?= $filter_tahun === 'empty' ? 'Belum Diisi' : e($filter_tahun) ?></strong>
                    <?php endif; ?>
                    <?php if ($filter_tempat !== ''): ?>
                        &bull; Tempat: <strong><?= $filter_tempat === '__empty__' ? 'Belum Diisi' : e($filter_tempat) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
            <div class="hidden sm:block text-right text-xs text-gray-500">
                <p>Tanggal Cetak</p>
                <p class="font-bold text-gray-800"><?= e(format_tanggal_id(date('Y-m-d'))) ?></p>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 my-6 text-center">
            <div class="border border-gray-200 rounded-lg p-3">
                <p class="text-[11px] uppercase text-gray-500 font-semibold">Total Terdata</p>
                <p class="text-2xl font-extrabold text-emerald-900"><?= number_format($stats['total_kader']) ?></p>
            </div>
            <div class="border border-gray-200 rounded-lg p-3">
                <p class="text-[11px] uppercase text-gray-500 font-semibold">Berstatus Aktif</p>
                <p class="text-2xl font-extrabold text-emerald-700"><?= number_format($stats['total_aktif']) ?></p>
            </div>
            <div class="border border-gray-200 rounded-lg p-3">
                <p class="text-[11px] uppercase text-gray-500 font-semibold">Satuan Ansor</p>
                <p class="text-2xl font-extrabold text-teal-800"><?= number_format($stats['total_ansor']) ?></p>
            </div>
            <div class="border border-gray-200 rounded-lg p-3">
                <p class="text-[11px] uppercase text-gray-500 font-semibold">Satuan Banser</p>
                <p class="text-2xl font-extrabold text-amber-600"><?= number_format($stats['total_banser']) ?></p>
            </div>
            <div class="col-span-2 sm:col-span-1 border border-gray-200 rounded-lg p-3">
                <p class="text-[11px] uppercase text-gray-500 font-semibold">MDS Rijalul Ansor</p>
                <p class="text-2xl font-extrabold text-indigo-700"><?= number_format($stats['total_mds']) ?></p>
            </div>
        </div>

        <!-- Rekap Per Ranting (Khusus PAC Tanpa Filter Desa) -->
        <?php if (!empty($sebaranDesa)): ?>
            <div class="mb-7">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-emerald-900 mb-2">
                    A. Rekapitulasi per Pimpinan Ranting / Desa
                </h2>
                <table class="w-full text-xs border-collapse border border-gray-300">
                    <thead>
                        <tr class="bg-emerald-50 text-gray-800">
                            <th class="border border-gray-300 py-2 px-2.5 text-center w-10">No</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-left">Nama Ranting / Desa</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-center">Ansor</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-center">Banser</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-center">MDS Rijalul Ansor</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-center">Sudah Kaderisasi</th>
                            <th class="border border-gray-300 py-2 px-2.5 text-center">Total Kader</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $noDesa = 1; foreach ($sebaranDesa as $sd): ?>
                            <tr>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center"><?= $noDesa++ ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 font-semibold">Ranting <?= e($sd['nama_desa']) ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center"><?= (int)$sd['ansor'] ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center"><?= (int)$sd['banser'] ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center"><?= (int)$sd['mds'] ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center"><?= (int)$sd['terkaderisasi'] ?></td>
                                <td class="border border-gray-300 py-1.5 px-2.5 text-center font-bold"><?= (int)$sd['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Daftar Kader -->
        <div>
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-emerald-900 mb-2">
                <?= !empty($sebaranDesa) ? 'B. ' : '' ?>Daftar Kader (<?= number_format(count($kader_list)) ?> Data)
            </h2>
            <table class="w-full text-xs border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-emerald-50 text-gray-800">
                        <th class="border border-gray-300 py-2 px-2 text-center w-8">No</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">NIK / NIA</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">Nama Lengkap</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">Ranting</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">Satuan</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">Kaderisasi &amp; Tempat</th>
                        <th class="border border-gray-300 py-2 px-2 text-left">No. WA</th>
                        <th class="border border-gray-300 py-2 px-2 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($kader_list)): ?>
                        <?php $no = 1; foreach ($kader_list as $k): ?>
                            <tr>
                                <td class="border border-gray-300 py-1.5 px-2 text-center"><?= $no++ ?></td>
                                <td class="border border-gray-300 py-1.5 px-2">
                                    <div><?= e($k['nik']) ?></div>
                                    <?php if (!empty($k['nia'])): ?>
                                        <div class="text-[10px] text-gray-500">NIA: <?= e($k['nia']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="border border-gray-300 py-1.5 px-2 font-semibold"><?= e($k['nama_lengkap']) ?></td>
                                <td class="border border-gray-300 py-1.5 px-2"><?= e($k['nama_desa']) ?></td>
                                <td class="border border-gray-300 py-1.5 px-2"><?= e($k['satuan']) ?></td>
                                <td class="border border-gray-300 py-1.5 px-2">
                                    <div class="font-medium"><?= e($k['jenjang_kaderisasi']) ?><?= !empty($k['tahun_kaderisasi']) ? ' (' . (int)$k['tahun_kaderisasi'] . ')' : '' ?></div>
                                    <?php if (!empty($k['tempat_kaderisasi'])): ?>
                                        <div class="text-[10px] text-gray-500"><?= e($k['tempat_kaderisasi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="border border-gray-300 py-1.5 px-2"><?= e($k['no_wa']) ?></td>
                                <td class="border border-gray-300 py-1.5 px-2 text-center"><?= e($k['status_aktif'] ?? 'Aktif') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="border border-gray-300 py-6 text-center text-gray-500">
                                Tidak ada data kader untuk kriteria ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Blok Pengesahan -->
        <div class="mt-10 grid grid-cols-2 gap-8 text-xs text-center">
            <div>
                <p class="text-gray-600">Mengetahui,</p>
                <p class="font-bold text-gray-900 mt-0.5">Ketua <?= $filter_desa > 0 ? 'PR GP Ansor ' . e($desaMap[$filter_desa] ?? '') : 'PAC GP Ansor Cimerak' ?></p>
                <div class="h-16"></div>
                <p class="font-bold underline">( ................................................ )</p>
            </div>
            <div>
                <p class="text-gray-600">Cimerak, <?= e(format_tanggal_id(date('Y-m-d'))) ?></p>
                <p class="font-bold text-gray-900 mt-0.5">Sekretaris <?= $filter_desa > 0 ? 'PR GP Ansor ' . e($desaMap[$filter_desa] ?? '') : 'PAC GP Ansor Cimerak' ?></p>
                <div class="h-16"></div>
                <p class="font-bold underline">( ................................................ )</p>
            </div>
        </div>
    </div>

</body>
</html>
