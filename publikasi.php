<?php
require_once 'config/koneksi.php';

$allowedKategori = ['Kegiatan', 'Pengumuman', 'Opini'];
$filter_kat      = (string)($_GET['kategori'] ?? '');
$cari            = trim((string)($_GET['cari'] ?? ''));

if (!in_array($filter_kat, $allowedKategori, true)) {
    $filter_kat = '';
}

$per_page = 9;
$page     = max(1, (int)($_GET['page'] ?? 1));

$pubData     = $store->searchPublikasi([
    'kategori' => $filter_kat,
    'cari'     => $cari,
], $page, $per_page);

$berita_list = $pubData['rows'];
$total_rows  = $pubData['total'];
$page        = $pubData['page'];
$total_pages = $pubData['total_pages'];

$build_url = static function (int $targetPage, ?string $overrideKat = null) use ($filter_kat, $cari): string {
    $kat   = $overrideKat !== null ? $overrideKat : $filter_kat;
    $query = [];
    if ($kat !== '') {
        $query['kategori'] = $kat;
    }
    if ($cari !== '') {
        $query['cari'] = $cari;
    }
    if ($targetPage > 1) {
        $query['page'] = $targetPage;
    }
    return 'publikasi.php' . (!empty($query) ? '?' . http_build_query($query) : '');
};

