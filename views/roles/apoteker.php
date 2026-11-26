<?php

declare(strict_types=1);

$allResep       = $storage->getEnrichedResep();
$paidResep      = array_values(array_filter($allResep, static fn(array $r): bool => $r['is_paid']));
$readyDispense  = array_values(array_filter($paidResep, static fn(array $r): bool => $r['Status_Obat'] !== 'Diserahkan'));
$alreadyDisp    = array_values(array_filter($paidResep, static fn(array $r): bool => $r['Status_Obat'] === 'Diserahkan'));
$obatList       = $storage->getAll('obat');
?>

<!-- KPI Apoteker -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-700">Resep Lunas Siap Diserahkan</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($readyDispense) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">Menunggu Penyerahan</span>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Resep Sudah Diserahkan</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($alreadyDisp) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-[11px] font-bold">Stok Terpotong Otomatis</span>
    </div>
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Total Master Obat</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($obatList) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[11px] font-bold">Terdaftar di obat.json</span>
    </div>
</section>

<!-- 1. Penyerahan Obat (Resep Lunas) -->
<section class="healix-card p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900 mb-1">Relasi Diserahkan</span>
            <h2 class="font-display text-xl font-bold text-slate-900">Antrean Penyerahan Obat (Resep Lunas)</h2>
        </div>
        <span class="text-xs text-slate-500">Klik <strong>Serahkan Obat</strong> untuk mengurangi stok pada <code class="font-semibold text-blue-700">obat.json</code> otomatis</span>
    </div>

    <?php if (empty($paidResep)): ?>
        <p class="text-xs text-slate-500 py-6 text-center">Belum ada resep yang lunas untuk diserahkan.</p>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <?php foreach ($paidResep as $pr): ?>
                <?php $isDispensed = $pr['Status_Obat'] === 'Diserahkan'; ?>
                <div class="rounded-3xl border p-5 space-y-4 <?= $isDispensed ? 'bg-slate-50/70 border-slate-200' : 'bg-blue-50/40 border-blue-200 shadow-sm' ?>">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-xs font-extrabold"><?= e($pr['ID_Resep']) ?></span>
                                <?= renderStatusBadge('Lunas') ?>
                                <?= renderStatusBadge($pr['Status_Obat']) ?>
                            </div>
                            <h3 class="font-bold text-base text-slate-900 mt-1.5"><?= e($pr['Nama_Pasien']) ?></h3>
                            <p class="text-xs text-slate-500">
                                ID: <?= e($pr['ID_Pasien']) ?> &bull; Dokter: <?= e($pr['Nama_Dokter']) ?>
                                <?php if (!empty($pr['pembayaran']['id_pembayaran'])): ?>
                                    &bull; Bayar: <strong><?= e($pr['pembayaran']['id_pembayaran']) ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-extrabold text-slate-900">
                            <?= formatRupiah((int) $pr['total_tagihan']) ?>
                        </span>
                    </div>

                    <div class="rounded-2xl bg-white border border-blue-100 p-3.5 space-y-2 text-xs">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Rincian Obat yang Harus Disiapkan</p>
                        <?php foreach ($pr['items'] as $it): ?>
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-1.5 border-b border-slate-100 last:border-0 last:pb-0">
                                <div>
                                    <p class="font-bold text-slate-900"><?= e($it['Nama_Obat']) ?></p>
                                    <p class="text-slate-500">Dosis: <?= e($it['Dosis']) ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 font-bold">
                                        <?= (int) $it['Jumlah'] ?> <?= e($it['Satuan']) ?>
                                    </span>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Stok Gudang: <?= (int) $it['Stok'] ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($isDispensed): ?>
                        <div class="rounded-2xl bg-yellow-100/80 border border-yellow-200 px-4 py-2.5 text-xs font-bold text-slate-900 text-center">
                            Obat Telah Diserahkan pada <?= formatTanggal($pr['Tgl_Diserahkan']) ?>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="dashboard.php">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="serahkan_obat">
                            <input type="hidden" name="ID_Resep" value="<?= e($pr['ID_Resep']) ?>">
                            <button type="submit" class="w-full py-3 rounded-2xl text-xs font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-md shadow-blue-200 hover:shadow-lg transition">
                                Serahkan Obat &amp; Kurangi Stok Otomatis
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 2. Manajemen Master Obat (CRUD obat.json) -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 healix-card-lilac p-6 space-y-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900 mb-1">CRUD obat.json</span>
            <h3 id="obat-form-title" class="font-display text-lg font-bold text-slate-900">Tambah Master Obat</h3>
        </div>

        <form method="POST" action="dashboard.php" class="space-y-3.5" id="obat-crud-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" id="obat-action" value="create_obat">
            <input type="hidden" name="ID_Obat" id="obat-id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Obat</label>
                <input type="text" name="Nama_Obat" id="obat-nama" required placeholder="Contoh: Cetirizine 10mg" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Harga (Rp)</label>
                    <input type="number" name="Harga" id="obat-harga" min="0" required placeholder="15000" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Stok</label>
                    <input type="number" name="Stok" id="obat-stok" min="0" required placeholder="50" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Satuan</label>
                <input type="text" name="Satuan" id="obat-satuan" required placeholder="Strip / Botol / Box" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            </div>

            <div class="flex gap-2 pt-1">
                <button type="submit" id="obat-submit-btn" class="flex-1 py-3 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow hover:shadow-md transition text-sm">
                    Simpan Obat
                </button>
                <button type="button" id="obat-cancel-btn" onclick="resetObatForm()" class="hidden px-4 py-3 rounded-2xl font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 text-xs">
                    Batal
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-8 healix-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Daftar Master Obat &amp; Stok Farmasi</h3>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($obatList) ?> Item</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                        <th class="py-3 pr-3">ID Obat</th>
                        <th class="py-3 pr-3">Nama Obat</th>
                        <th class="py-3 pr-3">Harga</th>
                        <th class="py-3 pr-3">Stok &amp; Satuan</th>
                        <th class="py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50">
                    <?php foreach ($obatList as $ob): ?>
                        <tr class="hover:bg-blue-50/40">
                            <td class="py-3 pr-3 font-bold text-blue-700 text-xs"><?= e($ob['ID_Obat']) ?></td>
                            <td class="py-3 pr-3 font-bold text-slate-900"><?= e($ob['Nama_Obat']) ?></td>
                            <td class="py-3 pr-3 font-semibold text-slate-900"><?= formatRupiah((int) $ob['Harga']) ?></td>
                            <td class="py-3 pr-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= (int) $ob['Stok'] > 10 ? 'bg-yellow-100 text-slate-900 border border-yellow-200' : 'bg-rose-100 text-rose-900 border border-rose-200' ?>">
                                    <?= (int) $ob['Stok'] ?> <?= e($ob['Satuan']) ?>
                                </span>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onclick='editObat(<?= json_encode($ob, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-3 py-1.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold hover:bg-blue-100"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus obat <?= e($ob['Nama_Obat']) ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete_obat">
                                        <input type="hidden" name="ID_Obat" value="<?= e($ob['ID_Obat']) ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold hover:bg-rose-100">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
function editObat(item) {
    document.getElementById('obat-form-title').textContent = 'Edit Obat ' + item.ID_Obat;
    document.getElementById('obat-action').value = 'update_obat';
    document.getElementById('obat-id').value = item.ID_Obat;
    document.getElementById('obat-nama').value = item.Nama_Obat;
    document.getElementById('obat-harga').value = item.Harga;
    document.getElementById('obat-stok').value = item.Stok;
    document.getElementById('obat-satuan').value = item.Satuan;
    document.getElementById('obat-submit-btn').textContent = 'Perbarui Obat';
    document.getElementById('obat-cancel-btn').classList.remove('hidden');
    document.getElementById('obat-crud-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function resetObatForm() {
    document.getElementById('obat-form-title').textContent = 'Tambah Master Obat';
    document.getElementById('obat-action').value = 'create_obat';
    document.getElementById('obat-id').value = '';
    document.getElementById('obat-crud-form').reset();
    document.getElementById('obat-submit-btn').textContent = 'Simpan Obat';
    document.getElementById('obat-cancel-btn').classList.add('hidden');
}
</script>
