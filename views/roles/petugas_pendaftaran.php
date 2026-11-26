<?php

declare(strict_types=1);

$pendaftaranList = $storage->getEnrichedPendaftaran();
$dokterList      = $storage->getAll('dokter');
$dokterMap       = $storage->indexBy('dokter', 'ID_Dokter');
$poliMap         = $storage->indexBy('poli', 'ID_Poli');
$jadwalList      = $storage->getAll('jadwal');

$countMenunggu = count(array_filter($pendaftaranList, static fn(array $r): bool => $r['Status'] === 'Menunggu'));
$countSiap     = count(array_filter($pendaftaranList, static fn(array $r): bool => $r['Status'] === 'Siap Diperiksa'));
$countSelesai  = count(array_filter($pendaftaranList, static fn(array $r): bool => $r['Status'] === 'Selesai'));
?>

<!-- KPI Ringkasan Antrean & Jadwal -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-700">Antrean Menunggu</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= $countMenunggu ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">Perlu Validasi</span>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Siap Diperiksa Dokter</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= $countSiap ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-[11px] font-bold">Menunggu Poli</span>
    </div>
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Pemeriksaan Selesai</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= $countSelesai ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[11px] font-bold">Tercatat</span>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Total Jadwal Praktik</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($jadwalList) ?></p>
        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-800 text-[11px] font-bold"><?= count($dokterList) ?> Dokter Aktif</span>
    </div>
</section>

