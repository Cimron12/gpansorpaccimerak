<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title      = 'Upload Foto Kegiatan';
$allowedKategori = [
    'Kegiatan PAC',
    'Kaderisasi',
    'Banser',
    'MDS Rijalul Ansor',
    'Sosial & Keagamaan',
    'Kegiatan Ranting',
];
$daftar_desa = $store->getAllDesa();
$maxYear     = (int)date('Y') + 1;
$minYear     = 1934; // Tahun berdirinya GP Ansor
$error       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $judul            = trim((string)($_POST['judul'] ?? ''));
        $tahun            = (int)($_POST['tahun'] ?? 0);
        $tanggal_kegiatan = trim((string)($_POST['tanggal_kegiatan'] ?? ''));
        $lokasi           = trim((string)($_POST['lokasi'] ?? ''));
        $kategori         = (string)($_POST['kategori'] ?? 'Kegiatan PAC');
        $keterangan       = trim((string)($_POST['keterangan'] ?? ''));
        $tampil_slideshow = isset($_POST['tampil_slideshow']);

        if ($tanggal_kegiatan !== '' && !is_valid_date($tanggal_kegiatan)) {
            $error = 'Format tanggal kegiatan tidak valid.';
        } elseif ($judul === '') {
            $error = 'Judul kegiatan wajib diisi.';
        } elseif ($tahun < $minYear || $tahun > $maxYear) {
            $error = 'Tahun kegiatan harus di antara ' . $minYear . ' sampai ' . $maxYear . '.';
        } elseif (!in_array($kategori, $allowedKategori, true)) {
            $error = 'Kategori kegiatan tidak valid.';
        } elseif (empty($_FILES['gambar']['name'])) {
            $error = 'Foto kegiatan wajib diunggah.';
        } else {
            $settings  = $store->getSettings();
            $uploadDir = __DIR__ . '/../../assets/uploads/galeri';
            $uploadRes = handle_image_upload($_FILES['gambar'], $uploadDir, 8388608, 'galeri_', $settings);

            if ($uploadRes['error'] !== null) {
                $error = $uploadRes['error'];
            } elseif (empty($uploadRes['filename'])) {
                $error = 'Foto kegiatan wajib diunggah.';
            } else {
                $nama_gambar = $uploadRes['filename'];
                $driveRes    = backup_image_to_gdrive((string)$uploadRes['path'], $nama_gambar, 'galeri/' . $tahun, $settings);

                $saveRes = $store->insertGaleri([
                    'judul'            => $judul,
                    'tahun'            => $tahun,
                    'tanggal_kegiatan' => $tanggal_kegiatan,
                    'lokasi'           => $lokasi,
                    'kategori'         => $kategori,
                    'keterangan'       => $keterangan,
                    'gambar'           => $nama_gambar,
                    'drive_file_id'    => !empty($driveRes['ok']) ? $driveRes['file_id'] : null,
                    'drive_url'        => !empty($driveRes['ok']) ? $driveRes['drive_url'] : null,
                    'tampil_slideshow' => $tampil_slideshow,
                    'diunggah_oleh'    => (int)$_SESSION['id_user'],
                ]);

                if (!empty($saveRes['ok'])) {
                    $msg = 'Foto kegiatan tahun ' . $tahun . ' berhasil ditambahkan ke Galeri!';
                    if (!empty($uploadRes['compressed']) && $uploadRes['orig_bytes'] > $uploadRes['final_bytes']) {
                        $msg .= ' Dikompresi otomatis (' . format_bytes_human($uploadRes['orig_bytes']) . ' → ' . format_bytes_human($uploadRes['final_bytes']) . ').';
                    }
                    if (!empty($driveRes['ok'])) {
                        $msg .= ' Backup Google Drive berhasil.';
                    } elseif (empty($driveRes['skipped']) && !empty($driveRes['error'])) {
                        $msg .= ' (Catatan: backup Drive tertunda — bisa disinkronkan di menu Penyimpanan & Backup Drive).';
                    }
                    set_flash('success', $msg);
                    redirect_to('modules/galeri/index.php');
                }

                $uploadedFile = $uploadDir . DIRECTORY_SEPARATOR . basename($nama_gambar);
                if (is_file($uploadedFile)) {
                    @unlink($uploadedFile);
                }

                $error = 'Gagal menyimpan data galeri. Silakan coba lagi.';
            }
        }
    }
}