$ogTitle = 'Publikasi & Berita - GP Ansor PAC Cimerak';
$ogDesc  = 'Arsip kabar kegiatan, pengumuman, dan opini kader PAC & Ranting GP Ansor Kecamatan Cimerak.';
$ogImage = app_full_url('assets/banner-ansor.jpg');
$ogUrl   = app_full_url('publikasi.php');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($ogTitle) ?></title>
    <meta name="description" content="<?= e($ogDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDesc) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:url" content="<?= e($ogUrl) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Navbar -->
    <nav class="bg-emerald-800 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="<?= e($base_url) ?>/index.php" class="flex items-center space-x-3">
                    <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-10 w-auto object-contain drop-shadow">
                    <div>
                        <span class="font-bold text-lg tracking-wide block leading-tight">GP ANSOR</span>
                        <span class="text-xs text-emerald-200 block">PAC Cimerak</span>
                    </div>
                </a>
                <div class="flex items-center space-x-5">
                    <a href="<?= e($base_url) ?>/index.php" class="hidden md:inline hover:text-emerald-200 text-sm font-medium">Beranda</a>
                    <a href="<?= e($base_url) ?>/galeri.php" class="hidden md:inline hover:text-emerald-200 text-sm font-medium">Galeri Masa ke Masa</a>
                    <a href="<?= e($base_url) ?>/publikasi.php" class="hidden md:inline text-amber-300 text-sm font-bold">Publikasi</a>
                    <?php if (is_logged_in()): ?>
                        <a href="<?= e($base_url) ?>/dashboard.php" class="bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold px-4 py-2 rounded-lg text-sm transition shadow">
                            Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= e($base_url) ?>/auth/login.php" class="bg-white hover:bg-emerald-50 text-emerald-900 font-bold px-4 py-2 rounded-lg text-sm transition shadow">
                            Masuk
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header Halaman -->
    <header class="bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 text-white py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-block text-xs font-bold uppercase tracking-widest bg-amber-400 text-emerald-950 px-3 py-1 rounded-full mb-3">
                    Media Informasi &amp; Kader
                </span>
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
                    Publikasi &amp; Kabar Kegiatan
                </h1>
                <p class="text-emerald-200 text-sm sm:text-base mt-2 max-w-2xl">
                    Liputan kegiatan, pengumuman resmi organisasi, dan gagasan kader GP Ansor se-Kecamatan Cimerak.
                </p>
            </div>
            <?php if (is_logged_in() && ($_SESSION['role'] ?? '') === 'pac'): ?>
                <a href="<?= e($base_url) ?>/modules/publikasi/tambah.php"
                   class="bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold px-4 py-2.5 rounded-lg text-sm transition shadow self-start md:self-center">
                    + Tulis Publikasi Baru
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Filter Kategori & Pencarian -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-5">
        <div class="bg-white rounded-2xl shadow-md border border-gray-100 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="<?= e($build_url(1, '')) ?>"
                   class="px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= $filter_kat === '' ? 'bg-emerald-800 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-emerald-50 hover:text-emerald-800' ?>">
                    Semua Kategori
                </a>
                <?php foreach ($allowedKategori as $kat): ?>
                    <a href="<?= e($build_url(1, $kat)) ?>"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= $filter_kat === $kat ? 'bg-emerald-800 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-emerald-50 hover:text-emerald-800' ?>">
                        <?= e($kat) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" class="flex items-center gap-2 w-full lg:w-auto">
                <?php if ($filter_kat !== ''): ?>
                    <input type="hidden" name="kategori" value="<?= e($filter_kat) ?>">
                <?php endif; ?>
                <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari judul atau isi berita..."
                       class="flex-1 lg:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                    Cari
                </button>
                <?php if ($cari !== '' || $filter_kat !== ''): ?>
                    <a href="publikasi.php" class="text-xs text-gray-500 hover:text-gray-800 underline px-1">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </section>

    <!-- Daftar Publikasi -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="text-xs text-gray-500 mb-5">
            Menampilkan <strong><?= count($berita_list) ?></strong> dari total <strong><?= number_format($total_rows) ?></strong> publikasi<?= $filter_kat !== '' ? ' pada kategori <strong>' . e($filter_kat) . '</strong>' : '' ?>.
        </div>

        <?php if (!empty($berita_list)): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($berita_list as $row): ?>
                    <article class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-lg transition group">
                        <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>"
                           class="h-48 bg-emerald-100 flex items-center justify-center text-emerald-700 font-semibold overflow-hidden">
                            <?php if (!empty($row['gambar'])): ?>
                                <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($row['gambar'])) ?>"
                                     alt="<?= e($row['judul']) ?>"
                                     loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <?php else: ?>
                                <span class="text-sm">Dokumentasi GP Ansor Cimerak</span>
                            <?php endif; ?>
                        </a>
                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-center justify-between text-xs text-gray-500 mb-2">
                                <span class="bg-emerald-100 text-emerald-800 font-semibold px-2.5 py-0.5 rounded-full">
                                    <?= e($row['kategori']) ?>
                                </span>
                                <span><?= e(format_tanggal_id($row['tanggal_publish'])) ?></span>
                            </div>
                            <h2 class="font-bold text-lg text-gray-900 mb-2 leading-snug">
                                <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" class="hover:text-emerald-700 transition">
                                    <?= e($row['judul']) ?>
                                </a>
                            </h2>
                            <p class="text-gray-600 text-sm flex-1 line-clamp-3">
                                <?= e(str_excerpt($row['isi_berita'], 150)) ?>
                            </p>
                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                                <span class="text-gray-400">Oleh: <?= e($row['penulis'] ?? 'Admin PAC') ?></span>
                                <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" class="text-emerald-700 font-bold hover:underline">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="mt-10 flex items-center justify-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($build_url($page - 1)) ?>"
                           class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-semibold text-gray-700">
                            &larr; Sebelumnya
                        </a>
                    <?php endif; ?>
                    <span class="px-4 py-2 text-xs font-semibold text-gray-500">
                        Halaman <?= $page ?> dari <?= $total_pages ?>
                    </span>
                    <?php if ($page < $total_pages): ?>
                        <a href="<?= e($build_url($page + 1)) ?>"
                           class="px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm font-semibold text-gray-700">
                            Berikutnya &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-12 text-center text-gray-500">
                <p class="font-semibold text-gray-700">Belum ada publikasi yang sesuai.</p>
                <p class="text-sm mt-1">Silakan ubah kata kunci pencarian atau pilih kategori lain.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-emerald-950 text-emerald-200 py-8 text-center text-sm">
        <div class="max-w-7xl mx-auto px-4">
            <p class="font-semibold text-white">PAC GP Ansor Cimerak</p>
            <p class="mt-1 text-emerald-400">&copy; <?= date('Y') ?> Sistem Informasi Pendataan Kader &amp; Publikasi GP Ansor Cimerak.</p>
        </div>
    </footer>

</body>
</html>
