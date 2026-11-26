<?php

declare(strict_types=1);

/** @var Pasien $currentUser */
$idPasien   = (string) ($currentUser->getRefId() ?? '');
$pasienData = $currentUser->getProfile();

$poliList       = $storage->getAll('poli');
$dokterWithJdw  = $storage->getDokterWithJadwal();
$myPendaftaran  = $storage->getEnrichedPendaftaran($idPasien);
$myPemeriksaan  = array_reverse($storage->where('pemeriksaan', 'ID_Pasien', $idPasien));
$myResepList    = $storage->getEnrichedResep($idPasien);
$myPembayaran   = array_reverse($storage->where('pembayaran', 'ID_Pasien', $idPasien));
$dokterMap      = $storage->indexBy('dokter', 'ID_Dokter');

$unpaidResep = array_values(array_filter($myResepList, static fn(array $r): bool => !$r['is_paid']));
?>

<!-- Ringkasan Identitas & KPI Pasien -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">Kartu Pasien Digital</p>
        <p class="font-bold text-lg text-slate-900 mt-1"><?= e($pasienData['Nama_Pasien'] ?? $currentUser->getDisplayName()) ?></p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-extrabold text-slate-900">
                ID: <?= e($idPasien) ?>
            </span>
        </div>
        <p class="text-xs text-slate-500 mt-2"><?= e($pasienData['Alamat'] ?? '-') ?></p>
    </div>

    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Total Kunjungan Poli</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($myPendaftaran) ?></p>
        <p class="text-xs text-slate-500 mt-1">Riwayat pendaftaran berobat</p>
    </div>

    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Hasil Pemeriksaan &amp; Resep</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($myResepList) ?></p>
        <p class="text-xs text-slate-500 mt-1"><?= count($myPemeriksaan) ?> catatan diagnosis dokter</p>
    </div>

    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-800">Tagihan Resep Belum Lunas</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($unpaidResep) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= count($unpaidResep) > 0 ? 'bg-yellow-200 text-slate-900' : 'bg-blue-50 text-blue-700' ?>">
            <?= count($unpaidResep) > 0 ? 'Menunggu Pembayaran' : 'Semua Tagihan Lunas' ?>
        </span>
    </div>
</section>

