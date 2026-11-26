<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

if (isset($_SESSION['healix_user_id']) && $_SESSION['healix_user_id'] !== '') {
    redirectTo('dashboard.php');
}

$error = null;
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!verifyCsrf()) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } elseif ($emailValue === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $matchedUser = null;
        foreach ($storage->getAll('users') as $u) {
            if (strcasecmp((string) ($u['email'] ?? ''), $emailValue) === 0) {
                $matchedUser = $u;
                break;
            }
        }

        if ($matchedUser === null || !User::verifyPassword($password, (string) ($matchedUser['password'] ?? ''))) {
            $error = 'Email atau kata sandi tidak sesuai.';
        } else {
            $_SESSION['healix_user_id'] = (string) $matchedUser['id_user'];
            $roleObj = User::fromRecord($matchedUser, $storage);
            setFlash('success', 'Selamat datang, ' . $roleObj->getDisplayName() . ' (' . $roleObj->getRoleLabel() . ').');
            redirectTo('dashboard.php');
        }
    }
}

$demoAccounts = [
    [
        'role'     => 'Pasien (Utama)',
        'name'     => 'Muthi/i Khairunnisaa',
        'meta'     => 'ID_Pasien: 2530521004',
        'email'    => 'muthi@healix.id',
        'password' => 'healix123',
        'featured' => true,
        'badge'    => 'bg-yellow-200 text-slate-900 border-yellow-300',
    ],
    [
        'role'     => 'Tamu',
        'name'     => 'Pengunjung Tamu',
        'meta'     => 'Direktori Layanan',
        'email'    => 'tamu@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-violet-100 text-slate-900 border-violet-200',
    ],
    [
        'role'     => 'Petugas Pendaftaran',
        'name'     => 'Loket & Jadwal',
        'meta'     => 'Antrean & Jadwal Dokter',
        'email'    => 'pendaftaran@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-violet-100 text-slate-900 border-violet-200',
    ],
    [
        'role'     => 'Dokter',
        'name'     => 'dr. Arga Mahendra, Sp.PD',
        'meta'     => 'ID_Dokter: DOK001',
        'email'    => 'dokter@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-blue-100 text-blue-900 border-blue-200',
    ],
    [
        'role'     => 'Kasir',
        'name'     => 'Kasir Billing',
        'meta'     => 'Verifikasi Tagihan',
        'email'    => 'kasir@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-yellow-100 text-slate-900 border-yellow-200',
    ],
    [
        'role'     => 'Apoteker',
        'name'     => 'Farmasi & Stok Obat',
        'meta'     => 'Serahkan Obat',
        'email'    => 'apoteker@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-violet-100 text-slate-900 border-violet-200',
    ],
    [
        'role'     => 'Admin Rumah Sakit',
        'name'     => 'Administrator Sistem',
        'meta'     => 'Master Poli, Dokter, User, Event',
        'email'    => 'admin@healix.id',
        'password' => 'healix123',
        'featured' => false,
        'badge'    => 'bg-yellow-100 text-slate-900 border-yellow-200',
    ],
];

renderHtmlHead('Login Portal — Healix Digital Hospital');
renderNavbar($currentUser, 'login');
renderFlashMessage();
?>

<main class="relative min-h-[calc(100vh-140px)] flex items-center justify-center px-4 sm:px-6 py-10 overflow-hidden">
    <!-- Decorative Soft Gradient Blobs -->
    <div class="absolute top-8 left-10 w-72 h-72 rounded-full bg-blue-200/50 blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-8 right-10 w-80 h-80 rounded-full bg-violet-200/50 blur-3xl pointer-events-none"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 rounded-full bg-yellow-100/70 blur-3xl pointer-events-none"></div>

    <div class="relative w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Form Login Glassmorphism -->
        <div class="lg:col-span-5 healix-glass border border-blue-200 rounded-3xl shadow-xl shadow-blue-100/80 p-6 sm:p-8 flex flex-col justify-between">
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <?= renderHelixLogo('w-11 h-11') ?>
                    <div>
                        <h1 class="font-display text-2xl font-bold text-slate-900">Masuk ke Healix</h1>
                        <p class="text-xs text-slate-500">Portal 7 Role Rumah Sakit Digital</p>
                    </div>
                </div>

                <?php if ($error !== null): ?>
                    <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm font-semibold">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="space-y-4" id="login-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">

                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            value="<?= e($emailValue) ?>"
                            placeholder="muthi@healix.id"
                            class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            placeholder="••••••••"
                            class="w-full px-4 py-3 rounded-2xl bg-white/90 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition"
                        >
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5">
                        Masuk ke Dashboard
                    </button>
                </form>
            </div>

            <div class="mt-6 pt-5 border-t border-blue-100 text-center text-xs text-slate-600 space-y-2">
                <p>Pasien baru dan belum memiliki akun?</p>
                <a href="register.php" class="inline-flex items-center justify-center w-full py-2.5 rounded-2xl font-bold text-slate-900 bg-violet-100 border border-violet-200 hover:bg-violet-200/70 transition">
                    Daftar Akun Pasien Baru
                </a>
            </div>
        </div>

        <!-- Kotak Info Akun Demo 7 Role -->
        <div class="lg:col-span-7 healix-glass border border-violet-200 rounded-3xl shadow-xl shadow-blue-100/80 p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-[11px] font-bold mb-1">
                        Klik untuk Isi Otomatis
                    </span>
                    <h2 class="font-display text-xl font-bold text-slate-900">Akun Demo Lengkap (7 Role)</h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-semibold text-blue-800">
                    Password Semua Demo: <code class="font-bold">healix123</code>
                </span>
            </div>

            <p class="text-xs text-slate-600">
                Klik salah satu kartu akun di bawah ini untuk mengisi email dan password ke formulir login secara otomatis.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($demoAccounts as $acc): ?>
                    <button
                        type="button"
                        onclick="fillDemoLogin('<?= e($acc['email']) ?>', '<?= e($acc['password']) ?>')"
                        class="demo-account-btn text-left p-4 rounded-2xl border transition-all duration-300 hover:-translate-y-1 <?= $acc['featured'] ? 'sm:col-span-2 bg-gradient-to-r from-yellow-100/90 via-white to-blue-50 border-yellow-300 shadow-md shadow-yellow-100' : 'bg-white/90 border-blue-200 hover:border-violet-300 hover:shadow-md' ?>"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold border <?= e($acc['badge']) ?>">
                                    <?= e($acc['role']) ?>
                                </span>
                                <p class="font-bold text-sm text-slate-900 mt-1.5"><?= e($acc['name']) ?></p>
                                <p class="text-[11px] text-slate-500"><?= e($acc['meta']) ?></p>
                            </div>
                            <span class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-xl border border-blue-100 shrink-0">
                                Isi Form
                            </span>
                        </div>
                        <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                            <span>Email: <strong class="text-slate-900"><?= e($acc['email']) ?></strong></span>
                            <span>Pass: <strong class="text-slate-900"><?= e($acc['password']) ?></strong></span>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<script>
function fillDemoLogin(email, password) {
    const emailInput = document.getElementById('email');
    const passInput = document.getElementById('password');
    const formEl = document.getElementById('login-form');
    emailInput.value = email;
    passInput.value = password;
    emailInput.classList.add('ring-2', 'ring-yellow-300');
    passInput.classList.add('ring-2', 'ring-yellow-300');
    if (formEl) {
        formEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    setTimeout(function () {
        emailInput.classList.remove('ring-2', 'ring-yellow-300');
        passInput.classList.remove('ring-2', 'ring-yellow-300');
    }, 800);
}
</script>

<?php renderFooter(); ?>
