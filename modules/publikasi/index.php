<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title = 'Kelola Publikasi';

$per_page = 15;
$page     = max(1, (int)($_GET['page'] ?? 1));

$pubData        = $store->getPublikasiList($page, $per_page);
$publikasi_list = $pubData['rows'];
$total_rows     = $pubData['total'];
$page           = $pubData['page'];
$total_pages    = $pubData['total_pages'];
$offset         = $pubData['offset'];

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="bg-white rounded-xl shadow-sm p-5">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5">
        <div>
            <h2 class="text-base font-bold text-gray-800">Daftar Artikel &amp; Kegiatan</h2>
            <p class="text-xs text-gray-500 mt-0.5">Total <?= number_format($total_rows) ?> publikasi terbit.</p>
        </div>
        <a href="tambah.php" class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition">
            + Tulis Publikasi Baru
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">Thumbnail</th>
                    <th class="py-3 px-4">Judul &amp; Kategori</th>
                    <th class="py-3 px-4">Penulis</th>
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!empty($publikasi_list)): ?>
                    <?php $no = $offset + 1; foreach ($publikasi_list as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4"><?= $no++ ?></td>
                            <td class="py-3 px-4">
                                <?php if (!empty($row['gambar'])): ?>
                                    <img src="<?= e($base_url) ?>/assets/uploads/<?= e(basename($row['gambar'])) ?>" alt="Thumb" class="w-16 h-12 object-cover rounded border">
                                <?php else: ?>
                                    <span class="text-xs text-gray-400 italic">Tanpa foto</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-900"><?= e($row['judul']) ?></div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                    <?= e($row['kategori']) ?>
                                </span>
                                <?php if (!empty($row['drive_file_id'])): ?>
                                    <a href="<?= e(!empty($row['drive_url']) ? $row['drive_url'] : 'https://drive.google.com/file/d/' . urlencode($row['drive_file_id']) . '/view') ?>"
                                       target="_blank" rel="noopener noreferrer"
                                       class="inline-block mt-1 ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 hover:bg-blue-200 transition">
                                        Drive &#10003;
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-gray-600"><?= e($row['penulis'] ?? '-') ?></td>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-600">
                                <?= date('d M Y', strtotime($row['tanggal_publish'])) ?>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="<?= e($base_url) ?>/berita.php?slug=<?= urlencode($row['slug']) ?>" target="_blank" rel="noopener noreferrer" class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                    Lihat
                                </a>
                                <a href="edit.php?id=<?= (int)$row['id_berita'] ?>" class="inline-block bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition ml-1">
                                    Edit
                                </a>
                                <form method="POST" action="hapus.php" class="inline-block ml-1"
                                      data-confirm="<?= e('Yakin ingin menghapus publikasi "' . $row['judul'] . '"?') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id_berita'] ?>">
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-2.5 py-1 rounded transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-400">Belum ada publikasi.</td>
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
                    <a href="index.php?page=<?= $page - 1 ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">&larr; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="index.php?page=<?= $page + 1 ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-50 text-xs font-medium">Berikutnya &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
