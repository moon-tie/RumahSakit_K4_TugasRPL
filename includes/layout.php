<?php

declare(strict_types=1);

function renderHtmlHead(string $title): void
{
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        display: ['"Quicksand"', '"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        navy: '#0F172A',
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #0F172A;
            background: linear-gradient(135deg, #EFF6FF 0%, #F5F3FF 55%, #EFF6FF 100%);
            min-height: 100vh;
        }
        .healix-card {
            background-color: #FFFFFF;
            border: 1px solid #BFDBFE;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(219, 234, 254, 0.75), 0 8px 10px -6px rgba(219, 234, 254, 0.5);
        }
        .healix-card-lilac {
            background-color: #FFFFFF;
            border: 1px solid #DDD6FE;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(219, 234, 254, 0.75), 0 8px 10px -6px rgba(237, 233, 254, 0.55);
        }
        .healix-glass {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .healix-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .healix-hover:hover {
            transform: translateY(-4px);
        }
        @keyframes helixFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        .helix-float {
            animation: helixFloat 5s ease-in-out infinite;
        }
    </style>
</head>
<body class="text-slate-900 antialiased selection:bg-yellow-200 selection:text-slate-900">
<?php
}

function renderHelixLogo(string $sizeClass = 'w-10 h-10'): string
{
    return '
    <div class="' . $sizeClass . ' rounded-2xl bg-gradient-to-br from-blue-600 via-blue-500 to-violet-500 p-2 shadow-md shadow-blue-200 flex items-center justify-center shrink-0">
        <svg viewBox="0 0 36 36" fill="none" class="w-full h-full text-white" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 5C10 11 26 13 26 18C26 23 10 25 10 31" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
            <path d="M26 5C26 11 10 13 10 18C10 23 26 25 26 31" stroke="#FEF08A" stroke-width="2.6" stroke-linecap="round"/>
            <line x1="12" y1="8.5" x2="24" y2="8.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity="0.85"/>
            <line x1="14" y1="18" x2="22" y2="18" stroke="#FEF9C3" stroke-width="2.2" stroke-linecap="round"/>
            <line x1="12" y1="27.5" x2="24" y2="27.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity="0.85"/>
        </svg>
    </div>';
}

function renderNavbar(User $currentUser, string $activePage = 'home'): void
{
    $isLoggedIn = isset($_SESSION['healix_user_id']) && $_SESSION['healix_user_id'] !== '';
?>
<header class="sticky top-0 z-40 border-b border-blue-200/80 healix-glass">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-18 py-3 gap-4">
            <a href="index.php" class="flex items-center gap-3 group">
                <?= renderHelixLogo('w-10 h-10') ?>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-display font-bold text-xl tracking-tight text-slate-900">Healix</span>
                        <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-100 text-slate-900 border border-yellow-200">
                            SMART HOSPITAL
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 hidden sm:block leading-none mt-0.5">Smart Digital Hospital &amp; Healthcare Hub</p>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-1.5 text-sm font-semibold">
                <a href="index.php" class="px-3.5 py-2 rounded-xl transition <?= $activePage === 'home' ? 'bg-blue-100 text-blue-700' : 'text-slate-700 hover:bg-blue-50' ?>">Beranda</a>
                <a href="index.php#layanan-poli" class="px-3.5 py-2 rounded-xl text-slate-700 hover:bg-blue-50 transition">Poli &amp; Dokter</a>
                <a href="index.php#katalog-obat" class="px-3.5 py-2 rounded-xl text-slate-700 hover:bg-violet-50 transition">Katalog Obat</a>
                <a href="index.php#event-kesehatan" class="px-3.5 py-2 rounded-xl text-slate-700 hover:bg-yellow-100/70 transition">Event</a>
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="px-3.5 py-2 rounded-xl transition <?= $activePage === 'dashboard' ? 'bg-violet-100 text-slate-900 border border-violet-200' : 'text-slate-700 hover:bg-violet-50' ?>">Dashboard</a>
                <?php endif; ?>
            </nav>

            <div class="flex items-center gap-2.5">
                <?php if ($isLoggedIn): ?>
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-2xl bg-blue-50 border border-blue-200">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        <span class="text-xs font-semibold text-slate-900 max-w-[140px] truncate"><?= e($currentUser->getDisplayName()) ?></span>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full <?= e($currentUser->getBadgeStyle()) ?>">
                            <?= e($currentUser->getRoleLabel()) ?>
                        </span>
                    </div>
                    <a href="dashboard.php" class="px-4 py-2 rounded-2xl text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow-md shadow-blue-200 hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                        Dashboard
                    </a>
                    <a href="logout.php" class="px-3.5 py-2 rounded-2xl text-xs sm:text-sm font-semibold text-slate-700 bg-white border border-violet-200 hover:bg-violet-50 transition">
                        Keluar
                    </a>
                <?php else: ?>
                    <a href="register.php" class="hidden sm:inline-flex px-4 py-2 rounded-2xl text-sm font-semibold text-slate-900 bg-violet-100 border border-violet-200 hover:bg-violet-200/70 transition">
                        Daftar Pasien
                    </a>
                    <a href="login.php" class="px-4 py-2 rounded-2xl text-sm font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-md shadow-blue-200 hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                        Login Portal
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<?php
}

function renderFlashMessage(): void
{
    $flash = getFlash();
    if ($flash === null) {
        return;
    }

    $isSuccess = $flash['type'] === 'success';
    $boxStyle = $isSuccess
        ? 'bg-yellow-100 border-yellow-300 text-slate-900'
        : 'bg-rose-50 border-rose-200 text-rose-900';
    $badgeStyle = $isSuccess
        ? 'bg-yellow-200 text-slate-900'
        : 'bg-rose-200 text-rose-900';
    $label = $isSuccess ? 'Berhasil' : 'Perhatian';
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-5">
    <div class="rounded-2xl border px-4 py-3.5 shadow-sm flex items-center justify-between gap-3 <?= $boxStyle ?>">
        <div class="flex items-center gap-3">
            <span class="px-2.5 py-1 rounded-xl text-xs font-bold <?= $badgeStyle ?>"><?= $label ?></span>
            <p class="text-sm font-semibold"><?= e($flash['message']) ?></p>
        </div>
        <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-xs font-bold px-2 py-1 rounded-lg hover:bg-black/5">Tutup</button>
    </div>
</div>
<?php
}

function renderFooter(): void
{
?>
<footer class="mt-16 border-t border-blue-200/80 bg-white/80 backdrop-blur-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-center gap-3">
                <?= renderHelixLogo('w-9 h-9') ?>
                <div>
                    <p class="font-display font-bold text-base text-slate-900">Healix: Smart Digital Hospital &amp; Healthcare Hub</p>
                    <p class="text-xs text-slate-500">Arsitektur Terintegrasi Berbasis Heliks DNA • PHP OOP + JSON Portable Storage</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-800 font-semibold">12 Entitas ERD JSON</span>
                <span class="px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-slate-900 font-semibold">7 Role OOP</span>
                <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 font-semibold">Zero-DB Portable</span>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
<?php
}
