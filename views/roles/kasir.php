<?php

declare(strict_types=1);

$allResep      = $storage->getEnrichedResep();
$unpaidResep   = array_values(array_filter($allResep, static fn(array $r): bool => !$r['is_paid']));
$pembayaranAll = array_reverse($storage->getAll('pembayaran'));
$pasienMap     = $storage->indexBy('pasien', 'ID_Pasien');

$totalPendapatan = 0;
foreach ($pembayaranAll as $pay) {
    $totalPendapatan += (int) ($pay['total_bayar'] ?? 0);
}
$totalTagihanPending = 0;
foreach ($unpaidResep as $ur) {
    $totalTagihanPending += (int) ($ur['total_tagihan'] ?? 0);
}
?>

<!-- KPI Kasir -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-700">Resep Menunggu Pembayaran</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($unpaidResep) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">
            Total: <?= formatRupiah($totalTagihanPending) ?>
        </span>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Transaksi Lunas Tercatat</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($pembayaranAll) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-[11px] font-bold">Tervalidasi</span>
    </div>
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Total Pemasukan Terverifikasi</p>
        <p class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-2"><?= formatRupiah($totalPendapatan) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-200 text-slate-900 text-[11px] font-bold">Akumulasi Billing</span>
    </div>
</section>

<!-- 1. Daftar Resep Belum Dibayar & Form Validasi Kasir -->
<section class="healix-card p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900 mb-1">Verifikasi Billing</span>
            <h2 class="font-display text-xl font-bold text-slate-900">Tagihan Resep Pasien Belum Lunas</h2>
        </div>
        <span class="text-xs text-slate-500">Total otomatis dihitung dari <code class="font-semibold text-blue-700">detail_resep.json</code> &times; <code class="font-semibold text-violet-700">obat.json</code></span>
    </div>

    <?php if (empty($unpaidResep)): ?>
        <div class="rounded-2xl bg-blue-50/70 border border-blue-200 p-8 text-center space-y-2">
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-200 text-slate-900 text-xs font-bold">Semua Lunas</span>
            <p class="font-bold text-sm text-slate-900">Seluruh tagihan resep pasien telah divalidasi lunas.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <?php foreach ($unpaidResep as $ur): ?>
                <div class="rounded-3xl bg-blue-50/40 border border-blue-200 p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 border border-violet-200 text-xs font-extrabold text-slate-900"><?= e($ur['ID_Resep']) ?></span>
                                <span class="text-xs text-slate-500"><?= formatTanggal($ur['Tgl_Resep']) ?></span>
                            </div>
                            <h3 class="font-bold text-base text-slate-900 mt-1.5"><?= e($ur['Nama_Pasien']) ?></h3>
                            <p class="text-xs text-slate-500">ID_Pasien: <?= e($ur['ID_Pasien']) ?> &bull; <?= e($ur['Nama_Dokter']) ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-slate-500 font-semibold">Total Tagihan</p>
                            <span class="inline-block mt-0.5 px-3.5 py-1 rounded-full bg-yellow-200 border border-yellow-300 text-sm font-extrabold text-slate-900">
                                <?= formatRupiah((int) $ur['total_tagihan']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white border border-blue-100 p-3.5 space-y-1.5 text-xs">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Rincian Item Obat</p>
                        <?php foreach ($ur['items'] as $it): ?>
                            <div class="flex items-center justify-between gap-2">
                                <span><?= e($it['Nama_Obat']) ?> <span class="text-slate-500">(<?= (int) $it['Jumlah'] ?> &times; <?= formatRupiah((int) $it['Harga']) ?>)</span></span>
                                <span class="font-bold text-slate-900"><?= formatRupiah((int) $it['Subtotal']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="POST" action="dashboard.php" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="action" value="catat_pembayaran">
                        <input type="hidden" name="ID_Resep" value="<?= e($ur['ID_Resep']) ?>">

                        <div class="sm:col-span-4">
                            <input type="date" name="tgl_bayar" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2.5 rounded-xl bg-white border border-blue-200 text-xs font-semibold text-slate-900">
                        </div>
                        <div class="sm:col-span-4">
                            <select name="metode_bayar" required class="w-full px-3 py-2.5 rounded-xl bg-white border border-blue-200 text-xs font-semibold text-slate-900">
                                <option value="Tunai">Tunai</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow hover:shadow-md transition">
                                Validasi Lunas
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 2. Riwayat Seluruh Transaksi Pembayaran -->
<section class="healix-card-lilac p-6 space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-display text-lg font-bold text-slate-900">Riwayat Pembayaran (pembayaran.json)</h3>
        <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($pembayaranAll) ?> Transaksi</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-violet-100 text-xs text-slate-500 uppercase">
                    <th class="py-3 pr-4">ID Bayar</th>
                    <th class="py-3 pr-4">Pasien</th>
                    <th class="py-3 pr-4">ID Resep</th>
                    <th class="py-3 pr-4">Tanggal Bayar</th>
                    <th class="py-3 pr-4">Metode</th>
                    <th class="py-3">Total Bayar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-violet-50">
                <?php foreach ($pembayaranAll as $pay): ?>
                    <?php $pas = $pasienMap[$pay['ID_Pasien']] ?? null; ?>
                    <tr class="hover:bg-violet-50/40">
                        <td class="py-3 pr-4 font-bold text-blue-700"><?= e($pay['id_pembayaran']) ?></td>
                        <td class="py-3 pr-4">
                            <p class="font-bold text-slate-900"><?= e($pas['Nama_Pasien'] ?? $pay['ID_Pasien']) ?></p>
                            <p class="text-[11px] text-slate-500">ID: <?= e($pay['ID_Pasien']) ?></p>
                        </td>
                        <td class="py-3 pr-4 font-semibold"><?= e($pay['ID_Resep']) ?></td>
                        <td class="py-3 pr-4 text-xs"><?= formatTanggal($pay['tgl_bayar']) ?></td>
                        <td class="py-3 pr-4">
                            <span class="px-2.5 py-1 rounded-full bg-violet-100 text-xs font-bold text-slate-900"><?= e($pay['metode_bayar']) ?></span>
                        </td>
                        <td class="py-3">
                            <span class="px-3 py-1 rounded-full bg-yellow-200 text-slate-900 text-xs font-extrabold"><?= formatRupiah((int) $pay['total_bayar']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
