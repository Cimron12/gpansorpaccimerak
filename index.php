<?php
require_once 'config/koneksi.php';

// Ambil statistik kader aktif, sebaran 11 ranting, dan jenjang kaderisasi
$stats        = $store->getKaderStats(null, true);
$total_kader  = $stats['total_kader'];
$total_ansor  = $stats['total_ansor'];
$total_banser = $stats['total_banser'];
$total_mds    = $stats['total_mds'];
$total_desa   = $store->countDesa();

$sebaran_desa   = $store->getKaderSebaranDesa(true);
$max_kader_desa = 0;
foreach ($sebaran_desa as $sd) {
    if ($sd['total'] > $max_kader_desa) {
        $max_kader_desa = $sd['total'];
    }
}
$jenjang_data        = $store->getKaderJenjangStats(null, true);
$jenjang_counts      = $jenjang_data['jenjang'];
$total_terkaderisasi = $jenjang_data['total_terkaderisasi'];
$persen_kaderisasi   = $total_kader > 0 ? round(($total_terkaderisasi / $total_kader) * 100) : 0;

// Ambil data Slideshow Galeri Masa ke Masa
$slideshow_rows  = $store->getGaleriSlideshow(null, 50);
$slideshow_years = $store->getGaleriYears(true);
$total_galeri    = $store->countGaleri(false);