<!-- Form Pendaftaran Berobat & Pembayaran Mandiri -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- 1. Form Pendaftaran Berobat -->
    <div class="lg:col-span-6 healix-card p-6 space-y-5">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900 mb-1">Langkah 1</span>
                <h2 class="font-display text-xl font-bold text-slate-900">Form Pendaftaran Berobat</h2>
            </div>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900">Status Awal: Menunggu</span>
        </div>

        <form method="POST" action="dashboard.php" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="daftar_berobat">

            <div>
                <label for="pasien_poli" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Poliklinik (ID_Poli)</label>
                <select id="pasien_poli" name="ID_Poli" required class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <option value="">-- Pilih Poliklinik --</option>
                    <?php foreach ($poliList as $poli): ?>
                        <option value="<?= e($poli['ID_Poli']) ?>"><?= e($poli['ID_Poli']) ?> — <?= e($poli['Nama_Poli']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="pasien_dokter" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Dokter (ID_Dokter)</label>
                <select id="pasien_dokter" name="ID_Dokter" required class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <option value="">-- Pilih Dokter --</option>
                </select>
            </div>

            <!-- Info Jadwal Praktik Otomatis -->
            <div id="jadwal-preview-box" class="rounded-2xl bg-violet-50/80 border border-violet-200 p-4 space-y-2 hidden">
                <p class="text-xs font-bold text-slate-900">Informasi Jadwal Praktik (Hari, Jam, Ruang):</p>
                <div id="jadwal-preview-list" class="space-y-1.5 text-xs"></div>
            </div>

            <div>
                <label for="tgl_pendaftaran" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Rencana Berobat</label>
                <input type="date" id="tgl_pendaftaran" name="Tgl_Pendaftaran" value="<?= date('Y-m-d') ?>" required class="w-full px-4 py-3 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow-lg shadow-blue-200 hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5">
                Kirim Pendaftaran Antrean
            </button>
        </form>
    </div>

    <!-- 2. Form Pembayaran Mandiri -->
    <div class="lg:col-span-6 healix-card-lilac p-6 space-y-5">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900 mb-1">Billing Mandiri</span>
                <h2 class="font-display text-xl font-bold text-slate-900">Pembayaran Resep Digital</h2>
            </div>
            <span class="px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900"><?= count($unpaidResep) ?> Tagihan</span>
        </div>

        <?php if (empty($unpaidResep)): ?>
            <div class="rounded-2xl bg-blue-50/80 border border-blue-200 p-6 text-center space-y-2">
                <span class="inline-block px-3 py-1 rounded-full bg-yellow-200 text-slate-900 text-xs font-bold">Lunas</span>
                <p class="font-bold text-sm text-slate-900">Tidak ada tagihan resep yang belum dibayar.</p>
                <p class="text-xs text-slate-500">Seluruh resep Anda sudah lunas dan siap dilayani oleh bagian farmasi.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($unpaidResep as $ur): ?>
                    <div class="rounded-2xl bg-white border border-violet-200 p-4 space-y-3 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-xs font-bold"><?= e($ur['ID_Resep']) ?></span>
                                <span class="text-xs text-slate-500 ml-2"><?= formatTanggal($ur['Tgl_Resep']) ?> &bull; <?= e($ur['Nama_Dokter']) ?></span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-yellow-200 text-slate-900 text-xs font-extrabold">
                                Total: <?= formatRupiah((int) $ur['total_tagihan']) ?>
                            </span>
                        </div>

                        <p class="text-xs text-slate-600"><strong>Diagnosis:</strong> <?= e($ur['Diagnosis']) ?></p>

                        <div class="rounded-xl bg-blue-50/60 border border-blue-100 p-3 space-y-1.5 text-xs">
                            <?php foreach ($ur['items'] as $it): ?>
                                <div class="flex items-center justify-between gap-2">
                                    <span><?= e($it['Nama_Obat']) ?> <span class="text-slate-500">(<?= e($it['Dosis']) ?>) &times; <?= (int) $it['Jumlah'] ?></span></span>
                                    <span class="font-bold text-slate-900"><?= formatRupiah((int) $it['Subtotal']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form method="POST" action="dashboard.php" class="flex flex-col sm:flex-row gap-2.5 pt-1">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="bayar_resep">
                            <input type="hidden" name="ID_Resep" value="<?= e($ur['ID_Resep']) ?>">
                            <select name="metode_bayar" required class="flex-1 px-3.5 py-2.5 rounded-xl bg-blue-50/60 border border-blue-200 text-xs font-semibold text-slate-900">
                                <option value="QRIS">QRIS Instant</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="Tunai">Tunai di Loket</option>
                            </select>
                            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 shadow hover:shadow-md transition">
                                Bayar <?= formatRupiah((int) $ur['total_tagihan']) ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Riwayat Medis, Pendaftaran, Resep & Pembayaran -->
<section class="space-y-6">
    <!-- Daftar Pendaftaran -->
    <div class="healix-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Riwayat Pendaftaran Poli &amp; Antrean</h3>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($myPendaftaran) ?> Catatan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                        <th class="py-3 pr-4">No. Antrean</th>
                        <th class="py-3 pr-4">Tanggal</th>
                        <th class="py-3 pr-4">Poliklinik</th>
                        <th class="py-3 pr-4">Dokter</th>
                        <th class="py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50">
                    <?php if (empty($myPendaftaran)): ?>
                        <tr><td colspan="5" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat pendaftaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($myPendaftaran as $reg): ?>
                            <tr class="hover:bg-blue-50/40">
                                <td class="py-3 pr-4">
                                    <span class="px-2.5 py-1 rounded-xl bg-yellow-100 border border-yellow-200 text-xs font-extrabold text-slate-900"><?= e($reg['ID_Pendaftaran']) ?></span>
                                </td>
                                <td class="py-3 pr-4 text-xs font-semibold"><?= formatTanggal($reg['Tgl_Pendaftaran']) ?></td>
                                <td class="py-3 pr-4">
                                    <span class="px-2.5 py-1 rounded-full bg-violet-100 text-xs font-bold text-slate-900"><?= e($reg['Nama_Poli']) ?></span>
                                </td>
                                <td class="py-3 pr-4 font-semibold text-slate-900"><?= e($reg['Nama_Dokter']) ?></td>
                                <td class="py-3"><?= renderStatusBadge($reg['Status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Pemeriksaan, Resep & Detail Obat -->
    <div class="healix-card-lilac p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Riwayat Pemeriksaan, Diagnosis &amp; Resep Obat</h3>
            <span class="px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900"><?= count($myResepList) ?> Resep</span>
        </div>

        <?php if (empty($myResepList)): ?>
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada riwayat pemeriksaan maupun resep digital.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($myResepList as $rsp): ?>
                    <div class="rounded-2xl bg-white border border-blue-200 p-5 space-y-3 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-2.5 py-1 rounded-xl bg-blue-100 text-blue-900 text-xs font-extrabold"><?= e($rsp['ID_Resep']) ?></span>
                                <span class="text-xs text-slate-500 ml-1.5"><?= e($rsp['ID_Pemeriksaan']) ?> &bull; <?= formatTanggal($rsp['Tgl_Pemeriksaan']) ?></span>
                            </div>
                            <?= $rsp['is_paid'] ? renderStatusBadge('Lunas') : renderStatusBadge('Belum Bayar') ?>
                        </div>

                        <div>
                            <p class="text-xs text-slate-500"><?= e($rsp['Nama_Poli']) ?> &bull; <strong class="text-slate-900"><?= e($rsp['Nama_Dokter']) ?></strong></p>
                            <p class="text-sm font-bold text-slate-900 mt-1">Diagnosis: <?= e($rsp['Diagnosis']) ?></p>
                        </div>

                        <div class="rounded-xl bg-blue-50/70 border border-blue-100 p-3 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Rincian Obat</p>
                            <?php foreach ($rsp['items'] as $it): ?>
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <div>
                                        <span class="font-bold text-slate-900"><?= e($it['Nama_Obat']) ?></span>
                                        <span class="text-slate-500"> &bull; <?= e($it['Dosis']) ?> (<?= (int) $it['Jumlah'] ?> <?= e($it['Satuan']) ?> @ <?= formatRupiah((int) $it['Harga']) ?>)</span>
                                    </div>
                                    <span class="font-bold text-slate-900 shrink-0"><?= formatRupiah((int) $it['Subtotal']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                            <span>Status Obat: <?= renderStatusBadge($rsp['Status_Obat']) ?></span>
                            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 font-extrabold text-slate-900">
                                Total: <?= formatRupiah((int) $rsp['total_tagihan']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Pembayaran -->
    <div class="healix-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Riwayat Transaksi Pembayaran</h3>
            <span class="px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= count($myPembayaran) ?> Transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                        <th class="py-3 pr-4">ID Bayar</th>
                        <th class="py-3 pr-4">ID Resep</th>
                        <th class="py-3 pr-4">Tanggal Bayar</th>
                        <th class="py-3 pr-4">Metode</th>
                        <th class="py-3">Total Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50">
                    <?php if (empty($myPembayaran)): ?>
                        <tr><td colspan="5" class="py-6 text-center text-xs text-slate-400">Belum ada transaksi pembayaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($myPembayaran as $pay): ?>
                            <tr class="hover:bg-blue-50/40">
                                <td class="py-3 pr-4 font-bold text-blue-700"><?= e($pay['id_pembayaran']) ?></td>
                                <td class="py-3 pr-4 font-semibold"><?= e($pay['ID_Resep']) ?></td>
                                <td class="py-3 pr-4 text-xs"><?= formatTanggal($pay['tgl_bayar']) ?></td>
                                <td class="py-3 pr-4">
                                    <span class="px-2.5 py-1 rounded-full bg-violet-100 text-xs font-semibold text-slate-900"><?= e($pay['metode_bayar']) ?></span>
                                </td>
                                <td class="py-3">
                                    <span class="px-3 py-1 rounded-full bg-yellow-200 text-slate-900 text-xs font-extrabold"><?= formatRupiah((int) $pay['total_bayar']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
(function () {
    const dokterData = <?= json_encode($dokterWithJdw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const poliSelect = document.getElementById('pasien_poli');
    const dokterSelect = document.getElementById('pasien_dokter');
    const jadwalBox = document.getElementById('jadwal-preview-box');
    const jadwalList = document.getElementById('jadwal-preview-list');

    if (!poliSelect || !dokterSelect) return;

    poliSelect.addEventListener('change', function () {
        const selectedPoli = this.value;
        dokterSelect.innerHTML = '<option value="">-- Pilih Dokter --</option>';
        jadwalBox.classList.add('hidden');
        jadwalList.innerHTML = '';

        dokterData.forEach(function (dok) {
            if (dok.ID_Poli === selectedPoli) {
                const opt = document.createElement('option');
                opt.value = dok.ID_Dokter;
                opt.textContent = dok.Nama_Dokter + ' (' + dok.ID_Dokter + ')';
                dokterSelect.appendChild(opt);
            }
        });
    });

    dokterSelect.addEventListener('change', function () {
        const selectedDokter = this.value;
        jadwalList.innerHTML = '';
        if (!selectedDokter) {
            jadwalBox.classList.add('hidden');
            return;
        }
        const doc = dokterData.find(function (d) { return d.ID_Dokter === selectedDokter; });
        if (!doc || !doc.jadwal || doc.jadwal.length === 0) {
            jadwalList.innerHTML = '<p class="text-slate-500">Belum ada jadwal praktik tercatat.</p>';
        } else {
            doc.jadwal.forEach(function (j) {
                const row = document.createElement('div');
                row.className = 'flex flex-wrap items-center justify-between gap-2 bg-white px-3 py-2 rounded-xl border border-violet-100';
                row.innerHTML = '<span class="font-bold text-slate-900">' + j.Hari + '</span>'
                    + '<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-semibold">' + j.Jam + '</span>'
                    + '<span class="px-2 py-0.5 rounded-full bg-yellow-100 text-slate-900 font-semibold">' + j.Ruang + '</span>';
                jadwalList.appendChild(row);
            });
        }
        jadwalBox.classList.remove('hidden');
    });
})();
</script>
