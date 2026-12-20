<?php
require_once 'config/koneksi.php';

$allowedKategori = [
    'Kegiatan PAC',
    'Kaderisasi',
    'Banser',
    'MDS Rijalul Ansor',
    'Sosial & Keagamaan',
    'Kegiatan Ranting',
];

$filter_tahun = (int)($_GET['tahun'] ?? 0);
$filter_kat   = (string)($_GET['kategori'] ?? '');
$cari         = trim((string)($_GET['cari'] ?? ''));
$sort         = (string)($_GET['sort'] ?? 'desc');

if (!in_array($filter_kat, $allowedKategori, true)) {
    $filter_kat = '';
}
if (!in_array($sort, ['desc', 'asc'], true)) {
    $sort = 'desc';
}

$daftar_tahun = $store->getGaleriYears(false);
$grouped      = $store->getGaleriGroupedByYear([
    'tahun'    => $filter_tahun,
    'kategori' => $filter_kat,
    'cari'     => $cari,
    'sort'     => $sort,
]);

$total_tampil = 0;
$lightbox_items = [];
foreach ($grouped as $th => $items) {
    $total_tampil += count($items);
    foreach ($items as $g) {
        $lightbox_items[] = [
            'id'         => (int)$g['id_galeri'],
            'judul'      => (string)($g['judul'] ?? ''),
            'tahun'      => (int)($g['tahun'] ?? 0),
            'tanggal'    => !empty($g['tanggal_kegiatan']) ? format_tanggal_id($g['tanggal_kegiatan']) : '',
            'lokasi'     => (string)($g['lokasi'] ?? ''),
            'kategori'   => (string)($g['kategori'] ?? 'Kegiatan PAC'),
            'keterangan' => (string)($g['keterangan'] ?? ''),
            'src'        => $base_url . '/assets/uploads/galeri/' . basename((string)($g['gambar'] ?? '')),
        ];
    }
}

