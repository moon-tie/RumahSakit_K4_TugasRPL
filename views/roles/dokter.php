<?php

declare(strict_types=1);

/** @var Dokter $currentUser */
$idDokterSaya  = (string) ($currentUser->getRefId() ?? '');
$siapDiperiksa = $storage->getEnrichedPendaftaran(null, 'Siap Diperiksa');
$obatList      = $storage->getAll('obat');
$pasienList    = $storage->getAll('pasien');
$riwayatResep  = $storage->getEnrichedResep();

// Filter riwayat pemeriksaan milik dokter yang login (atau semua jika tidak punya ref_id)
$resepDokter = array_values(array_filter(
    $riwayatResep,
    static fn(array $r): bool => $idDokterSaya === '' || $r['ID_Dokter'] === $idDokterSaya
));
?>

<!-- KPI Dokter -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-700">Pasien Siap Diperiksa</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($siapDiperiksa) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">Siap Masuk Poli</span>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Pemeriksaan &amp; Resep Anda</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($resepDokter) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-[11px] font-bold">Tercatat Digital</span>
    </div>
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Obat Tersedia di Farmasi</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($obatList) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[11px] font-bold">Siap Diresepkan</span>
    </div>
</section>

<!-- 1. Daftar Pasien Siap Diperiksa & 2. Form Pemeriksaan + Resep Digital -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Daftar Pasien Siap Diperiksa -->
    <div class="lg:col-span-5 healix-card p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900 mb-1">Antrean Klinik</span>
                <h2 class="font-display text-lg font-bold text-slate-900">Pasien Siap Diperiksa</h2>
            </div>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($siapDiperiksa) ?> Pasien</span>
        </div>

        <?php if (empty($siapDiperiksa)): ?>
            <div class="rounded-2xl bg-blue-50/70 border border-blue-200 p-6 text-center text-xs text-slate-500">
                Belum ada pasien berstatus <strong>Siap Diperiksa</strong>. Petugas pendaftaran dapat mengubah status antrean dari Menunggu menjadi Siap Diperiksa.
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($siapDiperiksa as $reg): ?>
                    <div class="rounded-2xl bg-blue-50/60 border border-blue-200 p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full bg-yellow-100 border border-yellow-200 text-[11px] font-extrabold text-slate-900">
                                    <?= e($reg['ID_Pendaftaran']) ?>
                                </span>
                                <h3 class="font-bold text-base text-slate-900 mt-1"><?= e($reg['Nama_Pasien']) ?></h3>
                                <p class="text-xs text-slate-500">ID_Pasien: <?= e($reg['ID_Pasien']) ?> &bull; <?= formatTanggal($reg['Tgl_Pendaftaran']) ?></p>
                            </div>
                            <?= renderStatusBadge($reg['Status']) ?>
                        </div>
                        <div class="text-xs text-slate-600">
                            <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 font-semibold"><?= e($reg['Nama_Poli']) ?></span>
                            <span class="ml-1.5"><?= e($reg['Nama_Dokter']) ?></span>
                        </div>
                        <button
                            type="button"
                            onclick="pilihPasienPeriksa('<?= e($reg['ID_Pendaftaran']) ?>', '<?= e($reg['ID_Pasien']) ?>', '<?= e($reg['Nama_Pasien']) ?>')"
                            class="w-full py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow hover:shadow-md transition"
                        >
                            Periksa Pasien Ini &rarr;
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Form Pemeriksaan & Resep Digital -->
    <div class="lg:col-span-7 healix-card-lilac p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900 mb-1">Pemeriksaan + Resep</span>
                <h2 class="font-display text-xl font-bold text-slate-900">Form Pemeriksaan &amp; Resep Digital</h2>
            </div>
            <span id="selected-reg-badge" class="hidden px-3 py-1 rounded-full bg-blue-100 text-blue-900 text-xs font-bold"></span>
        </div>

        <form method="POST" action="dashboard.php" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="simpan_pemeriksaan_resep">
            <input type="hidden" name="ID_Pendaftaran" id="exam-reg-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="exam-pasien-id" class="block text-xs font-bold text-slate-700 mb-1.5">Pasien (ID_Pasien)</label>
                    <select name="ID_Pasien" id="exam-pasien-id" required class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
                        <option value="">-- Pilih Pasien --</option>
                        <?php foreach ($pasienList as $p): ?>
                            <option value="<?= e($p['ID_Pasien']) ?>"><?= e($p['Nama_Pasien']) ?> (<?= e($p['ID_Pasien']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="exam-tgl" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Pemeriksaan</label>
                    <input type="date" id="exam-tgl" name="Tgl_Pemeriksaan" value="<?= date('Y-m-d') ?>" required class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
                </div>
            </div>

            <div>
                <label for="exam-diagnosis" class="block text-xs font-bold text-slate-700 mb-1.5">Hasil Diagnosis Klinis</label>
                <textarea id="exam-diagnosis" name="Diagnosis" rows="3" required placeholder="Tuliskan keluhan utama, hasil pemeriksaan fisik, dan diagnosis dokter..." class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900"></textarea>
            </div>

            <!-- Item Obat Resep (detail_resep.json) -->
            <div class="rounded-2xl bg-blue-50/50 border border-blue-200 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-slate-900">Rincian Item Obat (detail_resep.json)</p>
                        <p class="text-[11px] text-slate-500">Tambahkan satu atau beberapa obat beserta dosis dan jumlahnya.</p>
                    </div>
                    <button type="button" onclick="tambahBarisObat()" class="px-3 py-1.5 rounded-xl bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900 hover:bg-violet-200/70 transition">
                        + Tambah Obat
                    </button>
                </div>

                <div id="obat-rows-container" class="space-y-2.5">
                    <div class="obat-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white p-3 rounded-xl border border-blue-100">
                        <div class="sm:col-span-5">
                            <select name="obat_id[]" required class="w-full px-3 py-2 rounded-xl bg-blue-50/50 border border-blue-200 text-xs font-semibold text-slate-900">
                                <option value="">-- Pilih Obat --</option>
                                <?php foreach ($obatList as $ob): ?>
                                    <option value="<?= e($ob['ID_Obat']) ?>"><?= e($ob['Nama_Obat']) ?> (Stok: <?= (int) $ob['Stok'] ?> <?= e($ob['Satuan']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="text" name="dosis[]" required placeholder="Dosis (mis. 3x1 sesudah makan)" class="w-full px-3 py-2 rounded-xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="number" name="jumlah[]" min="1" value="1" required class="w-full px-3 py-2 rounded-xl bg-blue-50/50 border border-blue-200 text-xs font-bold text-slate-900">
                        </div>
                        <div class="sm:col-span-1 text-right">
                            <button type="button" onclick="hapusBarisObat(this)" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100">&times;</button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow-lg shadow-blue-200 hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5">
                Simpan Pemeriksaan &amp; Terbitkan Resep Digital
            </button>
        </form>
    </div>
</section>

<!-- Riwayat Pemeriksaan & Resep yang Diterbitkan -->
<section class="healix-card p-6 space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-display text-lg font-bold text-slate-900">Riwayat Pemeriksaan &amp; Resep Terbit</h3>
        <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-bold text-blue-700"><?= count($resepDokter) ?> Catatan</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                    <th class="py-3 pr-4">ID Resep / Exam</th>
                    <th class="py-3 pr-4">Pasien</th>
                    <th class="py-3 pr-4">Diagnosis</th>
                    <th class="py-3 pr-4">Item Obat</th>
                    <th class="py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-blue-50">
                <?php foreach ($resepDokter as $rsp): ?>
                    <tr class="hover:bg-blue-50/40">
                        <td class="py-3.5 pr-4">
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-900 text-xs font-bold"><?= e($rsp['ID_Resep']) ?></span>
                            <p class="text-[11px] text-slate-500 mt-1"><?= e($rsp['ID_Pemeriksaan']) ?> &bull; <?= formatTanggal($rsp['Tgl_Pemeriksaan']) ?></p>
                        </td>
                        <td class="py-3.5 pr-4">
                            <p class="font-bold text-slate-900"><?= e($rsp['Nama_Pasien']) ?></p>
                            <p class="text-[11px] text-slate-500">ID: <?= e($rsp['ID_Pasien']) ?></p>
                        </td>
                        <td class="py-3.5 pr-4 text-xs font-medium text-slate-700 max-w-xs"><?= e($rsp['Diagnosis']) ?></td>
                        <td class="py-3.5 pr-4 text-xs space-y-1">
                            <?php foreach ($rsp['items'] as $it): ?>
                                <div><strong class="text-slate-900"><?= e($it['Nama_Obat']) ?></strong> &bull; <?= e($it['Dosis']) ?> (<?= (int) $it['Jumlah'] ?>)</div>
                            <?php endforeach; ?>
                        </td>
                        <td class="py-3.5">
                            <?= $rsp['is_paid'] ? renderStatusBadge('Lunas') : renderStatusBadge('Belum Bayar') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
function pilihPasienPeriksa(regId, pasienId, namaPasien) {
    document.getElementById('exam-reg-id').value = regId;
    document.getElementById('exam-pasien-id').value = pasienId;
    const badge = document.getElementById('selected-reg-badge');
    badge.textContent = 'Antrean: ' + regId + ' (' + namaPasien + ')';
    badge.classList.remove('hidden');
    document.getElementById('exam-diagnosis').focus();
}

function tambahBarisObat() {
    const container = document.getElementById('obat-rows-container');
    const firstRow = container.querySelector('.obat-row');
    const clone = firstRow.cloneNode(true);
    clone.querySelector('select').value = '';
    clone.querySelector('input[type="text"]').value = '';
    clone.querySelector('input[type="number"]').value = '1';
    container.appendChild(clone);
}

function hapusBarisObat(btn) {
    const container = document.getElementById('obat-rows-container');
    const rows = container.querySelectorAll('.obat-row');
    if (rows.length > 1) {
        btn.closest('.obat-row').remove();
    }
}
</script>
