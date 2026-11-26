<?php

declare(strict_types=1);

$poliList   = $storage->getAll('poli');
$dokterList = $storage->getDokterWithJadwal();
$obatList   = $storage->getAll('obat');
?>

<section class="healix-card p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
    <div class="space-y-2 max-w-2xl">
        <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold">Mode Akses Tamu</span>
        <h2 class="font-display text-xl sm:text-2xl font-bold text-slate-900">Ingin Mendaftar Berobat &amp; Mengakses Rekam Medis?</h2>
        <p class="text-sm text-slate-600">
            Sebagai Tamu, Anda dapat melihat seluruh daftar Poliklinik, Jadwal Praktik Dokter, dan Katalog Obat.
            Daftarkan akun Pasien baru untuk melakukan pendaftaran poli, melihat resep digital, dan pembayaran mandiri.
        </p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0">
        <a href="register.php" class="px-5 py-3 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 healix-hover text-sm">
            Daftar Akun Pasien
        </a>
        <a href="index.php" class="px-5 py-3 rounded-2xl font-bold text-slate-900 bg-violet-100 border border-violet-200 hover:bg-violet-200/70 transition text-sm">
            Buka Landing Page
        </a>
    </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 healix-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Direktori Poliklinik &amp; Jadwal Dokter</h3>
            <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-bold text-blue-700"><?= count($dokterList) ?> Dokter</span>
        </div>
        <div class="space-y-3">
            <?php foreach ($dokterList as $dok): ?>
                <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-100 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-sm text-slate-900"><?= e($dok['Nama_Dokter']) ?></p>
                            <p class="text-xs text-slate-500"><?= e($dok['No_Telp']) ?></p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900">
                            <?= e($dok['Nama_Poli']) ?>
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($dok['jadwal'] as $j): ?>
                            <span class="px-3 py-1 rounded-xl bg-white border border-blue-200 text-xs font-semibold text-slate-700">
                                <?= e($j['Hari']) ?> &bull; <?= e($j['Jam']) ?> &bull; <strong class="text-slate-900"><?= e($j['Ruang']) ?></strong>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="lg:col-span-5 healix-card-lilac p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Katalog Obat Farmasi</h3>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($obatList) ?> Obat</span>
        </div>
        <div class="space-y-2.5">
            <?php foreach ($obatList as $ob): ?>
                <div class="p-3.5 rounded-2xl bg-violet-50/50 border border-violet-100 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-sm text-slate-900"><?= e($ob['Nama_Obat']) ?></p>
                        <p class="text-xs text-slate-500">Satuan: <?= e($ob['Satuan']) ?> &bull; Stok: <?= (int) $ob['Stok'] ?></p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-extrabold text-slate-900 shrink-0">
                        <?= formatRupiah((int) $ob['Harga']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