$total_semua = $store->countGaleri(false);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Kegiatan Masa ke Masa - GP Ansor PAC Cimerak</title>
    <meta name="description" content="Arsip dokumentasi foto kegiatan GP Ansor &amp; Banser PAC Cimerak dari tahun ke tahun.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Galeri Kegiatan Masa ke Masa - GP Ansor PAC Cimerak">
    <meta property="og:description" content="Arsip dokumentasi foto kegiatan GP Ansor &amp; Banser PAC Cimerak dari tahun ke tahun.">
    <meta property="og:image" content="<?= e(app_full_url('assets/banner-ansor.jpg')) ?>">
    <meta property="og:url" content="<?= e(app_full_url('galeri.php')) ?>">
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
                <div class="flex items-center space-x-4">
                    <a href="<?= e($base_url) ?>/index.php" class="text-sm text-emerald-100 hover:text-white font-medium">
                        &larr; Kembali ke Beranda
                    </a>
                    <?php if (is_logged_in() && ($_SESSION['role'] ?? '') === 'pac'): ?>
                        <a href="<?= e($base_url) ?>/modules/galeri/index.php" class="bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold px-3.5 py-2 rounded-lg text-xs sm:text-sm transition shadow">
                            Kelola Galeri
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
                    Arsip Dokumentasi PAC Cimerak
                </span>
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight">
                    Galeri Kegiatan Ansor Masa ke Masa
                </h1>
                <p class="text-emerald-200 text-sm sm:text-base mt-2 max-w-2xl">
                    Kumpulan dokumentasi kegiatan kaderisasi, pengabdian, dan eksistensi GP Ansor &amp; Banser Kecamatan Cimerak yang tersusun rapi tiap tahun.
                </p>
            </div>
            <div class="bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl px-6 py-4 text-center flex-shrink-0">
                <p class="text-xs uppercase tracking-wider text-emerald-200">Total Arsip Foto</p>
                <p class="text-3xl font-extrabold text-amber-300 mt-0.5"><?= number_format($total_semua) ?></p>
                <?php if (!empty($daftar_tahun)): ?>
                    <p class="text-xs text-emerald-100 mt-1">
                        <?= count($daftar_tahun) === 1 ? 'Tahun ' . (int)$daftar_tahun[0] : min($daftar_tahun) . ' &ndash; ' . max($daftar_tahun) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Filter & Pencarian -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-5">
        <div class="bg-white rounded-2xl shadow-md border border-gray-100 p-4 sm:p-5">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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

                <select name="sort" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <option value="desc" <?= $sort === 'desc' ? 'selected' : '' ?>>Urutkan: Terbaru &rarr; Lama</option>
                    <option value="asc" <?= $sort === 'asc' ? 'selected' : '' ?>>Urutkan: Lama &rarr; Terbaru</option>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                        Terapkan
                    </button>
                    <?php if ($cari !== '' || $filter_tahun > 0 || $filter_kat !== '' || $sort !== 'desc'): ?>
                        <a href="galeri.php" class="px-3 py-2 border border-gray-300 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-50">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (count($daftar_tahun) > 1 && $filter_tahun === 0): ?>
                <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 mr-1">Lompat ke Tahun:</span>
                    <?php
                    $jumpYears = $daftar_tahun;
                    if ($sort === 'asc') {
                        sort($jumpYears, SORT_NUMERIC);
                    }
                    foreach ($jumpYears as $th):
                        if (!isset($grouped[$th])) continue;
                    ?>
                        <a href="#tahun-<?= (int)$th ?>"
                           class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 hover:bg-emerald-700 hover:text-white transition">
                            <?= (int)$th ?> (<?= count($grouped[$th]) ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Daftar Galeri Dikelompokkan Tiap Tahun -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">
        <?php if (!empty($grouped)): ?>
            <?php $globalIdx = 0; foreach ($grouped as $tahun => $items): ?>
                <section id="tahun-<?= (int)$tahun ?>" class="scroll-mt-24">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="bg-emerald-900 text-amber-300 font-extrabold text-xl sm:text-2xl px-5 py-2 rounded-xl shadow-sm tracking-wide">
                            <?= (int)$tahun ?>
                        </div>
                        <div class="h-0.5 flex-1 bg-gradient-to-r from-emerald-300 to-transparent"></div>
                        <span class="text-xs font-semibold text-gray-500 bg-white border border-gray-200 px-3 py-1 rounded-full">
                            <?= count($items) ?> dokumentasi
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($items as $row): ?>
                            <?php $idx = $globalIdx++; ?>
                            <article class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-lg transition group">
                                <button type="button" data-lb-index="<?= $idx ?>"
                                        class="open-lb-card relative h-56 bg-emerald-950 overflow-hidden w-full text-left focus:outline-none">
                                    <img src="<?= e($base_url) ?>/assets/uploads/galeri/<?= e(basename($row['gambar'])) ?>"
                                         alt="<?= e($row['judul']) ?>"
                                         loading="lazy"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    <span class="absolute top-3 left-3 bg-emerald-950/80 text-amber-300 text-xs font-extrabold px-2.5 py-1 rounded-lg backdrop-blur-sm">
                                        <?= (int)$row['tahun'] ?>
                                    </span>
                                    <span class="absolute top-3 right-3 bg-white/90 text-emerald-900 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                        <?= e($row['kategori'] ?? 'Kegiatan PAC') ?>
                                    </span>
                                </button>

                                <div class="p-5 flex-1 flex flex-col">
                                    <h3 class="font-bold text-base text-gray-900 leading-snug mb-1.5">
                                        <?= e($row['judul']) ?>
                                    </h3>
                                    <?php if (!empty($row['tanggal_kegiatan']) || !empty($row['lokasi'])): ?>
                                        <p class="text-xs text-emerald-700 font-medium mb-2">
                                            <?php
                                            $metaParts = [];
                                            if (!empty($row['tanggal_kegiatan'])) {
                                                $metaParts[] = format_tanggal_id($row['tanggal_kegiatan']);
                                            }
                                            if (!empty($row['lokasi'])) {
                                                $metaParts[] = $row['lokasi'];
                                            }
                                            echo e(implode(' • ', $metaParts));
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($row['keterangan'])): ?>
                                        <p class="text-sm text-gray-600 flex-1 line-clamp-3">
                                            <?= e($row['keterangan']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="mt-4 pt-3 border-t border-gray-100 flex justify-end">
                                        <button type="button" data-lb-index="<?= $idx ?>"
                                                class="open-lb-card text-xs font-bold text-emerald-700 hover:text-emerald-900 hover:underline">
                                            Lihat Foto Penuh &rarr;
                                        </button>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-12 text-center text-gray-500">
                <p class="text-base font-semibold text-gray-700">Belum ada dokumentasi yang ditemukan.</p>
                <p class="text-sm mt-1">Coba ubah filter pencarian atau tunggu Admin PAC mengunggah foto kegiatan.</p>
            </div>
        <?php endif; ?>
    </main>

    <!-- Lightbox Modal -->
    <div id="archive-lightbox" class="fixed inset-0 z-[100] hidden bg-black/90 backdrop-blur-sm items-center justify-center p-4">
        <button type="button" id="alb-close" aria-label="Tutup"
                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-2xl font-bold flex items-center justify-center transition">
            &times;
        </button>
        <button type="button" id="alb-prev" aria-label="Foto sebelumnya"
                class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/15 hover:bg-emerald-700 text-white text-xl font-bold flex items-center justify-center transition">
            &#10094;
        </button>
        <button type="button" id="alb-next" aria-label="Foto berikutnya"
                class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/15 hover:bg-emerald-700 text-white text-xl font-bold flex items-center justify-center transition">
            &#10095;
        </button>

        <div class="max-w-5xl w-full flex flex-col items-center">
            <img id="alb-img" src="" alt="" class="max-h-[75vh] max-w-full rounded-xl shadow-2xl object-contain">
            <div class="mt-4 text-center text-white max-w-2xl px-2">
                <div class="flex flex-wrap items-center justify-center gap-2 text-xs mb-1">
                    <span id="alb-year" class="bg-amber-400 text-emerald-950 font-extrabold px-2.5 py-0.5 rounded-full"></span>
                    <span id="alb-cat" class="bg-emerald-700 text-white font-semibold px-2.5 py-0.5 rounded-full"></span>
                    <span id="alb-meta" class="text-gray-300"></span>
                </div>
                <h4 id="alb-title" class="text-lg font-bold"></h4>
                <p id="alb-desc" class="text-sm text-gray-300 mt-1"></p>
                <p id="alb-counter" class="text-xs text-gray-400 mt-2"></p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-emerald-950 text-emerald-200 py-8 text-center text-sm">
        <div class="max-w-7xl mx-auto px-4">
            <p class="font-semibold text-white">PAC GP Ansor Cimerak</p>
            <p class="mt-1 text-emerald-400">&copy; <?= date('Y') ?> Sistem Informasi Pendataan Kader &amp; Publikasi GP Ansor Cimerak.</p>
        </div>
    </footer>

    <?php if (!empty($lightbox_items)): ?>
    <script>
        (function () {
            const ITEMS = <?= json_encode($lightbox_items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            let idx = 0;
            let isOpen = false;

            const modal = document.getElementById('archive-lightbox');
            const img = document.getElementById('alb-img');
            const yearEl = document.getElementById('alb-year');
            const catEl = document.getElementById('alb-cat');
            const metaEl = document.getElementById('alb-meta');
            const titleEl = document.getElementById('alb-title');
            const descEl = document.getElementById('alb-desc');
            const counterEl = document.getElementById('alb-counter');

            function render() {
                const item = ITEMS[idx];
                if (!item) return;
                img.src = item.src;
                img.alt = item.judul;
                yearEl.textContent = 'Tahun ' + item.tahun;
                catEl.textContent = item.kategori;
                const parts = [];
                if (item.tanggal) parts.push(item.tanggal);
                if (item.lokasi) parts.push(item.lokasi);
                metaEl.textContent = parts.join(' \u2022 ');
                titleEl.textContent = item.judul;
                descEl.textContent = item.keterangan || '';
                descEl.style.display = item.keterangan ? '' : 'none';
                counterEl.textContent = (idx + 1) + ' / ' + ITEMS.length;
                const navVisible = ITEMS.length > 1;
                document.getElementById('alb-prev').style.display = navVisible ? '' : 'none';
                document.getElementById('alb-next').style.display = navVisible ? '' : 'none';
            }

            function openAt(targetIdx) {
                idx = targetIdx;
                isOpen = true;
                render();
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function close() {
                isOpen = false;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            document.querySelectorAll('.open-lb-card').forEach(btn => {
                btn.addEventListener('click', function () {
                    const target = parseInt(this.getAttribute('data-lb-index') || '0', 10);
                    openAt(isNaN(target) ? 0 : target);
                });
            });

            document.getElementById('alb-close').addEventListener('click', close);
            document.getElementById('alb-prev').addEventListener('click', function () {
                idx = (idx - 1 + ITEMS.length) % ITEMS.length;
                render();
            });
            document.getElementById('alb-next').addEventListener('click', function () {
                idx = (idx + 1) % ITEMS.length;
                render();
            });
            modal.addEventListener('click', function (e) {
                if (e.target === modal) close();
            });
            document.addEventListener('keydown', function (e) {
                if (!isOpen) return;
                if (e.key === 'Escape') close();
                else if (e.key === 'ArrowRight') {
                    idx = (idx + 1) % ITEMS.length;
                    render();
                } else if (e.key === 'ArrowLeft') {
                    idx = (idx - 1 + ITEMS.length) % ITEMS.length;
                    render();
                }
            });
        })();
    </script>
    <?php endif; ?>

</body>
</html>
