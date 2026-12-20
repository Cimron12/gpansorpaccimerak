<?php
require_once '../../config/koneksi.php';
require_role('pac');

$page_title = 'Akun Admin Ranting';

// Proses Reset Password Ranting atau Ganti Password PAC (PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect_to('modules/users/index.php');
    }

    if (isset($_POST['reset_id'])) {
        $reset_id      = (int)$_POST['reset_id'];
        $password_baru = trim((string)($_POST['password_baru'] ?? ''));

        if ($reset_id <= 0) {
            set_flash('error', 'Akun ranting tidak valid.');
        } elseif (strlen($password_baru) < 8) {
            set_flash('error', 'Password baru minimal 8 karakter.');
        } else {
            $hash = password_hash($password_baru, PASSWORD_DEFAULT);
            if ($store->updateUserPassword($reset_id, $hash, 'ranting')) {
                set_flash('success', 'Password akun ranting berhasil diperbarui!');
            } else {
                set_flash('error', 'Akun ranting tidak ditemukan atau gagal memperbarui password.');
            }
        }
        redirect_to('modules/users/index.php');
    }

    if (isset($_POST['ganti_password_pac'])) {
        $pass_lama = (string)($_POST['password_lama'] ?? '');
        $pass_baru = trim((string)($_POST['password_baru_pac'] ?? ''));
        $pacUser   = $store->findUserById((int)$_SESSION['id_user'], 'pac');

        if (!$pacUser || !password_verify($pass_lama, (string)$pacUser['password'])) {
            set_flash('error', 'Password lama akun PAC tidak sesuai.');
        } elseif (strlen($pass_baru) < 8) {
            set_flash('error', 'Password baru akun PAC minimal 8 karakter.');
        } else {
            $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
            if ($store->updateUserPassword((int)$_SESSION['id_user'], $hash, 'pac')) {
                set_flash('success', 'Password akun Admin PAC berhasil diperbarui!');
            } else {
                set_flash('error', 'Gagal memperbarui password akun Admin PAC.');
            }
        }
        redirect_to('modules/users/index.php');
    }
}

$users_list = $store->getRantingUsersWithStats();

require_once '../../layouts/admin_header.php';
require_once '../../layouts/admin_sidebar.php';
?>

<div class="bg-white rounded-xl shadow-sm p-5 mb-6">
    <div class="mb-5">
        <h2 class="text-base font-bold text-gray-800">Daftar Akun Admin Ranting (<?= count($users_list) ?> Ranting)</h2>
        <p class="text-xs text-gray-500 mt-1">
            Klik <strong>Masuk ke Akun</strong> untuk otomatis masuk sebagai Admin Ranting (menambah, mengubah, dan menghapus data kader ranting tersebut), atau gunakan kolom kanan untuk mereset password.
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-xs">
                    <th class="py-3 px-4">No</th>
                    <th class="py-3 px-4">Ranting / Desa</th>
                    <th class="py-3 px-4">Username</th>
                    <th class="py-3 px-4">Nama Admin</th>
                    <th class="py-3 px-4 text-center">Kader</th>
                    <th class="py-3 px-4 text-center">Akses Cepat</th>
                    <th class="py-3 px-4">Reset Password</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (!empty($users_list)): ?>
                    <?php $no = 1; foreach ($users_list as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4"><?= $no++ ?></td>
                            <td class="py-3 px-4 font-semibold text-emerald-800"><?= e($row['nama_desa']) ?></td>
                            <td class="py-3 px-4 font-mono text-gray-700"><?= e($row['username']) ?></td>
                            <td class="py-3 px-4"><?= e($row['nama_lengkap']) ?></td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800">
                                    <?= number_format((int)$row['total_kader']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <?php if (!empty($row['id_desa'])): ?>
                                    <form method="POST" action="masuk_ranting.php" class="inline-block">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_user" value="<?= (int)$row['id_user'] ?>">
                                        <input type="hidden" name="redirect" value="kader">
                                        <button type="submit"
                                                class="bg-amber-400 hover:bg-amber-500 text-emerald-950 text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm">
                                            Masuk ke Akun &rarr;
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400 italic">Desa belum diatur</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4">
                                <form method="POST" class="flex items-center gap-2"
                                      data-confirm="<?= e('Ubah password untuk akun ' . $row['username'] . '?') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="reset_id" value="<?= (int)$row['id_user'] ?>">
                                    <input type="password" name="password_baru" required minlength="8" autocomplete="new-password"
                                           placeholder="Min. 8 karakter..."
                                           class="px-2.5 py-1 border border-gray-300 rounded text-xs focus:ring-2 focus:ring-emerald-600 focus:outline-none w-36">
                                    <button type="submit"
                                            class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold px-3 py-1 rounded transition">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-gray-400">Belum ada akun Admin Ranting yang terdaftar.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Ganti Password Akun PAC -->
<div class="bg-white rounded-xl shadow-sm p-5 max-w-xl">
    <h3 class="text-base font-bold text-gray-800 mb-1">Ganti Password Akun Admin PAC</h3>
    <p class="text-xs text-gray-500 mb-4">Disarankan segera mengganti password bawaan demi keamanan sistem.</p>
    <form method="POST" class="space-y-3" data-confirm="Yakin ingin mengganti password akun Admin PAC?">
        <?= csrf_field() ?>
        <input type="hidden" name="ganti_password_pac" value="1">
        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Password Lama</label>
            <input type="password" name="password_lama" required autocomplete="current-password"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Password Baru (Min. 8 karakter)</label>
            <input type="password" name="password_baru_pac" required minlength="8" autocomplete="new-password"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-600 focus:outline-none">
        </div>
        <button type="submit" class="bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            Simpan Password PAC
        </button>
    </form>
</div>

<?php require_once '../../layouts/admin_footer.php'; ?>
