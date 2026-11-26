<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (isset($_SESSION['healix_user_id']) && $_SESSION['healix_user_id'] !== '' && !$currentUser->isGuest()) {
    redirectTo('dashboard.php');
}

$error = null;
$form = [
    'nama_pasien' => '',
    'alamat'      => '',
    'email'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama_pasien'] = trim((string) ($_POST['nama_pasien'] ?? ''));
    $form['alamat']      = trim((string) ($_POST['alamat'] ?? ''));
    $form['email']       = trim((string) ($_POST['email'] ?? ''));
    $password            = (string) ($_POST['password'] ?? '');
    $confirmPassword     = (string) ($_POST['confirm_password'] ?? '');

    if (!verifyCsrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif ($form['nama_pasien'] === '' || $form['alamat'] === '' || $form['email'] === '' || $password === '') {
        $error = 'Seluruh kolom wajib diisi.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $emailExists = false;
        foreach ($storage->getAll('users') as $u) {
            if (strcasecmp((string) ($u['email'] ?? ''), $form['email']) === 0) {
                $emailExists = true;
                break;
            }
        }

        if ($emailExists) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $newPasienId = $storage->generateNextPasienId();
            $newUserId   = $storage->generateNextId('users', 'id_user', 'USR');

            $storage->insert('pasien', [
                'ID_Pasien'   => $newPasienId,
                'Nama_Pasien' => $form['nama_pasien'],
                'Alamat'      => $form['alamat'],
            ]);

            $storage->insert('users', [
                'id_user'  => $newUserId,
                'email'    => $form['email'],
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => 'Pasien',
                'ref_id'   => $newPasienId,
            ]);

            $_SESSION['healix_user_id'] = $newUserId;
            setFlash('success', "Registrasi berhasil! Akun Pasien {$form['nama_pasien']} (ID_Pasien: {$newPasienId}) siap digunakan.");
            redirectTo('dashboard.php');
        }
    }
}

renderHtmlHead('Registrasi Pasien — Healix Digital Hospital');
renderNavbar($currentUser, 'register');
renderFlashMessage();
?>

<main class="relative min-h-[calc(100vh-140px)] flex items-center justify-center px-4 sm:px-6 py-10 overflow-hidden">
    <div class="absolute top-10 right-12 w-72 h-72 rounded-full bg-violet-200/50 blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-10 left-12 w-72 h-72 rounded-full bg-blue-200/50 blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/3 left-1/3 w-56 h-56 rounded-full bg-yellow-100/70 blur-3xl pointer-events-none"></div>

    <div class="relative w-full max-w-xl healix-glass border border-blue-200 rounded-3xl shadow-xl shadow-blue-100/80 p-6 sm:p-9 space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-3">
                <?= renderHelixLogo('w-11 h-11') ?>
                <div>
                    <h1 class="font-display text-2xl font-bold text-slate-900">Registrasi Pasien Baru</h1>
                    <p class="text-xs text-slate-500">Otomatis tersimpan ke <code class="text-blue-700 font-semibold">pasien.json</code> &amp; <code class="text-violet-700 font-semibold">users.json</code></p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold shrink-0">
                Role: Pasien
            </span>
        </div>

        <?php if ($error !== null): ?>
            <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm font-semibold">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">

            <div>
                <label for="nama_pasien" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap Pasien</label>
                <input
                    type="text"
                    id="nama_pasien"
                    name="nama_pasien"
                    required
                    value="<?= e($form['nama_pasien']) ?>"
                    placeholder="Contoh: Nadia Kusuma Putri"
                    class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <div>
                <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap</label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="2"
                    required
                    placeholder="Contoh: Jl. Merdeka No. 18, Sukabumi"
                    class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400"
                ><?= e($form['alamat']) ?></textarea>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= e($form['email']) ?>"
                    placeholder="nadia@email.id"
                    class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        minlength="6"
                        placeholder="Minimal 6 karakter"
                        class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400"
                    >
                </div>
                <div>
                    <label for="confirm_password" class="block text-xs font-bold text-slate-700 mb-1.5">Ulangi Kata Sandi</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                        minlength="6"
                        placeholder="Konfirmasi kata sandi"
                        class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400"
                    >
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5">
                Daftar &amp; Masuk Sekarang
            </button>
        </form>

        <div class="pt-4 border-t border-blue-100 text-center text-xs text-slate-600">
            Sudah memiliki akun? <a href="login.php" class="font-bold text-blue-600 hover:underline">Masuk di sini</a>
        </div>
    </div>
</main>

<?php renderFooter(); ?>
