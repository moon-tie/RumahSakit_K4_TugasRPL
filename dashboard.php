<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/actions.php';

if (!isset($_SESSION['healix_user_id']) || $_SESSION['healix_user_id'] === '') {
    setFlash('error', 'Silakan masuk terlebih dahulu untuk mengakses dashboard.');
    redirectTo('login.php');
}

handleDashboardAction($currentUser, $storage);

renderHtmlHead('Dashboard ' . $currentUser->getRoleLabel() . ' — Healix Digital Hospital');
renderNavbar($currentUser, 'dashboard');
renderFlashMessage();
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Role Header Banner -->
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 text-white p-6 sm:p-8 shadow-xl shadow-blue-200/80">
        <div class="absolute -right-12 -bottom-12 w-52 h-52 rounded-full bg-yellow-200/20 blur-2xl pointer-events-none"></div>
        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3.5 py-1 rounded-full bg-yellow-100 text-slate-900 text-xs font-extrabold shadow-sm">
                        <?= e($currentUser->getRoleLabel()) ?>
                    </span>
                    <span class="text-xs font-semibold text-blue-100">
                        <?= e($currentUser->getEmail()) ?>
                        <?php if ($currentUser->getRefId() !== null): ?>
                            &bull; Ref ID: <strong class="text-yellow-200"><?= e($currentUser->getRefId()) ?></strong>
                        <?php endif; ?>
                    </span>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold">
                    Halo, <?= e($currentUser->getDisplayName()) ?>
                </h1>
                <p class="text-sm text-blue-100 max-w-2xl">
                    <?= e($currentUser->getRoleSubtitle()) ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="index.php" class="px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold bg-white/15 border border-white/25 text-white hover:bg-white/25 transition">
                    Lihat Beranda
                </a>
                <a href="logout.php" class="px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold bg-yellow-100 text-slate-900 hover:bg-yellow-200 transition">
                    Ganti Akun / Keluar
                </a>
            </div>
        </div>
    </section>

    <?php
    $viewPath = __DIR__ . '/views/roles/' . $currentUser->getViewFile();
    if (file_exists($viewPath)) {
        require $viewPath;
    } else {
        echo '<div class="healix-card p-6 text-sm text-rose-700">Tampilan role tidak ditemukan.</div>';
    }
    ?>
</main>

<?php renderFooter(); ?>
