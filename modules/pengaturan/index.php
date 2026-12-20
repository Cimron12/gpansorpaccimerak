<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title = 'Penyimpanan & Backup Drive';
$settings   = $store->getSettings();
$error      = '';
$infoMsg    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $action = (string)($_POST['action'] ?? 'save_settings');

        if ($action === 'save_settings') {
            $driveEnabled = isset($_POST['drive_enabled']);
            $webappUrl    = trim((string)($_POST['drive_webapp_url'] ?? ''));
            $secretToken  = trim((string)($_POST['drive_secret_token'] ?? ''));
            $folderId     = trim((string)($_POST['drive_folder_id'] ?? ''));

            if ($webappUrl !== '' && stripos($webappUrl, 'https://script.google.com/') !== 0) {
                $error = 'URL Google Apps Script Web App harus diawali dengan https://script.google.com/';
            } elseif ($driveEnabled && ($webappUrl === '' || $secretToken === '')) {
                $error = 'Untuk mengaktifkan Backup Google Drive, URL Web App dan Token Rahasia wajib diisi.';
            } else {
                $ok = $store->saveSettings([
                    'compress_enabled'   => isset($_POST['compress_enabled']),
                    'compress_max_width' => (int)($_POST['compress_max_width'] ?? 1400),
                    'compress_quality'   => (int)($_POST['compress_quality'] ?? 82),
                    'drive_enabled'      => $driveEnabled,
                    'drive_webapp_url'   => $webappUrl,
                    'drive_secret_token' => $secretToken,
                    'drive_folder_id'    => $folderId,
                ]);

                if ($ok) {
                    set_flash('success', 'Pengaturan kompresi foto & backup Google Drive berhasil disimpan!');
                    redirect_to('modules/pengaturan/index.php');
                }
                $error = 'Gagal menyimpan pengaturan. Pastikan folder storage/db dapat ditulisi.';
            }
        } elseif ($action === 'test_drive') {
            $testRes = test_gdrive_connection($settings);
            if ($testRes['ok']) {
                $folderName = (string)($testRes['data']['folder_name'] ?? 'Backup-Ansor-Cimerak');
                set_flash('success', 'Koneksi Google Drive BERHASIL! Folder tujuan aktif: "' . $folderName . '".');
            } else {
                set_flash('error', 'Tes koneksi Google Drive gagal: ' . ($testRes['error'] ?? 'Tidak dapat terhubung.'));
            }
            redirect_to('modules/pengaturan/index.php');
        } elseif ($action === 'sync_pending') {
            if (empty($settings['drive_enabled']) || empty($settings['drive_webapp_url'])) {
                set_flash('warning', 'Aktifkan dan simpan konfigurasi Google Drive terlebih dahulu sebelum melakukan sinkronisasi.');
                redirect_to('modules/pengaturan/index.php');
            }

            $pending = $store->getUnsyncedMedia(10);
            $sukses  = 0;
            $gagal   = 0;
            $lastErr = '';

            foreach ($pending['items'] as $item) {
                $gambarVal = (string)$item['gambar'];
                if (is_remote_media_url($gambarVal)) {
                    $filePath = $gambarVal;
                } else {
                    $filePath = ($item['type'] === 'galeri')
                        ? __DIR__ . '/../../assets/uploads/galeri/' . basename($gambarVal)
                        : __DIR__ . '/../../assets/uploads/' . basename($gambarVal);

                    if (!is_file($filePath)) {
                        $gagal++;
                        $lastErr = 'File lokal ' . basename($gambarVal) . ' tidak ditemukan.';
                        continue;
                    }
                }

                $up = backup_image_to_gdrive($filePath, $gambarVal, $item['subfolder'], $settings);
                if ($up['ok'] && !empty($up['file_id'])) {
                    if ($item['type'] === 'galeri') {
                        $store->updateGaleriDriveInfo($item['id'], $up['file_id'], (string)$up['drive_url']);
                    } else {
                        $store->updatePublikasiDriveInfo($item['id'], $up['file_id'], (string)$up['drive_url']);
                    }
                    $sukses++;
                } else {
                    $gagal++;
                    $lastErr = (string)($up['error'] ?? 'Gagal unggah ke Drive');
                }
            }

            if ($sukses > 0 && $gagal === 0) {
                set_flash('success', $sukses . ' foto berhasil di-backup ke Google Drive!');
            } elseif ($sukses > 0) {
                set_flash('warning', $sukses . ' foto berhasil di-backup, ' . $gagal . ' gagal (' . $lastErr . ').');
            } elseif ($gagal > 0) {
                set_flash('error', 'Gagal mem-backup foto ke Google Drive: ' . $lastErr);
            } else {
                set_flash('info', 'Semua foto sudah ter-backup ke Google Drive.');
            }
            redirect_to('modules/pengaturan/index.php');
        }
    }
}

