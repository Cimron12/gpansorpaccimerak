<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title      = 'Galeri Kegiatan Masa ke Masa';
$allowedKategori = [
    'Kegiatan PAC',
    'Kaderisasi',
    'Banser',
    'MDS Rijalul Ansor',
    'Sosial & Keagamaan',
    'Kegiatan Ranting',
];

$cari           = trim((string)($_GET['cari'] ?? ''));
$filter_tahun   = (int)($_GET['tahun'] ?? 0);
$filter_kat     = (string)($_GET['kategori'] ?? '');
$only_slideshow = (string)($_GET['slideshow'] ?? '') === '1';

if (!in_array($filter_kat, $allowedKategori, true)) {
    $filter_kat = '';
}

$per_page = 12;
$page     = max(1, (int)($_GET['page'] ?? 1));

$galeriData  = $store->getGaleriList([
    'tahun'          => $filter_tahun,
    'kategori'       => $filter_kat,
    'cari'           => $cari,
    'only_slideshow' => $only_slideshow,
    'sort'           => 'desc',
], $page, $per_page);

$galeri_list = $galeriData['rows'];
$total_rows  = $galeriData['total'];
$page        = $galeriData['page'];
$total_pages = $galeriData['total_pages'];
$offset      = $galeriData['offset'];

$daftar_tahun    = $store->getGaleriYears(false);
$total_all       = $store->countGaleri(false);
$total_slideshow = $store->countGaleri(true);

