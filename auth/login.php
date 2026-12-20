<?php
require_once '../config/koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard
if (is_logged_in()) {
    redirect_to('dashboard.php');
}

$error          = '';
$flash          = get_flash();
$saved_username = $_COOKIE['ansor_saved_user'] ?? '';

// Bersihkan kunci percobaan lama agar sesi yang sempat terkunci bisa langsung login
unset($_SESSION['_login_attempts']);

// Rate limiting ringan berbasis session (maksimal 15 percobaan gagal per 60 detik)
$maxAttempts   = 15;
$lockoutWindow = 60; // detik
$now           = time();

if (!isset($_SESSION['_login_fail_log']) || !is_array($_SESSION['_login_fail_log'])) {
    $_SESSION['_login_fail_log'] = [];
}
$_SESSION['_login_fail_log'] = array_values(array_filter(
    $_SESSION['_login_fail_log'],
    static function ($ts) use ($now, $lockoutWindow) {
        return ($now - (int)$ts) < $lockoutWindow;
    }
));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.';
    } elseif (count($_SESSION['_login_fail_log']) >= $maxAttempts) {
        $oldest  = (int)$_SESSION['_login_fail_log'][0];
        $waitSec = max(1, $lockoutWindow - ($now - $oldest));
        $error   = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$waitSec} detik.";
    } else {
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $remember = isset($_POST['remember']);

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $user = $store->findUserByUsername($username);

            if ($user && password_verify($password, (string)$user['password'])) {
                session_regenerate_id(true);
                unset($_SESSION['_login_fail_log'], $_SESSION['impersonator']);

                $_SESSION['id_user']      = (int)$user['id_user'];
                $_SESSION['username']     = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role']         = $user['role'];
                $_SESSION['id_desa']      = $user['id_desa'] !== null ? (int)$user['id_desa'] : null;
                $_SESSION['nama_desa']    = $user['nama_desa'] ?? 'PAC Cimerak';
                $_SESSION['_csrf_token']  = bin2hex(random_bytes(32));

                $cookieOpts = [
                    'expires'  => $remember ? time() + (86400 * 30) : time() - 3600,
                    'path'     => '/',
                    'secure'   => $isHttps,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ];
                if (PHP_VERSION_ID >= 70300) {
                    setcookie('ansor_saved_user', $remember ? $user['username'] : '', $cookieOpts);
                } else {
                    setcookie('ansor_saved_user', $remember ? $user['username'] : '', $cookieOpts['expires'], '/; samesite=Lax', '', $isHttps, true);
                }

                redirect_to('dashboard.php');
            } else {
                $_SESSION['_login_fail_log'][] = $now;
                $error = 'Username atau password salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - GP Ansor PAC Cimerak</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-emerald-950 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-emerald-800 p-6 text-center text-white">
            <h1 class="text-2xl font-bold tracking-wide">GP ANSOR CIMERAK</h1>
            <p class="text-emerald-200 text-sm mt-1">Sistem Pendataan Kader PAC &amp; Ranting</p>
        </div>

        <div class="p-8">
            <?php if ($flash): ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg text-sm mb-5">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm mb-5">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- Bagian Histori Akun Tersimpan (Otomatis muncul jika ada histori) -->
            <div id="historyBox" class="hidden mb-5">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Histori Akun Tersimpan:</p>
                <div id="historyList" class="flex flex-wrap gap-2"></div>
            </div>

            <form id="loginForm" method="POST" action="" class="space-y-5">
                <?= csrf_field() ?>

                <div>
                    <label for="username" class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                    <input type="text" id="username" name="username" required autofocus
                           value="<?= e($_POST['username'] ?? $saved_username) ?>"
                           autocomplete="username"
                           placeholder="Contoh: admin_pac atau ranting_batumalang"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-1">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full px-4 py-2.5 pr-16 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-600 focus:outline-none">
                        <button type="button" id="togglePassword"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                            Lihat
                        </button>
                    </div>
                </div>

                <!-- Opsi Simpan Informasi Login -->
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" id="remember" name="remember" <?= $saved_username !== '' ? 'checked' : '' ?>
                               class="w-4 h-4 text-emerald-700 border-gray-300 rounded focus:ring-emerald-600">
                        <span class="ml-2 text-sm text-gray-600">Simpan informasi login</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2.5 rounded-lg shadow transition">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="<?= e($base_url) ?>/index.php" class="text-sm text-emerald-700 hover:underline">
                    &larr; Kembali ke Halaman Publik
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const STORAGE_KEY = 'ansor_cimerak_login_history';
            const historyBox  = document.getElementById('historyBox');
            const historyList = document.getElementById('historyList');
            const inputUser   = document.getElementById('username');
            const inputPass   = document.getElementById('password');
            const checkRem    = document.getElementById('remember');
            const loginForm   = document.getElementById('loginForm');
            const togglePass  = document.getElementById('togglePassword');

            if (togglePass) {
                togglePass.addEventListener('click', function () {
                    const isHidden = inputPass.type === 'password';
                    inputPass.type = isHidden ? 'text' : 'password';
                    togglePass.textContent = isHidden ? 'Tutup' : 'Lihat';
                });
            }

            function loadHistory() {
                try {
                    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
                    if (!Array.isArray(parsed)) return [];
                    return parsed.filter(u => typeof u === 'string' && /^[a-zA-Z0-9._-]{1,64}$/.test(u));
                } catch (err) {
                    return [];
                }
            }

            function saveHistory(list) {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
                } catch (err) {
                    // Abaikan jika storage penuh / diblokir browser
                }
            }

            function selectAccount(username) {
                inputUser.value = username;
                checkRem.checked = true;
                inputPass.focus();
            }

            function removeAccount(username) {
                const updated = loadHistory().filter(u => u !== username);
                saveHistory(updated);
                renderHistory();
            }

            function renderHistory() {
                const history = loadHistory();
                historyList.textContent = '';

                if (history.length === 0) {
                    historyBox.classList.add('hidden');
                    return;
                }

                historyBox.classList.remove('hidden');
                history.forEach(user => {
                    const chip = document.createElement('div');
                    chip.className = 'inline-flex items-center bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium rounded-full px-3 py-1';

                    const selectBtn = document.createElement('button');
                    selectBtn.type = 'button';
                    selectBtn.className = 'hover:underline mr-2';
                    selectBtn.textContent = user;
                    selectBtn.addEventListener('click', () => selectAccount(user));

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'text-emerald-400 hover:text-red-600 font-bold';
                    removeBtn.title = 'Hapus dari histori';
                    removeBtn.textContent = '×';
                    removeBtn.addEventListener('click', () => removeAccount(user));

                    chip.appendChild(selectBtn);
                    chip.appendChild(removeBtn);
                    historyList.appendChild(chip);
                });
            }

            loginForm.addEventListener('submit', function () {
                const user = inputUser.value.trim();
                if (checkRem.checked && /^[a-zA-Z0-9._-]{1,64}$/.test(user)) {
                    let history = loadHistory().filter(u => u !== user);
                    history.unshift(user);
                    if (history.length > 5) history = history.slice(0, 5);
                    saveHistory(history);
                }
            });

            renderHistory();
        })();
    </script>

</body>
</html>