<!-- 1. Manajemen Antrean Pendaftaran -->
<section class="healix-card p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900 mb-1">Alur Antrean</span>
            <h2 class="font-display text-xl font-bold text-slate-900">Manajemen Antrean Pendaftaran Pasien</h2>
        </div>
        <span class="text-xs text-slate-500">Ubah status: <strong>Menunggu &rarr; Siap Diperiksa &rarr; Selesai</strong></span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                    <th class="py-3 pr-4">ID Reg</th>
                    <th class="py-3 pr-4">Pasien</th>
                    <th class="py-3 pr-4">Poli &amp; Dokter</th>
                    <th class="py-3 pr-4">Tanggal</th>
                    <th class="py-3 pr-4">Status Saat Ini</th>
                    <th class="py-3">Aksi Ubah Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-blue-50">
                <?php foreach ($pendaftaranList as $reg): ?>
                    <tr class="hover:bg-blue-50/40">
                        <td class="py-3.5 pr-4">
                            <span class="px-2.5 py-1 rounded-xl bg-yellow-100 border border-yellow-200 text-xs font-extrabold text-slate-900">
                                <?= e($reg['ID_Pendaftaran']) ?>
                            </span>
                        </td>
                        <td class="py-3.5 pr-4">
                            <p class="font-bold text-slate-900"><?= e($reg['Nama_Pasien']) ?></p>
                            <p class="text-[11px] text-slate-500">ID: <?= e($reg['ID_Pasien']) ?></p>
                        </td>
                        <td class="py-3.5 pr-4">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-xs font-bold"><?= e($reg['Nama_Poli']) ?></span>
                            <p class="text-xs text-slate-700 font-semibold mt-1"><?= e($reg['Nama_Dokter']) ?></p>
                        </td>
                        <td class="py-3.5 pr-4 text-xs font-semibold"><?= formatTanggal($reg['Tgl_Pendaftaran']) ?></td>
                        <td class="py-3.5 pr-4"><?= renderStatusBadge($reg['Status']) ?></td>
                        <td class="py-3.5">
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach (['Menunggu', 'Siap Diperiksa', 'Selesai'] as $st): ?>
                                    <?php if ($reg['Status'] !== $st): ?>
                                        <form method="POST" action="dashboard.php" class="inline">
                                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="action" value="update_status_pendaftaran">
                                            <input type="hidden" name="ID_Pendaftaran" value="<?= e($reg['ID_Pendaftaran']) ?>">
                                            <input type="hidden" name="Status" value="<?= e($st) ?>">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $st === 'Siap Diperiksa' ? 'bg-gradient-to-r from-blue-600 to-blue-500 text-white shadow-sm' : ($st === 'Selesai' ? 'bg-violet-100 text-slate-900 border border-violet-200 hover:bg-violet-200' : 'bg-yellow-100 text-slate-900 border border-yellow-200 hover:bg-yellow-200') ?>">
                                                Set <?= e($st) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- 2. Manajemen Jadwal Dokter (CRUD jadwal.json) -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 healix-card-lilac p-6 space-y-4">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-xs font-bold text-slate-900 mb-1">CRUD jadwal.json</span>
            <h3 id="jadwal-form-title" class="font-display text-lg font-bold text-slate-900">Tambah Jadwal Dokter</h3>
        </div>

        <form method="POST" action="dashboard.php" class="space-y-3.5" id="jadwal-crud-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" id="jadwal-action" value="create_jadwal">
            <input type="hidden" name="ID_Jadwal" id="jadwal-id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Dokter (ID_Dokter)</label>
                <select name="ID_Dokter" id="jadwal-dokter" required class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
                    <option value="">-- Pilih Dokter --</option>
                    <?php foreach ($dokterList as $d): ?>
                        <?php $pName = $poliMap[$d['ID_Poli']]['Nama_Poli'] ?? '-'; ?>
                        <option value="<?= e($d['ID_Dokter']) ?>"><?= e($d['Nama_Dokter']) ?> (<?= e($pName) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Hari Praktik</label>
                <input type="text" name="Hari" id="jadwal-hari" required placeholder="Contoh: Senin & Kamis" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jam Praktik</label>
                <input type="text" name="Jam" id="jadwal-jam" required placeholder="Contoh: 09:00 - 13:00" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ruang Praktik</label>
                <input type="text" name="Ruang" id="jadwal-ruang" required placeholder="Contoh: Ruang Helix A-102" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            </div>

            <div class="flex gap-2 pt-1">
                <button type="submit" id="jadwal-submit-btn" class="flex-1 py-3 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 shadow hover:shadow-md transition text-sm">
                    Simpan Jadwal
                </button>
                <button type="button" id="jadwal-cancel-btn" onclick="resetJadwalForm()" class="hidden px-4 py-3 rounded-2xl font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 text-xs">
                    Batal
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-8 healix-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Daftar Jadwal Praktik Dokter</h3>
            <span class="px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-xs font-bold text-blue-700"><?= count($jadwalList) ?> Jadwal</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                        <th class="py-3 pr-3">ID</th>
                        <th class="py-3 pr-3">Dokter</th>
                        <th class="py-3 pr-3">Hari &amp; Jam</th>
                        <th class="py-3 pr-3">Ruang</th>
                        <th class="py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50">
                    <?php foreach ($jadwalList as $j): ?>
                        <?php
                        $dok = $dokterMap[$j['ID_Dokter']] ?? null;
                        $pName = $dok ? ($poliMap[$dok['ID_Poli']]['Nama_Poli'] ?? '-') : '-';
                        ?>
                        <tr class="hover:bg-blue-50/40">
                            <td class="py-3 pr-3 font-bold text-blue-700 text-xs"><?= e($j['ID_Jadwal']) ?></td>
                            <td class="py-3 pr-3">
                                <p class="font-bold text-slate-900 text-xs sm:text-sm"><?= e($dok['Nama_Dokter'] ?? $j['ID_Dokter']) ?></p>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-violet-100 text-[10px] font-bold text-slate-900"><?= e($pName) ?></span>
                            </td>
                            <td class="py-3 pr-3 text-xs">
                                <p class="font-bold text-slate-900"><?= e($j['Hari']) ?></p>
                                <p class="text-slate-500"><?= e($j['Jam']) ?></p>
                            </td>
                            <td class="py-3 pr-3">
                                <span class="px-2.5 py-1 rounded-xl bg-yellow-100 border border-yellow-200 text-xs font-bold text-slate-900"><?= e($j['Ruang']) ?></span>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onclick='editJadwal(<?= json_encode($j, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-3 py-1.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold hover:bg-blue-100"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus jadwal <?= e($j['ID_Jadwal']) ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete_jadwal">
                                        <input type="hidden" name="ID_Jadwal" value="<?= e($j['ID_Jadwal']) ?>">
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
function editJadwal(item) {
    document.getElementById('jadwal-form-title').textContent = 'Edit Jadwal ' + item.ID_Jadwal;
    document.getElementById('jadwal-action').value = 'update_jadwal';
    document.getElementById('jadwal-id').value = item.ID_Jadwal;
    document.getElementById('jadwal-dokter').value = item.ID_Dokter;
    document.getElementById('jadwal-hari').value = item.Hari;
    document.getElementById('jadwal-jam').value = item.Jam;
    document.getElementById('jadwal-ruang').value = item.Ruang;
    document.getElementById('jadwal-submit-btn').textContent = 'Perbarui Jadwal';
    document.getElementById('jadwal-cancel-btn').classList.remove('hidden');
    document.getElementById('jadwal-crud-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function resetJadwalForm() {
    document.getElementById('jadwal-form-title').textContent = 'Tambah Jadwal Dokter';
    document.getElementById('jadwal-action').value = 'create_jadwal';
    document.getElementById('jadwal-id').value = '';
    document.getElementById('jadwal-crud-form').reset();
    document.getElementById('jadwal-submit-btn').textContent = 'Simpan Jadwal';
    document.getElementById('jadwal-cancel-btn').classList.add('hidden');
}
</script>
