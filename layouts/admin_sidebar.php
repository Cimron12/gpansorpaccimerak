<?php
$current_script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$is_active = static function (string $suffix) use ($current_script): string {
    return substr($current_script, -strlen($suffix)) === $suffix
        ? 'bg-emerald-800 text-amber-300 font-semibold'
        : 'hover:bg-emerald-800 font-medium';
};

$flash = get_flash();
$flashStyles = [
    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
    'error'   => 'bg-red-50 border-red-200 text-red-700',
    'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
    'info'    => 'bg-blue-50 border-blue-200 text-blue-800',
];
?>
        <!-- Sidebar -->
        <aside class="w-full md:w-64 bg-emerald-900 text-white flex-shrink-0 flex flex-col">
            <div class="p-5 border-b border-emerald-800">
                <div class="flex items-center space-x-3">
                    <img src="<?= e(get_logo_url()) ?>" alt="Logo GP Ansor" class="h-10 w-auto object-contain">
                    <div>
                        <span class="font-extrabold text-lg tracking-wide block leading-tight">GP ANSOR</span>
                        <span class="text-xs text-emerald-300 block">PAC Cimerak</span>
                    </div>
                </div>
                <span class="inline-block mt-3 text-xs bg-amber-400 text-emerald-950 font-bold px-2.5 py-0.5 rounded-full uppercase">
                    <?= $role === 'pac' ? 'Admin PAC' : 'Ranting ' . e($nama_desa) ?>
                </span>
                <?php if (is_impersonating()): ?>
                    <span class="block mt-1.5 text-[11px] text-amber-200">
                        Diakses oleh Admin PAC
                    </span>
                <?php endif; ?>
            </div>

            <nav class="flex-1 p-4 space-y-1.5 text-sm">
                <a href="<?= e($base_url) ?>/dashboard.php" class="block px-4 py-2.5 rounded-lg transition <?= $is_active('/dashboard.php') ?>">
                    Dashboard
                </a>
                <a href="<?= e($base_url) ?>/modules/kader/index.php" class="block px-4 py-2.5 rounded-lg transition <?= $is_active('/modules/kader/index.php') ?>">
                    Data Kader
                </a>
                <a href="<?= e($base_url) ?>/modules/banser/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/banser/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                    Data Banser
                </a>
                <a href="<?= e($base_url) ?>/modules/kaderisasi/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/kaderisasi/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                    Data Kaderisasi
                </a>
                <a href="<?= e($base_url) ?>/modules/kader/tambah.php" class="block px-4 py-2.5 rounded-lg transition <?= $is_active('/modules/kader/tambah.php') ?>">
                    + Input Kader Baru
                </a>

                <?php if ($role === 'pac'): ?>
                    <div class="pt-3 mt-3 border-t border-emerald-800">
                        <p class="px-4 text-xs font-semibold text-emerald-400 uppercase tracking-wider mb-1">Khusus PAC</p>
                        <a href="<?= e($base_url) ?>/modules/galeri/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/galeri/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                            Galeri Masa ke Masa
                        </a>
                        <a href="<?= e($base_url) ?>/modules/publikasi/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/publikasi/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                            Kelola Publikasi
                        </a>
                        <a href="<?= e($base_url) ?>/modules/users/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/users/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                            Akun Admin Ranting
                        </a>
                        <a href="<?= e($base_url) ?>/modules/pengaturan/index.php" class="block px-4 py-2.5 rounded-lg transition <?= strpos($current_script, '/modules/pengaturan/') !== false ? 'bg-emerald-800 text-amber-300 font-semibold' : 'hover:bg-emerald-800 font-medium' ?>">
                            Penyimpanan &amp; Drive
                        </a>
                    </div>
                <?php endif; ?>
            </nav>

            <div class="p-4 border-t border-emerald-800 space-y-2 text-sm">
                <?php if (is_impersonating()): ?>
                    <form method="POST" action="<?= e($base_url) ?>/auth/kembali_pac.php">
                        <?= csrf_field() ?>
                        <button type="submit" class="w-full text-center py-2 rounded-lg bg-amber-400 hover:bg-amber-500 text-emerald-950 font-bold transition shadow">
                            &larr; Kembali ke Akun PAC
                        </button>
                    </form>
                <?php endif; ?>

                <a href="<?= e($base_url) ?>/index.php" target="_blank" rel="noopener noreferrer" class="block text-center py-2 rounded-lg bg-emerald-800 hover:bg-emerald-700 text-emerald-100 transition">
                    Lihat Web Publik
                </a>

                <form method="POST" action="<?= e($base_url) ?>/auth/logout.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="w-full text-center py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Wrapper Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <?php if (is_impersonating()): ?>
                <div class="bg-amber-400 text-emerald-950 px-6 py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm shadow-sm">
                    <div>
                        <strong>Mode Akses Ranting:</strong>
                        Admin PAC (<?= e($_SESSION['impersonator']['nama_lengkap'] ?? 'PAC') ?>) sedang masuk sebagai
                        <strong>Ranting <?= e($nama_desa) ?></strong> (<code><?= e($_SESSION['username'] ?? '') ?></code>).
                    </div>
                    <form method="POST" action="<?= e($base_url) ?>/auth/kembali_pac.php" class="flex-shrink-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="bg-emerald-900 hover:bg-emerald-950 text-white text-xs font-bold px-3.5 py-1.5 rounded-lg transition">
                            Kembali ke Akun PAC
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <header class="bg-white shadow-sm px-6 py-4 flex justify-between items-center">
                <h1 class="text-lg font-bold text-gray-800"><?= isset($page_title) ? e($page_title) : 'Dashboard' ?></h1>
                <div class="text-sm text-gray-600">
                    Login sebagai: <strong class="text-emerald-800"><?= e($nama_user) ?></strong>
                </div>
            </header>

            <main class="p-6 flex-1">
                <?php if ($flash): ?>
                    <?php $style = $flashStyles[$flash['type']] ?? $flashStyles['info']; ?>
                    <div class="border px-4 py-3 rounded-lg text-sm mb-5 <?= $style ?>">
                        <?= e($flash['message']) ?>
                    </div>
                <?php endif; ?>