$valTahun = isset($_POST['tahun']) && (int)$_POST['tahun'] > 0 ? (int)$_POST['tahun'] : (int)date('Y');
$valSlide = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['tampil_slideshow']) : true;

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="max-w-3xl bg-white rounded-xl shadow-sm p-6">
    <div class="mb-5 pb-4 border-b border-gray-100">
        <h2 class="text-base font-bold text-gray-800">Tambah Dokumentasi Kegiatan Ansor Masa ke Masa</h2>
        <p class="text-xs text-gray-500 mt-0.5">Unggah foto bersejarah maupun kegiatan terbaru PAC / Ranting GP Ansor Cimerak dan kelompokkan berdasarkan tahun.</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-5">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-5">
        <?= csrf_field() ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul / Nama Kegiatan *</label>
            <input type="text" name="judul" required value="<?= e($_POST['judul'] ?? '') ?>"
                   placeholder="Contoh: Pelantikan PAC GP Ansor Cimerak / Diklatsar Banser Angkatan II"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tahun Kegiatan *</label>
                <input type="number" id="input-tahun" name="tahun" required min="<?= $minYear ?>" max="<?= $maxYear ?>"
                       value="<?= $valTahun ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-bold text-emerald-900 focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <p class="text-[11px] text-gray-400 mt-1">Dipakai untuk pengelompokan tiap tahun.</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Kegiatan (Opsional)</label>
                <input type="date" id="input-tanggal" name="tanggal_kegiatan" value="<?= e($_POST['tanggal_kegiatan'] ?? '') ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <p class="text-[11px] text-gray-400 mt-1">Kosongkan jika hanya ingat tahunnya.</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori Kegiatan *</label>
                <select name="kategori" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedKategori as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= ($_POST['kategori'] ?? 'Kegiatan PAC') === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi / Ranting (Opsional)</label>
                <input type="text" name="lokasi" list="daftar-lokasi" value="<?= e($_POST['lokasi'] ?? '') ?>"
                       placeholder="Contoh: Desa Cimerak / Sekretariat PAC"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <datalist id="daftar-lokasi">
                    <option value="PAC GP Ansor Cimerak">
                    <?php foreach ($daftar_desa as $d): ?>
                        <option value="Ranting Desa <?= e($d['nama_desa']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Foto Kegiatan * (JPG/PNG/WEBP, Maks. 8MB — Auto Kompres)</label>
                <input type="file" id="input-gambar" name="gambar" required accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-gray-50">
                <p class="text-[11px] text-gray-400 mt-1">Foto besar dari HP otomatis diperkecil agar hemat ruang &amp; loading cepat.</p>
            </div>
        </div>

        <!-- Preview Foto -->
        <div id="preview-wrapper" class="hidden p-3 bg-gray-50 border border-gray-200 rounded-xl">
            <p class="text-xs font-semibold text-gray-600 mb-2">Pratinjau Foto:</p>
            <img id="preview-image" src="" alt="Pratinjau foto" class="max-h-60 w-auto rounded-lg border border-gray-200 object-contain">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Keterangan / Cerita Singkat (Opsional)</label>
            <textarea name="keterangan" rows="3" placeholder="Tuliskan cerita singkat momen atau tokoh yang hadir pada kegiatan ini..."
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"><?= e($_POST['keterangan'] ?? '') ?></textarea>
        </div>

        <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl">
            <label class="inline-flex items-start cursor-pointer gap-2.5">
                <input type="checkbox" name="tampil_slideshow" value="1" <?= $valSlide ? 'checked' : '' ?>
                       class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                <span class="text-sm text-gray-800">
                    <strong class="block text-emerald-950">Tampilkan di Slideshow Masa ke Masa (Halaman Beranda)</strong>
                    <span class="text-xs text-gray-600">Jika tidak dicentang, foto tetap tersimpan rapi di halaman Galeri Arsip per tahun.</span>
                </span>
            </label>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="index.php" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold px-6 py-2 rounded-lg shadow transition">
                Simpan ke Galeri
            </button>
        </div>
    </form>
</div>

<script>
    (function () {
        const tglInput = document.getElementById('input-tanggal');
        const tahunInput = document.getElementById('input-tahun');
        if (tglInput && tahunInput) {
            tglInput.addEventListener('change', function () {
                if (this.value && this.value.length >= 4) {
                    const y = parseInt(this.value.substring(0, 4), 10);
                    if (y >= <?= $minYear ?> && y <= <?= $maxYear ?>) {
                        tahunInput.value = y;
                    }
                }
            });
        }

        const fileInput = document.getElementById('input-gambar');
        const wrap = document.getElementById('preview-wrapper');
        const img = document.getElementById('preview-image');
        if (fileInput && wrap && img) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    wrap.classList.add('hidden');
                    img.src = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (ev) {
                    img.src = ev.target.result;
                    wrap.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>

<?php require_once '../../layouts/admin_footer.php'; ?>