$uploadStats    = get_directory_stats(__DIR__ . '/../../assets/uploads');
$unsyncedInfo   = $store->getUnsyncedMedia(10);
$hasGd          = extension_loaded('gd');
$hasExif        = function_exists('exif_read_data');
$hasCurl        = function_exists('curl_init');
$isCloudDb      = ($supabase !== null && $supabase->isConfigured());
$rawToken       = $settings['drive_secret_token'] !== '' ? $settings['drive_secret_token'] : 'GANTI_DENGAN_TOKEN_RAHASIA_PAC';
$tokenPreview   = addcslashes($rawToken, "\\'\r\n");

$appsScriptCode = <<<JS
/**
 * Google Apps Script - Backup Foto Otomatis GP Ansor PAC Cimerak
 * 1. Buka https://script.google.com -> Proyek Baru -> tempel kode ini.
 * 2. Pastikan SECRET_TOKEN sama persis dengan Token Rahasia di website.
 * 3. Klik Deploy -> New deployment -> Web app:
 *    - Execute as: Me (akun Google Drive PAC)
 *    - Who has access: Anyone (Siapa saja)
 * 4. Salin URL Web App (.../exec) lalu tempel ke halaman Pengaturan Website.
 */
const SECRET_TOKEN = '{$tokenPreview}';
const DEFAULT_ROOT_FOLDER = 'Backup-Ansor-Cimerak';

function getOrCreateFolder(parent, name) {
  const it = parent.getFoldersByName(name);
  return it.hasNext() ? it.next() : parent.createFolder(name);
}

function resolveTargetFolder(folderId, subfolderPath) {
  let root;
  if (folderId && folderId.trim() !== '') {
    root = DriveApp.getFolderById(folderId.trim());
  } else {
    root = getOrCreateFolder(DriveApp.getRootFolder(), DEFAULT_ROOT_FOLDER);
  }
  if (!subfolderPath) return root;
  let current = root;
  subfolderPath.split('/').forEach(function (part) {
    const clean = part.trim();
    if (clean) current = getOrCreateFolder(current, clean);
  });
  return current;
}

