<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$stats         = $storage->getHospitalImpactStats();
$poliList      = $storage->getAll('poli');
$dokterList    = $storage->getDokterWithJadwal();
$obatList      = $storage->getAll('obat');
$nearestEvent  = $storage->getNearestEvent();
$allEvents     = $storage->getAll('events');
$isLoggedIn    = isset($_SESSION['healix_user_id']) && $_SESSION['healix_user_id'] !== '';

renderHtmlHead('Healix: Smart Digital Hospital & Healthcare Hub');
renderNavbar($currentUser, 'home');
renderFlashMessage();
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-16">
    <!-- 1. Hero Section + CTA -->
    <section class="relative overflow-hidden rounded-3xl border border-blue-200 bg-white/90 shadow-lg shadow-blue-100/70 p-6 sm:p-10 lg:p-12">
        <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-violet-200/40 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-blue-200/40 blur-3xl pointer-events-none"></div>

        <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs sm:text-sm font-bold shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    DNA-Inspired Precision Care
                </div>

                <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-slate-900 leading-tight">
                    Healix <span class="bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 bg-clip-text text-transparent">Digital Hospital</span> &amp; Smart Healthcare Hub
                </h1>

                <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                    Platform layanan kesehatan digital terpadu yang terinspirasi dari presisi heliks DNA.
                    Akses pendaftaran poliklinik, pantau antrean dokter, tebus resep digital, hingga pembayaran
                    terintegrasi dalam satu ekosistem yang tenang dan modern.
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-1">
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 healix-hover">
                            Buka Dashboard <?= e($currentUser->getRoleLabel()) ?>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 healix-hover">
                            Login / Daftar Berobat
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                        <a href="register.php" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full font-bold text-slate-900 bg-violet-100 border border-violet-200 hover:bg-violet-200/70 healix-hover">
                            Registrasi Pasien Baru
                        </a>
                    <?php endif; ?>
                    <a href="#layanan-poli" class="inline-flex items-center gap-1.5 px-5 py-3.5 rounded-full font-semibold text-blue-700 bg-blue-50 border border-blue-200 hover:bg-blue-100 transition">
                        Lihat Jadwal Poli
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-4 pt-2 text-xs font-semibold text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Poliklinik Terjadwal
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-violet-500"></span> Resep Digital Terhubung
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-yellow-300 border border-yellow-400"></span> Billing &amp; Farmasi Otomatis
                    </span>
                </div>
            </div>

            <!-- Hero Visual Right Column -->
            <div class="lg:col-span-5">
                <div class="relative rounded-3xl border border-violet-200 bg-gradient-to-br from-blue-600 via-blue-500 to-violet-500 p-6 sm:p-7 text-white shadow-xl shadow-blue-200/80 helix-float">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="px-3 py-1 rounded-full bg-yellow-100 text-slate-900 text-xs font-bold">Live Hub</span>
                            <span class="text-xs font-semibold text-blue-100">Helix Care Matrix</span>
                        </div>
                        <svg class="w-8 h-8 text-yellow-200" viewBox="0 0 36 36" fill="none">
                            <path d="M10 5C10 11 26 13 26 18C26 23 10 25 10 31" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                            <path d="M26 5C26 11 10 13 10 18C10 23 26 25 26 31" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <div class="space-y-3">
                        <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-4 flex items-center justify-between">
                            <div>
                                <p class="text-xs text-blue-100">Integrasi Layanan</p>
                                <p class="font-bold text-base">Pendaftaran &rarr; Dokter &rarr; Farmasi</p>
                            </div>
                            <span class="px-3 py-1 rounded-xl bg-yellow-200 text-slate-900 text-xs font-extrabold">7 Role</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 p-3.5">
                                <p class="text-[11px] text-blue-100">Poliklinik Aktif</p>
                                <p class="text-2xl font-extrabold mt-0.5"><?= $stats['total_poli'] ?> Poli</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/20 p-3.5">
                                <p class="text-[11px] text-blue-100">Stok Katalog Obat</p>
                                <p class="text-2xl font-extrabold mt-0.5"><?= count($obatList) ?> Item</p>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-white text-slate-900 p-4 shadow-md flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Demo Pasien Siap Uji</p>
                                <p class="font-bold text-sm mt-0.5">Muthi/i Khairunnisaa</p>
                                <p class="text-xs text-slate-500">ID_Pasien: 2530521004</p>
                            </div>
                            <a href="login.php" class="px-3.5 py-2 rounded-xl bg-yellow-100 hover:bg-yellow-200 border border-yellow-300 text-slate-900 text-xs font-bold transition">
                                Coba Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Hospital Impact Counter -->
    <section class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-slate-900 text-xs font-bold mb-2">Hospital Impact Counter</span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900">Statistik Operasional Real-Time</h2>
            </div>
            <p class="text-sm text-slate-500">Dihitung otomatis dari <code class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">pasien.json</code>, <code class="px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 font-semibold">pemeriksaan.json</code>, dan <code class="px-1.5 py-0.5 rounded bg-yellow-100 text-slate-900 font-semibold">poli.json</code></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Blue Card -->
            <div class="healix-card healix-hover p-6 relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-blue-700">Total Pasien Terdaftar</p>
                        <p class="text-4xl font-extrabold text-slate-900 mt-2"><?= $stats['total_pasien'] ?></p>
                        <p class="text-xs text-slate-500 mt-2">Rekam identitas pasien terhubung</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-blue-500 text-white flex items-center justify-center shadow-md shadow-blue-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Soft Lilac Card -->
            <div class="healix-card-lilac healix-hover p-6 relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-violet-700">Total Pemeriksaan Selesai</p>
                        <p class="text-4xl font-extrabold text-slate-900 mt-2"><?= $stats['total_pemeriksaan'] ?></p>
                        <p class="text-xs text-slate-500 mt-2">Diagnosis &amp; resep digital diterbitkan</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-violet-100 border border-violet-200 text-violet-700 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Chiffon Yellow Card -->
            <div class="healix-card healix-hover p-6 border-yellow-200 relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Poliklinik &amp; Dokter Aktif</p>
                        <div class="flex items-baseline gap-2 mt-2">
                            <p class="text-4xl font-extrabold text-slate-900"><?= $stats['total_poli'] ?></p>
                            <span class="px-2.5 py-0.5 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900">
                                <?= $stats['total_dokter'] ?> Dokter
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Jadwal praktik terverifikasi</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-yellow-100 border border-yellow-200 text-slate-900 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. How It Works (4 Langkah Sesuai ERD) -->
    <section class="space-y-6">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <span class="inline-block px-3.5 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold">Alur Layanan Terintegrasi</span>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900">How It Works — Alur Heliks Perawatan</h2>
            <p class="text-sm text-slate-600">Empat langkah presisi sesuai relasi entitas rumah sakit Healix dari registrasi hingga penyerahan obat.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php
            $steps = [
                [
                    'num' => '01',
                    'title' => 'Mendaftar Poli & Jadwal Dokter',
                    'desc' => 'Pasien memilih poliklinik tujuan dan jadwal praktik dokter yang tersedia, lalu antrean dicatat dengan status Menunggu.',
                    'badge' => 'bg-blue-100 text-blue-800',
                    'card' => 'healix-card',
                ],
                [
                    'num' => '02',
                    'title' => 'Menjalani Pemeriksaan & Diagnosis',
                    'desc' => 'Petugas memvalidasi antrean menjadi Siap Diperiksa, lalu Dokter memeriksa pasien dan mencatat diagnosis klinis.',
                    'badge' => 'bg-violet-100 text-slate-900',
                    'card' => 'healix-card-lilac',
                ],
                [
                    'num' => '03',
                    'title' => 'Penerbitan Resep & Detail Obat',
                    'desc' => 'Dokter menerbitkan resep digital beserta rincian item obat, dosis, dan jumlah secara langsung ke sistem farmasi.',
                    'badge' => 'bg-blue-100 text-blue-800',
                    'card' => 'healix-card',
                ],
                [
                    'num' => '04',
                    'title' => 'Pembayaran & Penyerahan Obat',
                    'desc' => 'Total tagihan dihitung otomatis oleh sistem untuk dibayar melalui Pasien/Kasir, lalu Apoteker menyerahkan obat.',
                    'badge' => 'bg-yellow-200 text-slate-900',
                    'card' => 'healix-card-lilac',
                ],
            ];
            foreach ($steps as $step): ?>
                <div class="<?= $step['card'] ?> healix-hover p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-2xl text-xs font-extrabold <?= $step['badge'] ?>">
                            LANGKAH <?= $step['num'] ?>
                        </span>
                        <h3 class="font-bold text-lg text-slate-900 leading-snug"><?= e($step['title']) ?></h3>
                        <p class="text-sm text-slate-600 leading-relaxed"><?= e($step['desc']) ?></p>
                    </div>
                    <div class="h-1.5 w-16 rounded-full bg-gradient-to-r from-blue-500 to-violet-400"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 4. Layanan Poli, Jadwal Dokter, & Katalog Obat Preview -->
    <section id="layanan-poli" class="space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-slate-900 text-xs font-bold mb-2">Poliklinik &amp; Dokter</span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900">Layanan Poli &amp; Jadwal Praktik Dokter</h2>
            </div>
            <div class="flex flex-wrap gap-2" id="poli-filter-buttons">
                <button type="button" data-poli="ALL" class="poli-filter-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-sm">
                    Semua Poli
                </button>
                <?php foreach ($poliList as $p): ?>
                    <button type="button" data-poli="<?= e($p['ID_Poli']) ?>" class="poli-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white border border-blue-200 text-slate-700 hover:bg-blue-50 transition">
                        <?= e($p['Nama_Poli']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="dokter-grid">
            <?php foreach ($dokterList as $dok): ?>
                <div class="dokter-card healix-card healix-hover p-6 space-y-4" data-poli="<?= e($dok['ID_Poli']) ?>">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-violet-100 text-slate-900 border border-violet-200">
                                <?= e($dok['Nama_Poli']) ?>
                            </span>
                            <h3 class="font-bold text-lg text-slate-900 pt-1"><?= e($dok['Nama_Dokter']) ?></h3>
                            <p class="text-xs text-slate-500">ID Dokter: <?= e($dok['ID_Dokter']) ?> &bull; Telp: <?= e($dok['No_Telp']) ?></p>
                        </div>
                        <div class="w-11 h-11 rounded-2xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center font-bold text-sm shrink-0">
                            Dr
                        </div>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-blue-100">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Jadwal Praktik</p>
                        <?php if (empty($dok['jadwal'])): ?>
                            <p class="text-xs text-slate-400 italic">Belum ada jadwal terdaftar.</p>
                        <?php else: ?>
                            <div class="space-y-2">
                                <?php foreach ($dok['jadwal'] as $jdw): ?>
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-blue-50/70 border border-blue-100 text-xs">
                                        <span class="font-bold text-slate-900"><?= e($jdw['Hari']) ?></span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 font-semibold"><?= e($jdw['Jam']) ?></span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 font-semibold"><?= e($jdw['Ruang']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Katalog Obat Preview -->
    <section id="katalog-obat" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold mb-2">Instalasi Farmasi</span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900">Katalog Obat &amp; Ketersediaan Stok</h2>
            </div>
            <p class="text-sm text-slate-500">Data langsung dari <code class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">obat.json</code></p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($obatList as $obat): ?>
                <div class="healix-card-lilac healix-hover p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[11px] font-bold text-blue-600"><?= e($obat['ID_Obat']) ?></span>
                            <h3 class="font-bold text-base text-slate-900 mt-0.5"><?= e($obat['Nama_Obat']) ?></h3>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-violet-100 text-slate-900 border border-violet-200">
                            <?= e($obat['Satuan']) ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-violet-100">
                        <div>
                            <p class="text-[11px] text-slate-500">Harga Satuan</p>
                            <p class="font-extrabold text-base text-slate-900"><?= formatRupiah((int) $obat['Harga']) ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold <?= (int) $obat['Stok'] > 10 ? 'bg-yellow-100 text-slate-900 border border-yellow-200' : 'bg-rose-100 text-rose-900 border border-rose-200' ?>">
                            Stok: <?= (int) $obat['Stok'] ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 5. Countdown Event Kesehatan -->
    <section id="event-kesehatan">
        <?php if ($nearestEvent !== null): ?>
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 text-white p-7 sm:p-10 shadow-xl shadow-blue-200/80">
                <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-yellow-200/20 blur-2xl pointer-events-none"></div>
                <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-3">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-yellow-100 text-slate-900 text-xs font-extrabold">
                            Agenda Kesehatan Terdekat
                        </span>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold leading-tight">
                            <?= e($nearestEvent['judul']) ?>
                        </h2>
                        <div class="flex flex-wrap items-center gap-4 text-sm text-blue-100 pt-1">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-yellow-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <?= e($nearestEvent['lokasi']) ?>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-yellow-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <?= formatTanggal((string) $nearestEvent['tanggal_waktu'], true) ?>
                            </span>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div id="event-countdown" data-target="<?= e($nearestEvent['tanggal_waktu']) ?>" class="grid grid-cols-4 gap-2.5 sm:gap-3">
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-3 text-center">
                                <p id="cd-days" class="text-2xl sm:text-3xl font-extrabold text-yellow-200">00</p>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-100 mt-1">Hari</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-3 text-center">
                                <p id="cd-hours" class="text-2xl sm:text-3xl font-extrabold text-white">00</p>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-100 mt-1">Jam</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-3 text-center">
                                <p id="cd-minutes" class="text-2xl sm:text-3xl font-extrabold text-white">00</p>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-100 mt-1">Menit</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 p-3 text-center">
                                <p id="cd-seconds" class="text-2xl sm:text-3xl font-extrabold text-yellow-200">00</p>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-100 mt-1">Detik</p>
                            </div>
                        </div>
                        <p id="cd-status" class="text-xs text-yellow-100 font-semibold mt-2.5 text-center sm:text-right"></p>
                    </div>
                </div>

                <?php if (count($allEvents) > 1): ?>
                    <div class="relative mt-6 pt-5 border-t border-white/20 flex flex-wrap gap-3 text-xs">
                        <span class="font-bold text-yellow-200">Agenda Lainnya:</span>
                        <?php foreach ($allEvents as $ev): ?>
                            <?php if ($ev['id_event'] !== $nearestEvent['id_event']): ?>
                                <span class="px-3 py-1 rounded-full bg-white/15 border border-white/20">
                                    <?= e($ev['judul']) ?> (<?= formatTanggal((string) $ev['tanggal_waktu']) ?>)
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
// Filter Poliklinik pada halaman utama
document.querySelectorAll('.poli-filter-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const selected = this.getAttribute('data-poli');
        document.querySelectorAll('.poli-filter-btn').forEach(function (b) {
            b.className = 'poli-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white border border-blue-200 text-slate-700 hover:bg-blue-50 transition';
        });
        this.className = 'poli-filter-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-sm';

        document.querySelectorAll('.dokter-card').forEach(function (card) {
            if (selected === 'ALL' || card.getAttribute('data-poli') === selected) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    });
});

// Countdown Interaktif Event Kesehatan
(function () {
    const box = document.getElementById('event-countdown');
    if (!box) return;
    const targetStr = box.getAttribute('data-target');
    const targetMs = new Date(targetStr).getTime();
    if (Number.isNaN(targetMs)) return;

    const elD = document.getElementById('cd-days');
    const elH = document.getElementById('cd-hours');
    const elM = document.getElementById('cd-minutes');
    const elS = document.getElementById('cd-seconds');
    const elStatus = document.getElementById('cd-status');

    function pad(n) {
        return String(Math.max(0, n)).padStart(2, '0');
    }

    function tick() {
        const diff = targetMs - Date.now();
        if (diff <= 0) {
            elD.textContent = '00';
            elH.textContent = '00';
            elM.textContent = '00';
            elS.textContent = '00';
            if (elStatus) elStatus.textContent = 'Acara sedang berlangsung / telah dimulai!';
            return;
        }
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const mins = Math.floor((diff / (1000 * 60)) % 60);
        const secs = Math.floor((diff / 1000) % 60);

        elD.textContent = pad(days);
        elH.textContent = pad(hours);
        elM.textContent = pad(mins);
        elS.textContent = pad(secs);
        if (elStatus) elStatus.textContent = 'Menghitung mundur menuju acara kesehatan Healix';
    }

    tick();
    setInterval(tick, 1000);
})();
</script>

<?php renderFooter(); ?>
