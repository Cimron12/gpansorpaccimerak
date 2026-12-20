<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title      = 'Tulis Publikasi Baru';
$allowedKategori = ['Kegiatan', 'Pengumuman', 'Opini'];
$error           = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $judul      = trim((string)($_POST['judul'] ?? ''));
        $kategori   = (string)($_POST['kategori'] ?? 'Kegiatan');
        $isi_berita = trim((string)($_POST['isi_berita'] ?? ''));
        $penulis_id = (int)$_SESSION['id_user'];

        $slug_dasar = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $judul), '-'));
        if ($slug_dasar === '') {
            $slug_dasar = 'publikasi';
        }
        $slug = $slug_dasar . '-' . time() . '-' . bin2hex(random_bytes(2));

        if ($judul === '' || $isi_berita === '') {
            $error = 'Judul dan isi berita wajib diisi.';
        } elseif (!in_array($kategori, $allowedKategori, true)) {
            $error = 'Kategori publikasi tidak valid.';
        } else {
            $settings    = $store->getSettings();
            $uploadDir   = __DIR__ . '/../../assets/uploads';
            $uploadRes   = handle_image_upload($_FILES['gambar'] ?? [], $uploadDir, 6291456, 'berita_', $settings);
            $nama_gambar = $uploadRes['filename'];

            if ($uploadRes['error'] !== null) {
                $error = $uploadRes['error'];
            } else {
                $driveRes = ['skipped' => true, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => null];
                if ($nama_gambar !== null && !empty($uploadRes['path'])) {
                    $driveRes = backup_image_to_gdrive((string)$uploadRes['path'], $nama_gambar, 'publikasi', $settings);
                }

                $saveRes = $store->insertPublikasi([
                    'judul'         => $judul,
                    'slug'          => $slug,
                    'isi_berita'    => $isi_berita,
                    'gambar'        => $nama_gambar,
                    'drive_file_id' => !empty($driveRes['ok']) ? $driveRes['file_id'] : null,
                    'drive_url'     => !empty($driveRes['ok']) ? $driveRes['drive_url'] : null,
                    'kategori'      => $kategori,
                    'penulis_id'    => $penulis_id,
                ]);

                if (!empty($saveRes['ok'])) {
                    $msg = 'Publikasi baru berhasil diterbitkan!';
                    if (!empty($uploadRes['compressed']) && $uploadRes['orig_bytes'] > $uploadRes['final_bytes']) {
                        $msg .= ' Foto dikompresi otomatis (' . format_bytes_human($uploadRes['orig_bytes']) . ' → ' . format_bytes_human($uploadRes['final_bytes']) . ').';
                    }
                    if (!empty($driveRes['ok'])) {
                        $msg .= ' Backup Google Drive berhasil.';
                    }
                    set_flash('success', $msg);
                    redirect_to('modules/publikasi/index.php');
                }

                // Hapus file yang terlanjur diunggah jika penyimpanan gagal
                if ($nama_gambar !== null) {
                    $uploadedFile = $uploadDir . DIRECTORY_SEPARATOR . basename($nama_gambar);
                    if (is_file($uploadedFile)) {
                        @unlink($uploadedFile);
                    }
                }

                $error = 'Gagal menyimpan publikasi. Silakan coba lagi.';
            }
        }
    }
}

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
            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Publikasi *</label>
            <input type="text" name="judul" required value="<?= e($_POST['judul'] ?? '') ?>"
                   placeholder="Contoh: PKD Angkatan IV PAC GP Ansor Cimerak Sukses Digelar"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori</label>
                <select name="kategori" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedKategori as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= ($_POST['kategori'] ?? 'Kegiatan') === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Foto Dokumentasi (Maks. 6MB — Auto Kompres)</label>
                <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-gray-50">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Isi Berita / Artikel *</label>
            <textarea name="isi_berita" rows="8" required placeholder="Tuliskan isi berita atau pengumuman di sini..."
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"><?= e($_POST['isi_berita'] ?? '') ?></textarea>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="index.php" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold px-6 py-2 rounded-lg shadow transition">
                Terbitkan Publikasi
            </button>
        </div>
    </form>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
