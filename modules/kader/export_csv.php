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

$rows = $store->getAllKaderForExport([
    'id_desa'             => $filter_desa,
    'satuan'              => $filter_satuan,
    'jenjang'             => $filter_jenjang,
    'tahun_kaderisasi'    => $filter_tahun,
    'tempat_kaderisasi'   => $filter_tempat,
    'hanya_terkaderisasi' => $only_terkader,
    'cari'                => $cari,
]);

$suffix = 'pac-cimerak';
if ($filter_desa > 0) {
    $desaMap = $store->getDesaMap();
    $namaDesa = $desaMap[$filter_desa] ?? 'ranting';
    $suffix = 'ranting-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $namaDesa));
}

$filename = 'data-kader-ansor-' . $suffix . '-' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
if ($out === false) {
    exit;
}

// UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'No',
    'NIK',
    'NIA',
    'Nama Lengkap',
    'Tempat Lahir',
    'Tanggal Lahir',
    'No. WhatsApp',
    'Dusun / Alamat',
    'Ranting / Desa',
    'Pendidikan Terakhir',
    'Pekerjaan',
    'Satuan',
    'Jenjang Kaderisasi',
    'Tahun Kaderisasi',
    'Tempat Kaderisasi',
    'Status',
]);

$no = 1;
foreach ($rows as $r) {
    $nikRaw = trim((string)($r['nik'] ?? ''));
    // Jaga agar NIK 16 digit tidak berubah menjadi notasi ilmiah di Excel (hanya jika murni angka)
    $nikCell = ($nikRaw !== '' && ctype_digit($nikRaw))
        ? '="' . $nikRaw . '"'
        : csv_safe_cell($nikRaw);

    $waRaw  = trim((string)($r['no_wa'] ?? ''));
    $waCell = ($waRaw !== '' && preg_match('/^[0-9]+$/', $waRaw))
        ? '="' . $waRaw . '"'
        : csv_safe_cell($waRaw);

    fputcsv($out, [
        $no++,
        $nikCell,
        csv_safe_cell($r['nia'] ?? ''),
        csv_safe_cell($r['nama_lengkap'] ?? ''),
        csv_safe_cell($r['tempat_lahir'] ?? ''),
        csv_safe_cell($r['tanggal_lahir'] ?? ''),
        $waCell,
        csv_safe_cell($r['dusun_alamat'] ?? ''),
        csv_safe_cell($r['nama_desa'] ?? ''),
        csv_safe_cell($r['pendidikan_terakhir'] ?? ''),
        csv_safe_cell($r['pekerjaan'] ?? ''),
        csv_safe_cell($r['satuan'] ?? ''),
        csv_safe_cell($r['jenjang_kaderisasi'] ?? ''),
        csv_safe_cell($r['tahun_kaderisasi'] ?? ''),
        csv_safe_cell($r['tempat_kaderisasi'] ?? ''),
        csv_safe_cell($r['status_aktif'] ?? 'Aktif'),
    ]);
}

fclose($out);
exit;
