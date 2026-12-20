<?php
require_once 'config/koneksi.php';

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
    redirect_to('publikasi.php');
}

$berita = $store->findPublikasiBySlug($slug);
if (!$berita) {
    redirect_to('publikasi.php');
}

$related = $store->getRelatedPublikasi((int)$berita['id_berita'], (string)($berita['kategori'] ?? ''), 3);

$articleUrl   = app_full_url('berita.php?slug=' . urlencode($berita['slug']));
$articleDesc  = str_excerpt($berita['isi_berita'] ?? '', 160);
$articleImage = !empty($berita['gambar'])
    ? app_full_url('assets/uploads/' . basename((string)$berita['gambar']))
    : app_full_url('assets/banner-ansor.jpg');

$waShareText = $berita['judul'] . ' - GP Ansor PAC Cimerak ' . $articleUrl;
$waShareUrl  = 'https://wa.me/?text=' . rawurlencode($waShareText);
$fbShareUrl  = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($articleUrl);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($berita['judul']) ?> - GP Ansor PAC Cimerak</title>
    <meta name="description" content="<?= e($articleDesc) ?>">
    <!-- Open Graph / WhatsApp / Facebook Preview -->
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="GP Ansor PAC Cimerak">
    <meta property="og:title" content="<?= e($berita['judul']) ?>">
    <meta property="og:description" content="<?= e($articleDesc) ?>">
    <meta property="og:image" content="<?= e($articleImage) ?>">
    <meta property="og:url" content="<?= e($articleUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($berita['judul']) ?>">
    <meta name="twitter:description" content="<?= e($articleDesc) ?>">
    <meta name="twitter:image" content="<?= e($articleImage) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Navbar -->
    <nav class="bg-emerald-800 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 h-16 flex justify-between items-center">
            <a href="<?= e($base_url) ?>/index.php" class="flex items-center space-x-2.5">
                <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-9 w-auto object-contain drop-shadow">
                <span class="font-bold text-base sm:text-lg tracking-wide">GP ANSOR CIMERAK</span>
            </a>
            <div class="flex items-center gap-4 text-sm">
                <a href="<?= e($base_url) ?>/galeri.php" class="hidden sm:inline text-emerald-100 hover:text-white">Galeri</a>
                <a href="<?= e($base_url) ?>/publikasi.php" class="text-emerald-100 hover:text-white font-medium">Semua Publikasi</a>
                <a href="<?= e($base_url) ?>/index.php" class="bg-emerald-700 hover:bg-emerald-600 px-3 py-1.5 rounded-lg text-xs font-semibold transition">&larr; Beranda</a>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 py-8 sm:py-10">
        <!-- Breadcrumb -->
        <div class="text-xs text-gray-500 mb-4 flex flex-wrap items-center gap-1.5">
            <a href="<?= e($base_url) ?>/index.php" class="hover:text-emerald-700">Beranda</a>
            <span>/</span>
            <a href="<?= e($base_url) ?>/publikasi.php" class="hover:text-emerald-700">Publikasi</a>
            <span>/</span>
            <a href="<?= e($base_url) ?>/publikasi.php?kategori=<?= urlencode($berita['kategori']) ?>" class="text-emerald-700 font-semibold hover:underline">
                <?= e($berita['kategori']) ?>
            </a>
        </div>

        <article class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <?php if (!empty($berita['gambar'])): ?>
                <div class="bg-emerald-950/5">
                    <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($berita['gambar'])) ?>"
                         alt="<?= e($berita['judul']) ?>"
                         class="w-full max-h-[460px] object-cover">
                </div>
            <?php endif; ?>

            <div class="p-6 sm:p-8 md:p-10">
                <div class="flex flex-wrap items-center gap-2.5 text-xs text-gray-500 mb-3">
                    <span class="bg-emerald-100 text-emerald-800 font-bold px-3 py-1 rounded-full">
                        <?= e($berita['kategori']) ?>
                    </span>
                    <span><?= e(format_tanggal_id($berita['tanggal_publish'])) ?></span>
                    <span>&bull;</span>
                    <span>Oleh <strong class="text-gray-700"><?= e($berita['penulis'] ?? 'Admin PAC') ?></strong></span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-snug mb-6">
                    <?= e($berita['judul']) ?>
                </h1>

                <div class="text-gray-700 leading-relaxed space-y-4 text-base">
                    <?= nl2br(e($berita['isi_berita'])) ?>
                </div>

                <!-- Bagikan Publikasi -->
                <div class="mt-8 pt-6 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Bagikan Publikasi Ini:</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="<?= e($waShareUrl) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition shadow-sm">
                            WhatsApp
                        </a>
                        <a href="<?= e($fbShareUrl) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition shadow-sm">
                            Facebook
                        </a>
                        <button type="button" id="btn-copy-link" data-url="<?= e($articleUrl) ?>"
                                class="inline-flex items-center gap-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold px-3.5 py-2 rounded-lg transition">
                            Salin Tautan
                        </button>
                    </div>
                </div>
            </div>
        </article>

        <!-- Publikasi Terkait / Lainnya -->
        <?php if (!empty($related)): ?>
            <section class="mt-12">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-xl font-extrabold text-gray-900">Publikasi Lainnya</h2>
                    <a href="<?= e($base_url) ?>/publikasi.php" class="text-xs font-bold text-emerald-700 hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <?php foreach ($related as $rel): ?>
                        <article class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-md transition">
                            <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($rel['slug']) ?>" class="h-36 bg-emerald-100 flex items-center justify-center text-emerald-700 text-xs font-semibold overflow-hidden">
                                <?php if (!empty($rel['gambar'])): ?>
                                    <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($rel['gambar'])) ?>" alt="<?= e($rel['judul']) ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span>GP Ansor Cimerak</span>
                                <?php endif; ?>
                            </a>
                            <div class="p-4 flex-1 flex flex-col">
                                <span class="text-[11px] font-semibold text-emerald-700 mb-1"><?= e($rel['kategori']) ?> &bull; <?= e(format_tanggal_id($rel['tanggal_publish'])) ?></span>
                                <h3 class="font-bold text-sm text-gray-900 leading-snug line-clamp-2">
                                    <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($rel['slug']) ?>" class="hover:text-emerald-700">
                                        <?= e($rel['judul']) ?>
                                    </a>
                                </h3>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-emerald-950 text-emerald-200 py-8 text-center text-sm mt-8">
        <div class="max-w-5xl mx-auto px-4">
            <p class="font-semibold text-white">PAC GP Ansor Cimerak</p>
            <p class="mt-1 text-emerald-400">&copy; <?= date('Y') ?> Sistem Informasi Pendataan Kader &amp; Publikasi GP Ansor Cimerak.</p>
        </div>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('btn-copy-link');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const url = this.getAttribute('data-url') || window.location.href;
                const onSuccess = () => {
                    const prev = btn.textContent;
                    btn.textContent = 'Tautan Disalin!';
                    btn.classList.remove('bg-gray-100', 'text-gray-800');
                    btn.classList.add('bg-emerald-700', 'text-white');
                    setTimeout(() => {
                        btn.textContent = prev;
                        btn.classList.add('bg-gray-100', 'text-gray-800');
                        btn.classList.remove('bg-emerald-700', 'text-white');
                    }, 2200);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(onSuccess).catch(() => {});
                } else {
                    const input = document.createElement('input');
                    input.value = url;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    document.body.removeChild(input);
                    onSuccess();
                }
            });
        })();
    </script>
</body>
</html>
