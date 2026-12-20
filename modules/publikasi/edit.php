<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title      = 'Edit Publikasi';
$allowedKategori = ['Kegiatan', 'Pengumuman', 'Opini'];

$id_berita = (int)($_GET['id'] ?? 0);
if ($id_berita <= 0) {
    redirect_to('modules/publikasi/index.php');
}

$berita = $store->findPublikasiById($id_berita);
if (!$berita) {
    set_flash('error', 'Publikasi tidak ditemukan.');
    redirect_to('modules/publikasi/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $judul      = trim((string)($_POST['judul'] ?? ''));
        $kategori   = (string)($_POST['kategori'] ?? 'Kegiatan');
        $isi_berita = trim((string)($_POST['isi_berita'] ?? ''));
        $hapus_foto = isset($_POST['hapus_gambar']);

        if ($judul === '' || $isi_berita === '') {
            $error = 'Judul dan isi berita wajib diisi.';
        } elseif (!in_array($kategori, $allowedKategori, true)) {
            $error = 'Kategori publikasi tidak valid.';
        } else {
            $settings    = $store->getSettings();
            $uploadDir   = __DIR__ . '/../../assets/uploads';
            $oldGambar   = $berita['gambar'] ?? null;
            $newGambar   = null;
            $finalGambar = $hapus_foto ? null : $oldGambar;
            $uploadRes   = null;
            $driveRes    = ['skipped' => true, 'ok' => false, 'file_id' => null, 'drive_url' => null, 'error' => null];

            if (!empty($_FILES['gambar']['name'])) {
                $uploadRes = handle_image_upload($_FILES['gambar'], $uploadDir, 6291456, 'berita_', $settings);
                if ($uploadRes['error'] !== null) {
                    $error = $uploadRes['error'];
                } else {
                    $newGambar   = $uploadRes['filename'];
                    $finalGambar = $newGambar;
                    if ($newGambar !== null && !empty($uploadRes['path'])) {
                        $driveRes = backup_image_to_gdrive((string)$uploadRes['path'], $newGambar, 'publikasi', $settings);
                    }
                }
            }

            if ($error === '') {
                $updatePayload = [
                    'judul'      => $judul,
                    'isi_berita' => $isi_berita,
                    'gambar'     => $finalGambar,
                    'kategori'   => $kategori,
                ];
                if ($newGambar !== null) {
                    $updatePayload['drive_file_id'] = !empty($driveRes['ok']) ? $driveRes['file_id'] : null;
                    $updatePayload['drive_url']     = !empty($driveRes['ok']) ? $driveRes['drive_url'] : null;
                } elseif ($hapus_foto) {
                    $updatePayload['drive_file_id'] = null;
                    $updatePayload['drive_url']     = null;
                }

                $ok = $store->updatePublikasi($id_berita, $updatePayload);

                if ($ok) {
                    if (!empty($oldGambar) && $oldGambar !== $finalGambar) {
                        $oldPath = $uploadDir . DIRECTORY_SEPARATOR . basename($oldGambar);
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    $msg = 'Publikasi berhasil diperbarui!';
                    if ($uploadRes && !empty($uploadRes['compressed']) && $uploadRes['orig_bytes'] > $uploadRes['final_bytes']) {
                        $msg .= ' Foto dikompresi (' . format_bytes_human($uploadRes['orig_bytes']) . ' → ' . format_bytes_human($uploadRes['final_bytes']) . ').';
                    }
                    if (!empty($driveRes['ok'])) {
                        $msg .= ' Backup Google Drive berhasil.';
                    }
                    set_flash('success', $msg);
                    redirect_to('modules/publikasi/index.php');
                }

                if ($newGambar !== null) {
                    $newPath = $uploadDir . DIRECTORY_SEPARATOR . basename($newGambar);
                    if (is_file($newPath)) {
                        @unlink($newPath);
                    }
                }

                $error = 'Gagal memperbarui publikasi. Silakan coba lagi.';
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
            <input type="text" name="judul" required value="<?= e($_POST['judul'] ?? $berita['judul']) ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori</label>
                <?php $curKat = $_POST['kategori'] ?? $berita['kategori']; ?>
                <select name="kategori" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    <?php foreach ($allowedKategori as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $curKat === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Ganti Foto Dokumentasi (Opsional, Maks. 6MB — Auto Kompres)</label>
                <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-sm bg-gray-50">
            </div>
        </div>

        <?php if (!empty($berita['gambar'])): ?>
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg flex items-center gap-4">
                <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($berita['gambar'])) ?>" alt="Foto saat ini" class="w-24 h-16 object-cover rounded border">
                <div class="text-xs text-gray-600">
                    <p class="font-semibold text-gray-800">Foto saat ini</p>
                    <label class="inline-flex items-center mt-1.5 cursor-pointer">
                        <input type="checkbox" name="hapus_gambar" value="1" class="mr-1.5 rounded border-gray-300 text-red-600">
                        <span>Hapus foto dokumentasi ini</span>
                    </label>
                </div>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Isi Berita / Artikel *</label>
            <textarea name="isi_berita" rows="8" required
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none"><?= e($_POST['isi_berita'] ?? $berita['isi_berita']) ?></textarea>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <a href="index.php" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-6 py-2 rounded-lg shadow transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