$build_page_url = static function (int $targetPage) use ($cari, $filter_tahun, $filter_kat, $only_slideshow): string {
    $query = ['page' => $targetPage];
    if ($cari !== '') {
        $query['cari'] = $cari;
    }
    if ($filter_tahun > 0) {
        $query['tahun'] = $filter_tahun;
    }
    if ($filter_kat !== '') {
        $query['kategori'] = $filter_kat;
    }
    if ($only_slideshow) {
        $query['slideshow'] = '1';
    }
    return 'index.php?' . http_build_query($query);
};

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<!-- Ringkasan Galeri -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-emerald-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Total Dokumentasi</p>
        <p class="text-2xl font-extrabold text-emerald-800 mt-1"><?= number_format($total_all) ?> <span class="text-xs font-medium text-gray-400">foto</span></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-amber-500">
        <p class="text-xs font-semibold text-gray-500 uppercase">Aktif di Slideshow Beranda</p>
        <p class="text-2xl font-extrabold text-amber-600 mt-1"><?= number_format($total_slideshow) ?> <span class="text-xs font-medium text-gray-400">slide</span></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-teal-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Rentang Tahun Tercatat</p>
        <p class="text-2xl font-extrabold text-teal-800 mt-1">
            <?php if (!empty($daftar_tahun)): ?>
                <?= count($daftar_tahun) === 1 ? e((string)$daftar_tahun[0]) : e(min($daftar_tahun) . ' – ' . max($daftar_tahun)) ?>
            <?php else: ?>
                <span class="text-base font-medium text-gray-400">Belum ada</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm p-5">
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4 mb-5">
        <form method="GET" class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
            <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari judul / lokasi..."
                   class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">

            <select name="tahun" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="0">-- Semua Tahun --</option>
                <?php foreach ($daftar_tahun as $th): ?>
                    <option value="<?= (int)$th ?>" <?= $filter_tahun === (int)$th ? 'selected' : '' ?>>Tahun <?= (int)$th ?></option>
                <?php endforeach; ?>
            </select>

            <select name="kategori" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <option value="">-- Semua Kategori --</option>
                <?php foreach ($allowedKategori as $kat): ?>
                    <option value="<?= e($kat) ?>" <?= $filter_kat === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-lg text-xs font-medium text-gray-700 bg-gray-50 cursor-pointer">
                <input type="checkbox" name="slideshow" value="1" <?= $only_slideshow ? 'checked' : '' ?> class="mr-1.5 rounded border-gray-300 text-emerald-700">
                Slideshow saja
            </label>

            <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                Filter
            </button>

            <?php if ($cari !== '' || $filter_tahun > 0 || $filter_kat !== '' || $only_slideshow): ?>
                <a href="index.php" class="text-xs text-gray-500 hover:text-gray-800 underline px-2">Reset</a>
            <?php endif; ?>
        </form>

        <div class="flex items-center gap-2 whitespace-nowrap">
            <a href="<?= e($base_url) ?>/galeri.php" target="_blank" rel="noopener noreferrer"
               class="border border-emerald-700 text-emerald-800 hover:bg-emerald-50 text-sm font-semibold px-3.5 py-2 rounded-lg transition">
                Lihat Galeri Publik
            </a>
            <a href="tambah.php" class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition">
                + Upload Foto Kegiatan
            </a>
        </div>
    </div>

    <div class="text-xs text-gray-500 mb-3">
        Menampilkan <strong><?= count($galeri_list) ?></strong> dari total <strong><?= number_format($total_rows) ?></strong> dokumentasi.
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">Foto</th>
                    <th class="py-3 px-4">Tahun</th>
                    <th class="py-3 px-4">Kegiatan &amp; Lokasi</th>
                    <th class="py-3 px-4 text-center">Slideshow</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!empty($galeri_list)): ?>
                    <?php $no = $offset + 1; foreach ($galeri_list as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4 align-middle"><?= $no++ ?></td>
                            <td class="py-3 px-4 align-middle">
                                <?php if (!empty($row['gambar'])): ?>
                                    <img src="<?= e($base_url) ?>/assets/uploads/galeri/<?= e(basename($row['gambar'])) ?>"
                                         alt="<?= e($row['judul']) ?>"
                                         class="w-24 h-16 object-cover rounded-lg border border-gray-200 shadow-sm">
                                <?php else: ?>
                                    <span class="text-xs text-gray-400 italic">Tanpa foto</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 align-middle whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-900 text-amber-300 font-extrabold text-xs tracking-wide">
                                    <?= (int)$row['tahun'] ?>
                                </span>
                                <?php if (!empty($row['tanggal_kegiatan'])): ?>
                                    <div class="text-[11px] text-gray-400 mt-1">
                                        <?= e(format_tanggal_id($row['tanggal_kegiatan'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 align-middle">
                                <div class="font-semibold text-gray-900"><?= e($row['judul']) ?></div>
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                        <?= e($row['kategori'] ?? 'Kegiatan PAC') ?>
                                    </span>
                                    <?php if (!empty($row['drive_file_id'])): ?>
                                        <a href="<?= e(!empty($row['drive_url']) ? $row['drive_url'] : 'https://drive.google.com/file/d/' . urlencode($row['drive_file_id']) . '/view') ?>"
                                           target="_blank" rel="noopener noreferrer"
                                           class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 hover:bg-blue-200 transition">
                                            Drive &#10003;
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($row['lokasi'])): ?>
                                        <span class="text-xs text-gray-500">&bull; <?= e($row['lokasi']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($row['keterangan'])): ?>
                                    <p class="text-xs text-gray-500 mt-1 line-clamp-2"><?= e(str_excerpt($row['keterangan'], 110)) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 align-middle text-center whitespace-nowrap">
                                <form method="POST" action="toggle_slideshow.php" class="inline-block">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id_galeri'] ?>">
                                    <input type="hidden" name="return_url" value="<?= e($build_page_url($page)) ?>">
                                    <?php if (!empty($row['tampil_slideshow'])): ?>
                                        <button type="submit" title="Klik untuk sembunyikan dari Slideshow Beranda"
                                                class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 hover:bg-amber-200 transition">
                                            &#9733; Tampil
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" title="Klik untuk tampilkan di Slideshow Beranda"
                                                class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-500 hover:bg-gray-200 transition">
                                            Arsip Saja
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                            <td class="py-3 px-4 align-middle text-center whitespace-nowrap">
                                <a href="edit.php?id=<?= (int)$row['id_galeri'] ?>"
                                   class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                    Edit
                                </a>
                                <form method="POST" action="hapus.php" class="inline-block ml-1"
                                      data-confirm="<?= e('Yakin ingin menghapus foto kegiatan "' . $row['judul'] . '"?') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id_galeri'] ?>">
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="py-10 text-center text-gray-400">
                            Belum ada foto dokumentasi kegiatan. Klik <strong>+ Upload Foto Kegiatan</strong> untuk mulai mengisi galeri masa ke masa.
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