$slides_payload = [];
foreach ($slideshow_rows as $g) {
    $slides_payload[] = [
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

// Ambil 6 publikasi terbaru
$pubData         = $store->getPublikasiList(1, 6);
$berita_list     = $pubData['rows'];
$total_publikasi = $pubData['total'];

$ogTitle = 'GP Ansor PAC Cimerak - Portal Publikasi, Galeri & Eksistensi Kader';
$ogDesc  = 'Portal resmi publikasi kegiatan, dokumentasi masa ke masa, dan sebaran kader PAC GP Ansor Kecamatan Cimerak di 11 Ranting/Desa.';
$ogImage = app_full_url('assets/banner-ansor.jpg');
$ogUrl   = app_full_url('index.php');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($ogTitle) ?></title>
    <meta name="description" content="<?= e($ogDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="GP Ansor PAC Cimerak">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDesc) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:url" content="<?= e($ogUrl) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .scrollbar-thin::-webkit-scrollbar { height: 6px; }
        .scrollbar-thin::-webkit-scrollbar-track { background: #ecfdf5; border-radius: 9999px; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background: #059669; border-radius: 9999px; }
        @keyframes slideFadeIn {
            from { opacity: 0.25; transform: scale(1.015); }
            to { opacity: 1; transform: scale(1); }
        }
        .slide-animate { animation: slideFadeIn 0.45s ease-out; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Navbar -->
    <nav class="bg-emerald-800 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="#beranda" class="flex items-center space-x-3">
                    <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-10 w-auto object-contain drop-shadow">
                    <div>
                        <span class="font-bold text-lg tracking-wide block leading-tight">GP ANSOR</span>
                        <span class="text-xs text-emerald-200 block">PAC Cimerak</span>
                    </div>
                </a>
                <div class="flex items-center space-x-5">
                    <a href="#beranda" class="hidden md:inline hover:text-emerald-200 text-sm font-medium">Beranda</a>
                    <a href="#galeri" class="hidden md:inline hover:text-amber-300 text-sm font-medium">Galeri Masa ke Masa</a>
                    <a href="#sebaran" class="hidden md:inline hover:text-emerald-200 text-sm font-medium">Sebaran Ranting</a>
                    <a href="#publikasi" class="hidden md:inline hover:text-emerald-200 text-sm font-medium">Publikasi</a>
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

    <!-- Hero Banner Statis (Tinggi Diperkecil Otomatis & Responsif) -->
    <header id="beranda" class="relative bg-emerald-950 overflow-hidden">
        <div class="max-w-7xl mx-auto relative">
            <img src="<?= e($base_url) ?>/assets/banner-ansor.jpg"
                 alt="Banner GP Ansor PAC Cimerak"
                 class="w-full h-36 sm:h-48 md:h-56 lg:h-64 object-cover object-center">
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-emerald-950/60 to-transparent"></div>
        </div>
    </header>

    <!-- Statistik Kader -->
    <section id="statistik" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl shadow-md p-5 border-t-4 border-emerald-600 text-center">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Total Kader Aktif</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-emerald-800 mt-1"><?= number_format($total_kader) ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-md p-5 border-t-4 border-teal-600 text-center">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Kader Ansor</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-teal-800 mt-1"><?= number_format($total_ansor) ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-md p-5 border-t-4 border-amber-500 text-center">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Personel Banser</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($total_banser) ?></p>
            </div>
            <div class="bg-white rounded-xl shadow-md p-5 border-t-4 border-indigo-600 text-center">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">MDS Rijalul Ansor</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-indigo-700 mt-1"><?= number_format($total_mds) ?></p>
            </div>
            <div class="col-span-2 sm:col-span-1 bg-white rounded-xl shadow-md p-5 border-t-4 border-emerald-900 text-center">
                <p class="text-xs sm:text-sm text-gray-500 font-medium">Ranting / Desa</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-emerald-900 mt-1"><?= number_format($total_desa) ?></p>
            </div>
        </div>
    </section>

    <!-- Galeri Slideshow Kegiatan Ansor Masa ke Masa -->
    <section id="galeri" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
            <div>
                <span class="inline-block text-xs font-bold uppercase tracking-widest text-emerald-700 bg-emerald-100 px-3 py-1 rounded-full mb-2">
                    Dokumentasi Sejarah &amp; Pergerakan
                </span>
                <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900">
                    Kegiatan Ansor Masa ke Masa
                </h2>
                <p class="text-gray-500 text-sm mt-1">
                    Rekam jejak khidmat dan perjuangan PAC GP Ansor Cimerak yang dikelompokkan tiap tahun.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php if (is_logged_in() && ($_SESSION['role'] ?? '') === 'pac'): ?>
                    <a href="<?= e($base_url) ?>/modules/galeri/tambah.php"
                       class="bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold text-xs sm:text-sm px-4 py-2 rounded-lg shadow-sm transition">
                        + Upload Foto
                    </a>
                <?php endif; ?>
                <a href="<?= e($base_url) ?>/galeri.php"
                   class="inline-flex items-center gap-1.5 bg-emerald-800 hover:bg-emerald-900 text-white font-semibold text-xs sm:text-sm px-4 py-2 rounded-lg shadow-sm transition">
                    Lihat Arsip Lengkap (<?= number_format($total_galeri) ?>) &rarr;
                </a>
            </div>
        </div>

        <?php if (!empty($slides_payload)): ?>
            <!-- Filter Tahun & Urutan Slideshow -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div id="slideshow-year-tabs" class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-thin">
                    <button type="button" data-year="all"
                            class="year-tab px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition bg-emerald-800 text-white shadow-sm">
                        Semua Tahun (<?= count($slides_payload) ?>)
                    </button>
                    <?php
                    $countByYear = [];
                    foreach ($slides_payload as $sp) {
                        $countByYear[$sp['tahun']] = ($countByYear[$sp['tahun']] ?? 0) + 1;
                    }
                    foreach ($slideshow_years as $th):
                    ?>
                        <button type="button" data-year="<?= (int)$th ?>"
                                class="year-tab px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition bg-white text-gray-700 border border-gray-200 hover:border-emerald-500 hover:text-emerald-800">
                            <?= (int)$th ?> <span class="opacity-70">(<?= (int)($countByYear[$th] ?? 0) ?>)</span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <button type="button" id="btn-sort-order"
                            class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 transition">
                        Urutan: Terbaru &rarr; Lama
                    </button>
                    <button type="button" id="btn-toggle-play"
                            class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-xs font-bold text-emerald-800 transition">
                        &#10074;&#10074; Jeda
                    </button>
                </div>
            </div>

            <!-- Stage Utama Slideshow -->
            <div id="slideshow-container" class="relative bg-emerald-950 rounded-2xl overflow-hidden shadow-xl border border-emerald-900/40 select-none">
                <div class="relative w-full h-[320px] sm:h-[420px] md:h-[490px] flex items-center justify-center overflow-hidden">
                    <!-- Latar Blur Halus agar Foto Portrait/Landscape Tetap Estetis Tanpa Terpotong -->
                    <img id="slide-bg-blur" src="" alt="" aria-hidden="true"
                         class="absolute inset-0 w-full h-full object-cover scale-110 blur-2xl opacity-35 transition-opacity duration-500">

                    <!-- Foto Utama -->
                    <img id="slide-main-img" src="" alt=""
                         title="Klik untuk memperbesar foto"
                         class="relative z-10 max-h-full max-w-full w-auto h-auto object-contain cursor-zoom-in transition duration-300">

                    <!-- Gradasi Bawah untuk Keterbacaan Caption -->
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-44 sm:h-48 bg-gradient-to-t from-black/90 via-black/55 to-transparent z-20"></div>

                    <!-- Badge Kanan Atas: Nomor Slide & Tombol Perbesar -->
                    <div class="absolute top-4 right-4 z-30 flex items-center gap-2">
                        <span id="slide-counter" class="bg-black/60 backdrop-blur-sm text-white text-xs font-bold px-3 py-1 rounded-full">
                            1 / <?= count($slides_payload) ?>
                        </span>
                        <button type="button" id="btn-open-lightbox"
                                title="Perbesar Foto"
                                class="bg-black/60 hover:bg-black/80 backdrop-blur-sm text-white text-xs font-semibold px-3 py-1 rounded-full transition">
                            &#x26F6; Perbesar
                        </button>
                    </div>

                    <!-- Badge Kiri Atas: Tahun Besar -->
                    <div class="absolute top-4 left-4 z-30">
                        <span id="slide-year-badge" class="inline-flex items-center gap-1.5 bg-amber-400 text-emerald-950 font-extrabold text-xs sm:text-sm px-3.5 py-1.5 rounded-full shadow-lg tracking-wide">
                            TAHUN -
                        </span>
                    </div>

                    <!-- Tombol Prev / Next -->
                    <button type="button" id="btn-prev-slide" aria-label="Slide sebelumnya"
                            class="absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 z-30 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-black/50 hover:bg-emerald-700 text-white flex items-center justify-center backdrop-blur-sm transition shadow-lg text-lg font-bold">
                        &#10094;
                    </button>
                    <button type="button" id="btn-next-slide" aria-label="Slide berikutnya"
                            class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 z-30 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-black/50 hover:bg-emerald-700 text-white flex items-center justify-center backdrop-blur-sm transition shadow-lg text-lg font-bold">
                        &#10095;
                    </button>

                    <!-- Caption Overlay -->
                    <div class="absolute inset-x-0 bottom-0 z-30 p-4 sm:p-6 md:p-7 text-white">
                        <div class="flex flex-wrap items-center gap-2 text-xs mb-1.5">
                            <span id="slide-category" class="bg-emerald-600/90 text-white font-semibold px-2.5 py-0.5 rounded-full"></span>
                            <span id="slide-meta" class="text-emerald-100/90"></span>
                        </div>
                        <h3 id="slide-title" class="text-lg sm:text-2xl font-extrabold leading-snug drop-shadow"></h3>
                        <p id="slide-desc" class="text-xs sm:text-sm text-gray-200 mt-1 line-clamp-2 max-w-3xl"></p>
                    </div>
                </div>

                <!-- Progress Bar Autoplay -->
                <div class="h-1 bg-emerald-950 w-full">
                    <div id="slide-progress" class="h-full bg-amber-400 transition-all duration-100" style="width: 0%;"></div>
                </div>
            </div>

            <!-- Strip Thumbnail Navigasi Cepat -->
            <div id="slideshow-thumbs" class="mt-3 flex items-center gap-2.5 overflow-x-auto pb-2 scrollbar-thin"></div>
        <?php else: ?>
            <!-- Tampilan Awal Jika Belum Ada Foto -->
            <div class="bg-gradient-to-br from-emerald-900 to-emerald-950 rounded-2xl p-8 sm:p-12 text-center text-white shadow-lg border border-emerald-800">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-400/20 border border-amber-300/40 flex items-center justify-center text-amber-300 text-3xl mb-4">
                    &#128247;
                </div>
                <h3 class="text-xl font-bold">Galeri Slideshow Masa ke Masa Siap Diisi</h3>
                <p class="text-emerald-200 text-sm max-w-xl mx-auto mt-2">
                    Dokumentasi kegiatan GP Ansor PAC Cimerak dari tahun ke tahun akan tampil otomatis di sini sebagai slideshow interaktif.
                </p>
                <?php if (is_logged_in() && ($_SESSION['role'] ?? '') === 'pac'): ?>
                    <a href="<?= e($base_url) ?>/modules/galeri/tambah.php"
                       class="inline-block mt-5 bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold text-sm px-5 py-2.5 rounded-lg shadow transition">
                        + Upload Foto Kegiatan Pertama
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Eksistensi & Sebaran Kader di 11 Ranting -->
    <section id="sebaran" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-4">
        <div class="mb-6">
            <span class="inline-block text-xs font-bold uppercase tracking-widest text-teal-700 bg-teal-100 px-3 py-1 rounded-full mb-2">
                Eksistensi Organisasi
            </span>
            <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900">
                Sebaran Kader 11 Ranting Kecamatan Cimerak
            </h2>
            <p class="text-gray-500 text-sm mt-1">
                Rekapitulasi kekuatan kader aktif per desa dan capaian jenjang kaderisasi (data pribadi kader tetap terlindungi).
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kartu Sebaran 11 Desa -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-base text-gray-900">Rekap Kader Aktif per Ranting / Desa</h3>
                    <span class="text-xs text-gray-400">Total <?= number_format($total_kader) ?> kader aktif</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                    <?php foreach ($sebaran_desa as $sd): ?>
                        <?php $barWidth = $max_kader_desa > 0 ? max(4, (int)round(($sd['total'] / $max_kader_desa) * 100)) : 0; ?>
                        <div class="p-3 rounded-xl bg-gray-50/80 border border-gray-100">
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-bold text-gray-800">Ranting <?= e($sd['nama_desa']) ?></span>
                                <span class="font-extrabold text-emerald-800"><?= number_format($sd['total']) ?></span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden mb-2">
                                <div class="bg-gradient-to-r from-emerald-600 to-teal-500 h-2 rounded-full transition-all duration-500"
                                     style="width: <?= $sd['total'] > 0 ? $barWidth : 0 ?>%;"></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-gray-500">
                                <span>Ansor: <strong class="text-teal-800"><?= (int)$sd['ansor'] ?></strong></span>
                                <span>&bull;</span>
                                <span>Banser: <strong class="text-amber-700"><?= (int)$sd['banser'] ?></strong></span>
                                <span>&bull;</span>
                                <span>MDS: <strong class="text-indigo-700"><?= (int)$sd['mds'] ?></strong></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Kolom Kanan: Jenjang Kaderisasi & Profil Singkat -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-bold text-base text-gray-900">Capaian Kaderisasi</h3>
                        <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-2.5 py-0.5 rounded-full">
                            <?= $persen_kaderisasi ?>% Terkader
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mb-4">
                        Sebaran kader aktif berdasarkan jenjang pelatihan resmi GP Ansor &amp; Banser.
                    </p>
                    <div class="space-y-2.5 text-xs">
                        <?php
                        $jenjangLabels = [
                            'PKD'              => ['label' => 'PKD (Pelatihan Kepemimpinan Dasar)', 'color' => 'bg-emerald-600'],
                            'Diklatsar'        => ['label' => 'Diklatsar Banser', 'color' => 'bg-amber-500'],
                            'PKL'              => ['label' => 'PKL (Pelatihan Kepemimpinan Lanjutan)', 'color' => 'bg-teal-600'],
                            'Susbalan'         => ['label' => 'Susbalan Banser', 'color' => 'bg-orange-500'],
                            'PKN'              => ['label' => 'PKN (Pelatihan Kepemimpinan Nasional)', 'color' => 'bg-emerald-800'],
                            'Susbanpim'        => ['label' => 'Susbanpim Banser', 'color' => 'bg-indigo-600'],
                            'Belum Kaderisasi' => ['label' => 'Anggota / Belum Kaderisasi', 'color' => 'bg-gray-400'],
                        ];
                        foreach ($jenjangLabels as $key => $meta):
                            $cnt = (int)($jenjang_counts[$key] ?? 0);
                            $pct = $total_kader > 0 ? (int)round(($cnt / $total_kader) * 100) : 0;
                        ?>
                            <div>
                                <div class="flex justify-between mb-1">
                                    <span class="font-medium text-gray-700"><?= e($meta['label']) ?></span>
                                    <span class="font-bold text-gray-900"><?= number_format($cnt) ?></span>
                                </div>
                                <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="<?= $meta['color'] ?> h-1.5 rounded-full" style="width: <?= $pct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-emerald-900 to-emerald-950 text-white rounded-2xl p-6 shadow-md">
                    <h3 class="font-extrabold text-base text-amber-300">Khidmat PAC GP Ansor Cimerak</h3>
                    <p class="text-xs text-emerald-100 leading-relaxed mt-2">
                        Wadah kaderisasi pemuda Nahdlatul Ulama di Kecamatan Cimerak dalam meneguhkan nilai Ahlussunnah wal Jama'ah An-Nahdliyah, menjaga keutuhan NKRI, serta memperkuat pengabdian sosial-keagamaan hingga tingkat ranting.
                    </p>
                    <div class="mt-4 pt-3 border-t border-emerald-800 flex items-center justify-between text-xs text-emerald-200">
                        <span>11 Pimpinan Ranting</span>
                        <a href="<?= e($base_url) ?>/galeri.php" class="text-amber-300 font-bold hover:underline">
                            Lihat Jejak Kegiatan &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Berita & Publikasi -->
    <section id="publikasi" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <span class="inline-block text-xs font-bold uppercase tracking-widest text-emerald-700 bg-emerald-100 px-3 py-1 rounded-full mb-2">
                    Kabar Terkini
                </span>
                <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900">Publikasi &amp; Kegiatan</h2>
                <p class="text-gray-500 text-sm mt-1">Berita kegiatan, pengumuman, dan opini dari PAC &amp; Ranting GP Ansor Cimerak</p>
            </div>
            <a href="<?= e($base_url) ?>/publikasi.php"
               class="inline-flex items-center gap-1.5 bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-xs sm:text-sm px-4 py-2 rounded-lg shadow-sm transition self-start sm:self-auto">
                Lihat Semua Publikasi (<?= number_format($total_publikasi) ?>) &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php if (!empty($berita_list)): ?>
                <?php foreach ($berita_list as $row): ?>
                    <article class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-md transition">
                        <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" class="h-44 bg-emerald-100 flex items-center justify-center text-emerald-700 font-semibold overflow-hidden">
                            <?php if (!empty($row['gambar'])): ?>
                                <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($row['gambar'])) ?>" alt="<?= e($row['judul']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-300">
                            <?php else: ?>
                                <span>Dokumentasi GP Ansor Cimerak</span>
                            <?php endif; ?>
                        </a>
                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-center justify-between text-xs text-gray-500 mb-2">
                                <span class="bg-emerald-100 text-emerald-800 font-semibold px-2.5 py-0.5 rounded-full">
                                    <?= e($row['kategori']) ?>
                                </span>
                                <span><?= e(format_tanggal_id($row['tanggal_publish'])) ?></span>
                            </div>
                            <h3 class="font-bold text-lg text-gray-900 mb-2 leading-snug">
                                <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" class="hover:text-emerald-700 transition">
                                    <?= e($row['judul']) ?>
                                </a>
                            </h3>
                            <p class="text-gray-600 text-sm flex-1 line-clamp-3">
                                <?= e(str_excerpt($row['isi_berita'], 140)) ?>
                            </p>
                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                                <span class="text-gray-400">Oleh: <?= e($row['penulis'] ?? 'Admin PAC') ?></span>
                                <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" class="text-emerald-700 font-semibold hover:underline">
                                    Baca Selengkapnya &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-3 text-center py-12 bg-white rounded-xl border border-dashed border-gray-300 text-gray-500">
                    Belum ada publikasi yang diterbitkan.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Lightbox Modal untuk Memperbesar Foto Slideshow -->
    <div id="lightbox-modal" class="fixed inset-0 z-[100] hidden bg-black/90 backdrop-blur-sm items-center justify-center p-4">
        <button type="button" id="lb-close" aria-label="Tutup"
                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-2xl font-bold flex items-center justify-center transition">
            &times;
        </button>
        <button type="button" id="lb-prev" aria-label="Foto sebelumnya"
                class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/15 hover:bg-emerald-700 text-white text-xl font-bold flex items-center justify-center transition">
            &#10094;
        </button>
        <button type="button" id="lb-next" aria-label="Foto berikutnya"
                class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/15 hover:bg-emerald-700 text-white text-xl font-bold flex items-center justify-center transition">
            &#10095;
        </button>

        <div class="max-w-5xl w-full flex flex-col items-center">
            <img id="lb-img" src="" alt="" class="max-h-[75vh] max-w-full rounded-xl shadow-2xl object-contain">
            <div class="mt-4 text-center text-white max-w-2xl px-2">
                <div class="flex flex-wrap items-center justify-center gap-2 text-xs mb-1">
                    <span id="lb-year" class="bg-amber-400 text-emerald-950 font-extrabold px-2.5 py-0.5 rounded-full"></span>
                    <span id="lb-cat" class="bg-emerald-700 text-white font-semibold px-2.5 py-0.5 rounded-full"></span>
                    <span id="lb-meta" class="text-gray-300"></span>
                </div>
                <h4 id="lb-title" class="text-lg font-bold"></h4>
                <p id="lb-desc" class="text-sm text-gray-300 mt-1"></p>
            </div>
        </div>
    </div>

    <!-- Footer Profesional -->
    <footer class="bg-emerald-950 text-emerald-200 pt-12 pb-8 text-sm border-t-4 border-amber-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pb-8 border-b border-emerald-900">
                <div>
                    <div class="flex items-center space-x-3 mb-3">
                        <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-10 w-auto object-contain">
                        <div>
                            <span class="font-extrabold text-white text-base tracking-wide block leading-tight">GP ANSOR</span>
                            <span class="text-xs text-amber-300 font-semibold block">PAC Kecamatan Cimerak</span>
                        </div>
                    </div>
                    <p class="text-xs text-emerald-300 leading-relaxed">
                        Portal resmi publikasi kegiatan, dokumentasi sejarah kader masa ke masa, serta pusat pendataan kader Ansor, Banser, dan MDS Rijalul Ansor di wilayah Kecamatan Cimerak.
                    </p>
                </div>

                <div>
                    <h4 class="font-bold text-white uppercase text-xs tracking-wider mb-3">Navigasi Portal</h4>
                    <ul class="space-y-2 text-xs text-emerald-300">
                        <li><a href="#beranda" class="hover:text-amber-300 transition">Beranda</a></li>
                        <li><a href="#galeri" class="hover:text-amber-300 transition">Slideshow Kegiatan Masa ke Masa</a></li>
                        <li><a href="<?= e($base_url) ?>/galeri.php" class="hover:text-amber-300 transition">Arsip Galeri Tiap Tahun</a></li>
                        <li><a href="#sebaran" class="hover:text-amber-300 transition">Sebaran Kader 11 Ranting</a></li>
                        <li><a href="<?= e($base_url) ?>/publikasi.php" class="hover:text-amber-300 transition">Semua Publikasi &amp; Berita</a></li>
                        <li><a href="<?= e($base_url) ?>/auth/login.php" class="hover:text-amber-300 transition">Portal Admin PAC &amp; Ranting</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="font-bold text-white uppercase text-xs tracking-wider mb-3">11 Wilayah Ranting Cimerak</h4>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($sebaran_desa as $sd): ?>
                            <span class="bg-emerald-900/80 border border-emerald-800 text-emerald-100 text-[11px] px-2.5 py-1 rounded-full">
                                <?= e($sd['nama_desa']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-emerald-400">
                <p>&copy; <?= date('Y') ?> PAC GP Ansor Kecamatan Cimerak. Seluruh hak cipta dilindungi.</p>
                <p class="text-emerald-300/80">Sistem Informasi Publikasi &amp; Eksistensi Kader</p>
            </div>
        </div>
    </footer>

    <?php if (!empty($slides_payload)): ?>
    <script>
        (function () {
            const ALL_SLIDES = <?= json_encode($slides_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            if (!Array.isArray(ALL_SLIDES) || ALL_SLIDES.length === 0) return;

            let selectedYear = 'all';
            let sortAsc = false;
            let activeSlides = [];
            let currentIndex = 0;
            let isPlaying = true;
            let isHovered = false;
            let isLightboxOpen = false;
            const INTERVAL_MS = 5000;
            let elapsedMs = 0;
            let tickTimer = null;

            const container = document.getElementById('slideshow-container');
            const bgBlur = document.getElementById('slide-bg-blur');
            const mainImg = document.getElementById('slide-main-img');
            const counterEl = document.getElementById('slide-counter');
            const yearBadgeEl = document.getElementById('slide-year-badge');
            const catEl = document.getElementById('slide-category');
            const metaEl = document.getElementById('slide-meta');
            const titleEl = document.getElementById('slide-title');
            const descEl = document.getElementById('slide-desc');
            const progressEl = document.getElementById('slide-progress');
            const thumbsWrap = document.getElementById('slideshow-thumbs');

            const btnPrev = document.getElementById('btn-prev-slide');
            const btnNext = document.getElementById('btn-next-slide');
            const btnPlay = document.getElementById('btn-toggle-play');
            const btnSort = document.getElementById('btn-sort-order');
            const btnOpenLb = document.getElementById('btn-open-lightbox');
            const yearTabs = document.querySelectorAll('.year-tab');

            const lbModal = document.getElementById('lightbox-modal');
            const lbImg = document.getElementById('lb-img');
            const lbYear = document.getElementById('lb-year');
            const lbCat = document.getElementById('lb-cat');
            const lbMeta = document.getElementById('lb-meta');
            const lbTitle = document.getElementById('lb-title');
            const lbDesc = document.getElementById('lb-desc');
            const lbClose = document.getElementById('lb-close');
            const lbPrev = document.getElementById('lb-prev');
            const lbNext = document.getElementById('lb-next');

            function buildFilteredSlides() {
                let list = selectedYear === 'all'
                    ? ALL_SLIDES.slice()
                    : ALL_SLIDES.filter(s => String(s.tahun) === String(selectedYear));

                if (sortAsc) {
                    list.reverse();
                }
                activeSlides = list;
                currentIndex = 0;
                elapsedMs = 0;
                renderThumbnails();
                renderSlide(true);
            }

            function formatMeta(slide) {
                const parts = [];
                if (slide.tanggal) parts.push(slide.tanggal);
                if (slide.lokasi) parts.push(slide.lokasi);
                return parts.join(' \u2022 ');
            }

            function renderSlide(animate) {
                if (!activeSlides.length) return;
                const slide = activeSlides[currentIndex];

                bgBlur.src = slide.src;
                mainImg.src = slide.src;
                mainImg.alt = slide.judul;

                if (animate) {
                    mainImg.classList.remove('slide-animate');
                    void mainImg.offsetWidth;
                    mainImg.classList.add('slide-animate');
                }

                counterEl.textContent = (currentIndex + 1) + ' / ' + activeSlides.length;
                yearBadgeEl.textContent = 'TAHUN ' + slide.tahun;
                catEl.textContent = slide.kategori;
                metaEl.textContent = formatMeta(slide);
                titleEl.textContent = slide.judul;
                descEl.textContent = slide.keterangan || '';
                descEl.style.display = slide.keterangan ? '' : 'none';

                const navVisible = activeSlides.length > 1;
                btnPrev.style.display = navVisible ? '' : 'none';
                btnNext.style.display = navVisible ? '' : 'none';
                lbPrev.style.display = navVisible ? '' : 'none';
                lbNext.style.display = navVisible ? '' : 'none';
                progressEl.style.width = '0%';

                // Update highlight thumbnail
                const thumbBtns = thumbsWrap.querySelectorAll('.thumb-item');
                thumbBtns.forEach((btn, idx) => {
                    if (idx === currentIndex) {
                        btn.classList.add('ring-2', 'ring-amber-400', 'opacity-100', 'scale-[1.02]');
                        btn.classList.remove('opacity-65');
                        btn.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
                    } else {
                        btn.classList.remove('ring-2', 'ring-amber-400', 'opacity-100', 'scale-[1.02]');
                        btn.classList.add('opacity-65');
                    }
                });

                if (isLightboxOpen) {
                    syncLightbox();
                }
            }

            function renderThumbnails() {
                thumbsWrap.innerHTML = '';
                activeSlides.forEach((slide, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'thumb-item relative flex-shrink-0 w-24 sm:w-28 h-16 sm:h-[72px] rounded-xl overflow-hidden bg-emerald-950 border border-gray-200 transition opacity-65 hover:opacity-100 focus:outline-none';
                    btn.title = slide.tahun + ' - ' + slide.judul;

                    const img = document.createElement('img');
                    img.src = slide.src;
                    img.alt = slide.judul;
                    img.loading = 'lazy';
                    img.className = 'w-full h-full object-cover';

                    const badge = document.createElement('span');
                    badge.className = 'absolute bottom-1 left-1 bg-emerald-950/85 text-amber-300 text-[10px] font-extrabold px-1.5 py-0.5 rounded';
                    badge.textContent = String(slide.tahun);

                    btn.appendChild(img);
                    btn.appendChild(badge);
                    btn.addEventListener('click', function () {
                        currentIndex = idx;
                        elapsedMs = 0;
                        renderSlide(true);
                    });
                    thumbsWrap.appendChild(btn);
                });
            }

            function nextSlide() {
                if (activeSlides.length <= 1) return;
                currentIndex = (currentIndex + 1) % activeSlides.length;
                elapsedMs = 0;
                renderSlide(true);
            }

            function prevSlide() {
                if (activeSlides.length <= 1) return;
                currentIndex = (currentIndex - 1 + activeSlides.length) % activeSlides.length;
                elapsedMs = 0;
                renderSlide(true);
            }

            function syncLightbox() {
                const slide = activeSlides[currentIndex];
                if (!slide) return;
                lbImg.src = slide.src;
                lbImg.alt = slide.judul;
                lbYear.textContent = 'Tahun ' + slide.tahun;
                lbCat.textContent = slide.kategori;
                lbMeta.textContent = formatMeta(slide);
                lbTitle.textContent = slide.judul;
                lbDesc.textContent = slide.keterangan || '';
                lbDesc.style.display = slide.keterangan ? '' : 'none';
            }

            function openLightbox() {
                isLightboxOpen = true;
                syncLightbox();
                lbModal.classList.remove('hidden');
                lbModal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }

            function closeLightbox() {
                isLightboxOpen = false;
                lbModal.classList.add('hidden');
                lbModal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            function startTicker() {
                if (tickTimer) clearInterval(tickTimer);
                tickTimer = setInterval(function () {
                    if (!isPlaying || isHovered || isLightboxOpen || activeSlides.length <= 1) {
                        return;
                    }
                    elapsedMs += 100;
                    const pct = Math.min(100, (elapsedMs / INTERVAL_MS) * 100);
                    progressEl.style.width = pct + '%';
                    if (elapsedMs >= INTERVAL_MS) {
                        nextSlide();
                    }
                }, 100);
            }

            // Event listeners
            btnNext.addEventListener('click', nextSlide);
            btnPrev.addEventListener('click', prevSlide);

            btnPlay.addEventListener('click', function () {
                isPlaying = !isPlaying;
                btnPlay.innerHTML = isPlaying ? '&#10074;&#10074; Jeda' : '&#9654; Putar';
                if (!isPlaying) {
                    progressEl.style.width = '0%';
                }
            });

            btnSort.addEventListener('click', function () {
                sortAsc = !sortAsc;
                btnSort.innerHTML = sortAsc
                    ? 'Urutan: Lama &rarr; Terbaru'
                    : 'Urutan: Terbaru &rarr; Lama';
                buildFilteredSlides();
            });

            yearTabs.forEach(tab => {
                tab.addEventListener('click', function () {
                    selectedYear = this.getAttribute('data-year') || 'all';
                    yearTabs.forEach(t => {
                        t.classList.remove('bg-emerald-800', 'text-white', 'shadow-sm', 'font-bold');
                        t.classList.add('bg-white', 'text-gray-700', 'border', 'border-gray-200', 'font-semibold');
                    });
                    this.classList.add('bg-emerald-800', 'text-white', 'shadow-sm', 'font-bold');
                    this.classList.remove('bg-white', 'text-gray-700', 'border', 'border-gray-200', 'font-semibold');
                    buildFilteredSlides();
                });
            });

            container.addEventListener('mouseenter', () => { isHovered = true; });
            container.addEventListener('mouseleave', () => { isHovered = false; });

            // Dukungan geser sentuh (mobile swipe)
            let touchStartX = 0;
            container.addEventListener('touchstart', e => {
                touchStartX = e.changedTouches[0].screenX;
            }, { passive: true });
            container.addEventListener('touchend', e => {
                const diff = e.changedTouches[0].screenX - touchStartX;
                if (Math.abs(diff) > 45) {
                    if (diff < 0) nextSlide();
                    else prevSlide();
                }
            }, { passive: true });

            mainImg.addEventListener('click', openLightbox);
            btnOpenLb.addEventListener('click', openLightbox);
            lbClose.addEventListener('click', closeLightbox);
            lbPrev.addEventListener('click', prevSlide);
            lbNext.addEventListener('click', nextSlide);
            lbModal.addEventListener('click', function (e) {
                if (e.target === lbModal) closeLightbox();
            });

            document.addEventListener('keydown', function (e) {
                if (!isLightboxOpen) return;
                if (e.key === 'Escape') closeLightbox();
                else if (e.key === 'ArrowRight') nextSlide();
                else if (e.key === 'ArrowLeft') prevSlide();
            });

            buildFilteredSlides();
            startTicker();
        })();
    </script>
    <?php endif; ?>

</body>
</html>
