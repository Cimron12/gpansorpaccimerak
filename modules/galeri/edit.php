<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title      = 'Edit Foto Kegiatan';
$allowedKategori = [
    'Kegiatan PAC',
    'Kaderisasi',
    'Banser',
    'MDS Rijalul Ansor',
    'Sosial & Keagamaan',
    'Kegiatan Ranting',
];

$id_galeri = (int)($_GET['id'] ?? 0);
if ($id_galeri <= 0) {
    redirect_to('modules/galeri/index.php');
}

$galeri = $store->findGaleriById($id_galeri);
if (!$galeri) {
    set_flash('error', 'Data foto galeri tidak ditemukan.');
    redirect_to('modules/galeri/index.php');
}

$daftar_desa = $store->getAllDesa();
$maxYear     = (int)date('Y') + 1;
$minYear     = 1934;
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
        } else {
            $settings    = $store->getSettings();
            $uploadDir   = __DIR__ . '/../../assets/uploads/galeri';
            $oldGambar   = (string)($galeri['gambar'] ?? '');
            $newGambar   = null;
            $finalGambar = $oldGambar;
            $uploadRes   = null;
            $driveRes    = ['skipped' => true, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => null];

            if (!empty($_FILES['gambar']['name'])) {
                $uploadRes = handle_image_upload($_FILES['gambar'], $uploadDir, 8388608, 'galeri_', $settings);
                if ($uploadRes['error'] !== null) {
                    $error = $uploadRes['error'];
                } elseif (!empty($uploadRes['filename'])) {
                    $newGambar   = $uploadRes['filename'];
                    $finalGambar = $newGambar;
                    $driveRes    = backup_image_to_gdrive((string)$uploadRes['path'], $newGambar, 'galeri/' . $tahun, $settings);
                }
            }

            if ($error === '') {
                $updatePayload = [
                    'judul'            => $judul,
                    'tahun'            => $tahun,
                    'tanggal_kegiatan' => $tanggal_kegiatan,
                    'lokasi'           => $lokasi,
                    'kategori'         => $kategori,
                    'keterangan'       => $keterangan,
                    'gambar'           => $finalGambar,
                    'tampil_slideshow' => $tampil_slideshow,
                ];
                if ($newGambar !== null) {
                    $updatePayload['drive_file_id'] = !empty($driveRes['ok']) ? $driveRes['file_id'] : null;
                    $updatePayload['drive_url']     = !empty($driveRes['ok']) ? $driveRes['drive_url'] : null;
                }

                $ok = $store->updateGaleri($id_galeri, $updatePayload);

                if ($ok) {
                    if ($oldGambar !== '' && $oldGambar !== $finalGambar) {
                        $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldGambar);
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    $msg = 'Data foto galeri berhasil diperbarui!';
                    if ($uploadRes && !empty($uploadRes['compressed']) && $uploadRes['orig_bytes'] > $uploadRes['final_bytes']) {
                        $msg .= ' Foto baru dikompresi (' . format_bytes_human($uploadRes['orig_bytes']) . ' → ' . format_bytes_human($uploadRes['final_bytes']) . ').';
                    }
                    if (!empty($driveRes['ok'])) {
                        $msg .= ' Backup Google Drive berhasil.';
                    }
                    set_flash('success', $msg);
                    redirect_to('modules/galeri/index.php');
                }

                if ($newGambar !== null) {
                    $newPath = $uploadDir . DIRECTORY_SEPARATOR . basename($newGambar);
                    if (is_file($newPath)) {
                        @unlink($newPath);
                    }
                }

                $error = 'Gagal memperbarui data foto galeri. Silakan coba lagi.';
            }
        }
    }
}

$curJudul = $_POST['judul'] ?? ($galeri['judul'] ?? '');
$curTahun = isset($_POST['tahun']) ? (int)$_POST['tahun'] : (int)($galeri['tahun'] ?? date('Y'));
$curTgl   = $_POST['tanggal_kegiatan'] ?? ($galeri['tanggal_kegiatan'] ?? '');
$curKat   = $_POST['kategori'] ?? ($galeri['kategori'] ?? 'Kegiatan PAC');
$curLok   = $_POST['lokasi'] ?? ($galeri['lokasi'] ?? '');
$curKet   = $_POST['keterangan'] ?? ($galeri['keterangan'] ?? '');
$curSlide = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['tampil_slideshow'])
    : !empty($galeri['tampil_slideshow']);

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="max-w-3xl bg-white rounded-xl shadow-sm p-6">
    <?php if ($error !== ''): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-5">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-5">
        <?= csrf_field() ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul / Nama Kegiatan *</label>
            <input type="text" name="judul" required value="<?= e($curJudul) ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tahun Kegiatan *</label>
                <input type="number" id="input-tahun" name="tahun" required min="<?= $minYear ?>" max="<?= $maxYear ?>"
                       value="<?= $curTahun ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-bold text-emerald-900 focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Kegiatan (Opsional)</label>
                <input type="date" id="input-tanggal" name="tanggal_kegiatan" value="<?= e($curTgl) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori Kegiatan *</label>
                <select name="kategori" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedKategori as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $curKat === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi / Ranting (Opsional)</label>
                <input type="text" name="lokasi" list="daftar-lokasi" value="<?= e($curLok) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                <datalist id="daftar-lokasi">
                    <option value="PAC GP Ansor Cimerak">
                    <?php foreach ($daftar_desa as $d): ?>
                        <option value="Ranting Desa <?= e($d['nama_desa']) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Ganti Foto (Opsional, Maks. 8MB — Auto Kompres)</label>
                <input type="file" id="input-gambar" name="gambar" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-gray-50">
            </div>
        </div>

        <?php if (!empty($galeri['gambar'])): ?>
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-xl flex flex-col sm:flex-row items-start sm:items-center gap-4">
                <img id="preview-image" src="<?= e($base_url) ?>/assets/uploads/galeri/<?= e(basename($galeri['gambar'])) ?>"
                     alt="Foto saat ini" class="w-36 h-24 object-cover rounded-lg border border-gray-200">
                <div class="text-xs text-gray-600">
                    <p class="font-semibold text-gray-800" id="preview-label">Foto saat ini</p>
                    <p class="mt-1 text-gray-500">Biarkan kolom unggah kosong jika tidak ingin mengganti foto.</p>
                </div>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Keterangan / Cerita Singkat (Opsional)</label>
            <textarea name="keterangan" rows="3"
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"><?= e($curKet) ?></textarea>
        </div>

        <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl">
            <label class="inline-flex items-start cursor-pointer gap-2.5">
                <input type="checkbox" name="tampil_slideshow" value="1" <?= $curSlide ? 'checked' : '' ?>
                       class="mt-0.5 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                <span class="text-sm text-gray-800">
                    <strong class="block text-emerald-950">Tampilkan di Slideshow Masa ke Masa (Halaman Beranda)</strong>
                    <span class="text-xs text-gray-600">Jika tidak dicentang, foto tetap tampil di halaman Galeri Arsip per tahun.</span>
                </span>
            </label>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="index.php" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-6 py-2 rounded-lg shadow transition">
                Simpan Perubahan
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
        const img = document.getElementById('preview-image');
        const label = document.getElementById('preview-label');
        if (fileInput && img) {
            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = function (ev) {
                    img.src = ev.target.result;
                    if (label) label.textContent = 'Pratinjau foto baru (belum disimpan)';
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>

<?php require_once '../../layouts/admin_footer.php'; ?>