function jsonOut(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  try {
    const body = JSON.parse(e.postData.contents || '{}');
    if (!body.token || body.token !== SECRET_TOKEN) {
      return jsonOut({ ok: false, error: 'Token rahasia tidak cocok.' });
    }

    if (body.action === 'ping') {
      const root = resolveTargetFolder(body.folder_id || '', '');
      return jsonOut({ ok: true, folder_name: root.getName(), folder_id: root.getId() });
    }

    if (body.action === 'upload') {
      const folder = resolveTargetFolder(body.folder_id || '', body.subfolder || '');
      const bytes = Utilities.base64Decode(body.data || '');
      const mime = body.mime_type || 'image/jpeg';
      const name = body.filename || ('ansor_' + Date.now() + '.jpg');
      const blob = Utilities.newBlob(bytes, mime, name);
      const file = folder.createFile(blob);
      file.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
      return jsonOut({
        ok: true,
        file_id: file.getId(),
        web_view_url: file.getUrl()
      });
    }

    return jsonOut({ ok: false, error: 'Aksi tidak dikenal.' });
  } catch (err) {
    return jsonOut({ ok: false, error: String(err) });
  }
}
JS;

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<!-- Ringkasan Ruang Penyimpanan & Kesiapan Server -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-emerald-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Mode Database &amp; Media</p>
        <p class="text-xl font-extrabold text-emerald-800 mt-1"><?= $isCloudDb ? 'Supabase Cloud' : e(format_bytes_human($uploadStats['bytes'])) ?></p>
        <p class="text-xs text-gray-400 mt-1">
            <?= $isCloudDb
                ? 'PostgreSQL + Storage Bucket "' . e($supabase->getBucket()) . '"'
                : number_format($uploadStats['files']) . ' file di <code>assets/uploads/</code>' ?>
        </p>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-teal-600">
        <p class="text-xs font-semibold text-gray-500 uppercase">Kesiapan Server PHP</p>
        <div class="flex flex-wrap gap-1.5 mt-2">
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $hasGd ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' ?>">
                GD Kompresi: <?= $hasGd ? 'Aktif' : 'Nonaktif' ?>
            </span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $hasExif ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' ?>">
                EXIF Rotasi: <?= $hasExif ? 'Aktif' : 'Opsional' ?>
            </span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $hasCurl ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' ?>">
                cURL Drive: <?= $hasCurl ? 'Aktif' : 'Nonaktif' ?>
            </span>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-amber-500">
        <p class="text-xs font-semibold text-gray-500 uppercase">Status Backup Google Drive</p>
        <p class="text-lg font-extrabold mt-1 <?= !empty($settings['drive_enabled']) ? 'text-emerald-700' : 'text-gray-500' ?>">
            <?= !empty($settings['drive_enabled']) ? 'Aktif Otomatis' : 'Belum Diaktifkan' ?>
        </p>
        <p class="text-xs text-gray-400 mt-1">
            <?= number_format($unsyncedInfo['total_pending']) ?> foto lokal belum ter-backup ke Drive
        </p>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-5">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Kolom Kiri (2 kolom): Formulir Pengaturan -->
    <div class="lg:col-span-2 space-y-6">
        <form method="POST" class="bg-white rounded-xl shadow-sm p-6 space-y-6">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_settings">

            <!-- Bagian 1: Kompresi Otomatis -->
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">1. Kompresi &amp; Resize Foto Otomatis (Hemat &gt;90% Ruang)</h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Setiap foto yang diunggah di Galeri maupun Publikasi otomatis diperkecil agar penyimpanan website super ringan dan loading halaman sangat cepat.
                        </p>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer mb-4">
                    <input type="checkbox" name="compress_enabled" value="1" <?= !empty($settings['compress_enabled']) ? 'checked' : '' ?>
                           class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    <span class="text-sm font-semibold text-gray-800">Aktifkan Kompresi &amp; Resize Otomatis saat Upload</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Sisi Terpanjang Maksimum (px)</label>
                        <input type="number" name="compress_max_width" min="600" max="2400" step="50"
                               value="<?= (int)$settings['compress_max_width'] ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                        <p class="text-[11px] text-gray-400 mt-1">Rekomendasi: <strong>1400 px</strong> (tetap tajam di layar lebar, ukuran file ~150–250 KB).</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Kualitas Gambar (55 – 95%)</label>
                        <input type="number" name="compress_quality" min="55" max="95"
                               value="<?= (int)$settings['compress_quality'] ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                        <p class="text-[11px] text-gray-400 mt-1">Rekomendasi: <strong>82%</strong> (seimbang antara ketajaman &amp; hemat memori).</p>
                    </div>
                </div>
            </div>

            <!-- Bagian 2: Backup Otomatis ke Google Drive -->
            <div class="pt-4 border-t border-gray-100">
                <div class="pb-3 border-b border-gray-100 mb-4">
                    <h2 class="text-base font-bold text-gray-900">2. Backup Otomatis ke Google Drive PAC (Opsional)</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Foto tetap tampil cepat dari server website, sekaligus otomatis diarsipkan ke folder Google Drive PAC setiap kali Admin mengunggah foto baru.
                    </p>
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer mb-4">
                    <input type="checkbox" name="drive_enabled" value="1" <?= !empty($settings['drive_enabled']) ? 'checked' : '' ?>
                           class="rounded border-gray-300 text-emerald-700 focus:ring-emerald-600">
                    <span class="text-sm font-semibold text-gray-800">Aktifkan Backup Otomatis ke Google Drive</span>
                </label>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">URL Google Apps Script Web App</label>
                        <input type="url" name="drive_webapp_url" value="<?= e($settings['drive_webapp_url']) ?>"
                               placeholder="https://script.google.com/macros/s/AKfycb.../exec"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Token Rahasia (Harus Sama dengan di Apps Script)</label>
                            <div class="flex gap-2">
                                <input type="text" id="input-token" name="drive_secret_token" value="<?= e($settings['drive_secret_token']) ?>"
                                       placeholder="Misal: ansor-cimerak-2026-aman"
                                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                                <button type="button" id="btn-gen-token"
                                        class="px-3 py-2 rounded-lg border border-gray-300 bg-gray-50 hover:bg-gray-100 text-xs font-semibold text-gray-700 whitespace-nowrap">
                                    Acak
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Folder ID Google Drive (Opsional)</label>
                            <input type="text" name="drive_folder_id" value="<?= e($settings['drive_folder_id']) ?>"
                                   placeholder="Kosongkan untuk auto-buat folder Backup-Ansor-Cimerak"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-gray-100">
                <span class="text-xs text-gray-400">
                    <?= !empty($settings['updated_at']) ? 'Terakhir diperbarui: ' . e($settings['updated_at']) : 'Menggunakan setelan bawaan.' ?>
                </span>
                <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-bold px-6 py-2.5 rounded-lg shadow transition">
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        <!-- Aksi Tes Koneksi & Sinkronisasi Foto Lama -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-emerald-100">
            <h3 class="text-sm font-bold text-gray-900 mb-1">Uji Koneksi &amp; Backup Foto Lama ke Google Drive</h3>
            <p class="text-xs text-gray-500 mb-4">
                Simpan pengaturan di atas terlebih dahulu sebelum menekan Tes Koneksi atau Backup Foto Lama.
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="test_drive">
                    <button type="submit" <?= empty($settings['drive_webapp_url']) ? 'disabled' : '' ?>
                            class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition <?= empty($settings['drive_webapp_url']) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-sm' ?>">
                        Tes Koneksi Google Drive
                    </button>
                </form>

                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="sync_pending">
                    <button type="submit" <?= (empty($settings['drive_enabled']) || $unsyncedInfo['total_pending'] === 0) ? 'disabled' : '' ?>
                            class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition <?= (empty($settings['drive_enabled']) || $unsyncedInfo['total_pending'] === 0) ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-amber-400 hover:bg-amber-500 text-emerald-950 shadow-sm' ?>">
                        Backup Foto Lama ke Drive (<?= min(10, $unsyncedInfo['total_pending']) ?> dari <?= $unsyncedInfo['total_pending'] ?>)
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Panduan + Kode Google Apps Script Siap Salin -->
    <div class="bg-emerald-950 text-emerald-50 rounded-xl shadow-sm p-5 flex flex-col">
        <span class="inline-block self-start text-[11px] font-extrabold uppercase tracking-wider bg-amber-400 text-emerald-950 px-2.5 py-0.5 rounded-full mb-2">
            Panduan Integrasi Gratis
        </span>
        <h3 class="text-base font-bold text-white">Pasang Jembatan Google Drive (4 Langkah)</h3>
        <ol class="text-xs text-emerald-200 space-y-2 mt-3 list-decimal list-inside leading-relaxed">
            <li>Masuk ke akun Google Drive PAC Cimerak, lalu buka <strong class="text-amber-300">script.google.com</strong> &rarr; klik <strong>New project</strong>.</li>
            <li>Hapus isi lama, lalu tempel <strong>Kode Apps Script</strong> di bawah (pastikan <code>SECRET_TOKEN</code> sama dengan Token Rahasia di sebelah kiri).</li>
            <li>Klik <strong>Deploy &rarr; New deployment &rarr; Web app</strong>. Pilih <em>Execute as: Me</em> dan <em>Who has access: Anyone</em>, lalu klik <strong>Deploy</strong> &amp; izinkan akses Drive.</li>
            <li>Salin <strong>Web app URL</strong> (akhiran <code>/exec</code>), tempel di formulir kiri, klik <strong>Simpan</strong>, lalu tekan <strong>Tes Koneksi</strong>.</li>
        </ol>

        <div class="mt-4 flex items-center justify-between">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-300">Kode Google Apps Script (Code.gs)</span>
            <button type="button" id="btn-copy-gas"
                    class="px-3 py-1 rounded-lg bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs font-extrabold transition">
                Salin Kode
            </button>
        </div>
        <textarea id="gas-code-box" readonly rows="16"
                  class="mt-2 w-full bg-black/40 border border-emerald-800 rounded-lg p-3 text-[11px] font-mono text-emerald-100 focus:outline-none"><?= e($appsScriptCode) ?></textarea>
        <p class="text-[11px] text-emerald-300/80 mt-2">
            Struktur folder di Drive akan otomatis rapi: <code>Backup-Ansor-Cimerak/galeri/2025/</code> dan <code>Backup-Ansor-Cimerak/publikasi/</code>.
        </p>
    </div>
</div>

<script>
    (function () {
        const genBtn = document.getElementById('btn-gen-token');
        const tokenInput = document.getElementById('input-token');
        if (genBtn && tokenInput) {
            genBtn.addEventListener('click', function () {
                const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
                let out = 'ansor_';
                for (let i = 0; i < 20; i++) {
                    out += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                tokenInput.value = out;
            });
        }

        const copyBtn = document.getElementById('btn-copy-gas');
        const codeBox = document.getElementById('gas-code-box');
        if (copyBtn && codeBox) {
            copyBtn.addEventListener('click', function () {
                const text = codeBox.value;
                const done = () => {
                    const prev = copyBtn.textContent;
                    copyBtn.textContent = 'Tersalin!';
                    setTimeout(() => { copyBtn.textContent = prev; }, 2000);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(() => {});
                } else {
                    codeBox.select();
                    document.execCommand('copy');
                    done();
                }
            });
        }
    })();
</script>

<?php require_once '../../layouts/admin_footer.php'; ?>
