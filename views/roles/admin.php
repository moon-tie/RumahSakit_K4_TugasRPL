<?php

declare(strict_types=1);

$poliList   = $storage->getAll('poli');
$poliMap    = $storage->indexBy('poli', 'ID_Poli');
$dokterList = $storage->getAll('dokter');
$pasienList = $storage->getAll('pasien');
$userList   = $storage->getAll('users');
$eventList  = $storage->getAll('events');
$roleCatalog = User::getRoleCatalog();
?>

<!-- KPI Admin -->
<section class="grid grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="healix-card p-5 healix-hover">
        <p class="text-xs font-bold text-blue-700">Master Poliklinik</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($poliList) ?></p>
        <p class="text-[11px] text-slate-500 mt-1">poli.json</p>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Master Dokter</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($dokterList) ?></p>
        <p class="text-[11px] text-slate-500 mt-1">dokter.json</p>
    </div>
    <div class="healix-card p-5 healix-hover border-yellow-200">
        <p class="text-xs font-bold text-slate-800">Akun Pengguna (7 Role)</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($userList) ?></p>
        <p class="text-[11px] text-slate-500 mt-1">users.json</p>
    </div>
    <div class="healix-card-lilac p-5 healix-hover">
        <p class="text-xs font-bold text-violet-700">Event Kesehatan</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-2"><?= count($eventList) ?></p>
        <p class="text-[11px] text-slate-500 mt-1">events.json (Countdown)</p>
    </div>
</section>

<!-- 1. Manajemen Master Poli & Dokter -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Master Poli -->
    <div class="lg:col-span-5 healix-card p-6 space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-bold mb-1">Master Data</span>
                <h2 id="poli-form-title" class="font-display text-lg font-bold text-slate-900">Kelola Poliklinik (poli.json)</h2>
            </div>
        </div>

        <form method="POST" action="dashboard.php" class="flex flex-col sm:flex-row gap-2.5" id="poli-crud-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" id="poli-action" value="create_poli">
            <input type="hidden" name="ID_Poli" id="poli-id" value="">
            <input type="text" name="Nama_Poli" id="poli-nama" required placeholder="Nama Poliklinik baru..." class="flex-1 px-4 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-sm text-slate-900">
            <button type="submit" id="poli-submit-btn" class="px-4 py-2.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 text-xs shadow">
                Tambah Poli
            </button>
            <button type="button" id="poli-cancel-btn" onclick="resetPoliForm()" class="hidden px-3 py-2.5 rounded-2xl font-bold text-slate-700 bg-slate-100 text-xs">
                Batal
            </button>
        </form>

        <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
            <?php foreach ($poliList as $p): ?>
                <div class="flex items-center justify-between gap-2 p-3 rounded-2xl bg-blue-50/50 border border-blue-100">
                    <div>
                        <span class="text-[11px] font-bold text-blue-700"><?= e($p['ID_Poli']) ?></span>
                        <p class="font-bold text-sm text-slate-900"><?= e($p['Nama_Poli']) ?></p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick='editPoli(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-2.5 py-1 rounded-xl bg-white border border-blue-200 text-blue-700 text-xs font-bold">Edit</button>
                        <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus poli <?= e($p['Nama_Poli']) ?>?');">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="delete_poli">
                            <input type="hidden" name="ID_Poli" value="<?= e($p['ID_Poli']) ?>">
                            <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Master Dokter -->
    <div class="lg:col-span-7 healix-card-lilac p-6 space-y-5">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-violet-100 border border-violet-200 text-slate-900 text-xs font-bold mb-1">Master Data</span>
            <h2 id="dokter-form-title" class="font-display text-lg font-bold text-slate-900">Kelola Dokter (dokter.json)</h2>
        </div>

        <form method="POST" action="dashboard.php" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5" id="dokter-crud-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" id="dokter-action" value="create_dokter">
            <input type="hidden" name="ID_Dokter" id="dokter-id" value="">

            <div class="sm:col-span-4">
                <select name="ID_Poli" id="dokter-poli" required class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs font-semibold text-slate-900">
                    <option value="">-- Pilih Poli --</option>
                    <?php foreach ($poliList as $p): ?>
                        <option value="<?= e($p['ID_Poli']) ?>"><?= e($p['Nama_Poli']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-4">
                <input type="text" name="Nama_Dokter" id="dokter-nama" required placeholder="Nama & Gelar Dokter" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div class="sm:col-span-4">
                <input type="text" name="No_Telp" id="dokter-telp" required placeholder="No. Telp (0812-...)" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div class="sm:col-span-12 flex gap-2">
                <button type="submit" id="dokter-submit-btn" class="px-5 py-2.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 text-xs shadow">
                    Simpan Dokter
                </button>
                <button type="button" id="dokter-cancel-btn" onclick="resetDokterForm()" class="hidden px-4 py-2.5 rounded-2xl font-bold text-slate-700 bg-slate-100 text-xs">
                    Batal
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-violet-100 text-xs text-slate-500 uppercase">
                        <th class="py-2.5 pr-3">ID</th>
                        <th class="py-2.5 pr-3">Nama Dokter</th>
                        <th class="py-2.5 pr-3">Poliklinik</th>
                        <th class="py-2.5 pr-3">No. Telp</th>
                        <th class="py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-violet-50">
                    <?php foreach ($dokterList as $d): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-bold text-blue-700 text-xs"><?= e($d['ID_Dokter']) ?></td>
                            <td class="py-2.5 pr-3 font-bold text-slate-900"><?= e($d['Nama_Dokter']) ?></td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-xs font-semibold">
                                    <?= e($poliMap[$d['ID_Poli']]['Nama_Poli'] ?? $d['ID_Poli']) ?>
                                </span>
                            </td>
                            <td class="py-2.5 pr-3 text-xs text-slate-600"><?= e($d['No_Telp']) ?></td>
                            <td class="py-2.5">
                                <div class="flex gap-1.5">
                                    <button type="button" onclick='editDokter(<?= json_encode($d, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-2.5 py-1 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold">Edit</button>
                                    <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus dokter <?= e($d['Nama_Dokter']) ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete_dokter">
                                        <input type="hidden" name="ID_Dokter" value="<?= e($d['ID_Dokter']) ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">Hapus</button>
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

<!-- 2. Manajemen Pengguna (users.json) & Event Kesehatan (events.json) -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Manajemen Pengguna -->
    <div class="lg:col-span-7 healix-card p-6 space-y-5">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold mb-1">Akses 7 Role</span>
            <h2 class="font-display text-lg font-bold text-slate-900">Manajemen Pengguna (users.json)</h2>
        </div>

        <form method="POST" action="dashboard.php" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="create_user">

            <div class="sm:col-span-4">
                <input type="email" name="email" required placeholder="Email baru" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div class="sm:col-span-3">
                <input type="password" name="password" minlength="6" required placeholder="Pass (min 6)" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div class="sm:col-span-3">
                <select name="role" required class="w-full px-3 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs font-semibold text-slate-900">
                    <?php foreach ($roleCatalog as $rKey => $rMeta): ?>
                        <option value="<?= e($rKey) ?>"><?= e($rMeta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2">
                <input type="text" name="ref_id" list="ref-id-options" placeholder="Ref ID" class="w-full px-3 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
                <datalist id="ref-id-options">
                    <?php foreach ($pasienList as $ps): ?>
                        <option value="<?= e($ps['ID_Pasien']) ?>"><?= e($ps['Nama_Pasien']) ?> (Pasien)</option>
                    <?php endforeach; ?>
                    <?php foreach ($dokterList as $dk): ?>
                        <option value="<?= e($dk['ID_Dokter']) ?>"><?= e($dk['Nama_Dokter']) ?> (Dokter)</option>
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="sm:col-span-12">
                <button type="submit" class="px-5 py-2.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 to-blue-500 text-xs shadow">
                    Tambah Akun Pengguna
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-blue-100 text-xs text-slate-500 uppercase">
                        <th class="py-2.5 pr-3">ID</th>
                        <th class="py-2.5 pr-3">Email</th>
                        <th class="py-2.5 pr-3">Role</th>
                        <th class="py-2.5 pr-3">Ref ID</th>
                        <th class="py-2.5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-blue-50">
                    <?php foreach ($userList as $usr): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-bold text-blue-700 text-xs"><?= e($usr['id_user']) ?></td>
                            <td class="py-2.5 pr-3 font-semibold text-slate-900"><?= e($usr['email']) ?></td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2.5 py-0.5 rounded-full bg-violet-100 text-slate-900 text-xs font-bold"><?= e($usr['role']) ?></span>
                            </td>
                            <td class="py-2.5 pr-3 text-xs text-slate-600"><?= e($usr['ref_id'] ?? '-') ?></td>
                            <td class="py-2.5">
                                <?php if ($usr['id_user'] === $currentUser->getIdUser()): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">Aktif</span>
                                <?php else: ?>
                                    <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus akun <?= e($usr['email']) ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="id_user" value="<?= e($usr['id_user']) ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Manajemen Event Countdown -->
    <div class="lg:col-span-5 healix-card-lilac p-6 space-y-5">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-yellow-100 border border-yellow-200 text-slate-900 text-xs font-bold mb-1">Banner Countdown</span>
            <h2 id="event-form-title" class="font-display text-lg font-bold text-slate-900">Kelola Event Kesehatan (events.json)</h2>
        </div>

        <form method="POST" action="dashboard.php" class="space-y-3" id="event-crud-form">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" id="event-action" value="create_event">
            <input type="hidden" name="id_event" id="event-id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Event Kesehatan</label>
                <input type="text" name="judul" id="event-judul" required placeholder="Contoh: Bakti Sosial & Cek Kesehatan Gratis" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi</label>
                <input type="text" name="lokasi" id="event-lokasi" required placeholder="Contoh: Atrium Utama Healix" class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal &amp; Waktu (Countdown Target)</label>
                <input type="datetime-local" name="tanggal_waktu" id="event-tgl" required class="w-full px-3.5 py-2.5 rounded-2xl bg-blue-50/50 border border-blue-200 text-xs text-slate-900">
            </div>
            <div class="flex gap-2">
                <button type="submit" id="event-submit-btn" class="flex-1 py-2.5 rounded-2xl font-bold text-white bg-gradient-to-r from-blue-600 via-blue-500 to-violet-500 text-xs shadow">
                    Simpan Event
                </button>
                <button type="button" id="event-cancel-btn" onclick="resetEventForm()" class="hidden px-4 py-2.5 rounded-2xl font-bold text-slate-700 bg-slate-100 text-xs">
                    Batal
                </button>
            </div>
        </form>

        <div class="space-y-2.5">
            <?php foreach ($eventList as $ev): ?>
                <div class="p-3.5 rounded-2xl bg-white border border-violet-200 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold text-blue-700"><?= e($ev['id_event']) ?></span>
                            <p class="font-bold text-sm text-slate-900"><?= e($ev['judul']) ?></p>
                            <p class="text-xs text-slate-500"><?= e($ev['lokasi']) ?></p>
                            <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-yellow-100 text-slate-900 text-[11px] font-bold">
                                <?= formatTanggal((string) $ev['tanggal_waktu'], true) ?>
                            </span>
                        </div>
                    </div>
                    <div class="flex gap-1.5 pt-1">
                        <button type="button" onclick='editEvent(<?= json_encode($ev, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="px-3 py-1 rounded-xl bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold">Edit</button>
                        <form method="POST" action="dashboard.php" onsubmit="return confirm('Hapus event <?= e($ev['judul']) ?>?');">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="delete_event">
                            <input type="hidden" name="id_event" value="<?= e($ev['id_event']) ?>">
                            <button type="submit" class="px-3 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
function editPoli(item) {
    document.getElementById('poli-form-title').textContent = 'Edit Poli ' + item.ID_Poli;
    document.getElementById('poli-action').value = 'update_poli';
    document.getElementById('poli-id').value = item.ID_Poli;
    document.getElementById('poli-nama').value = item.Nama_Poli;
    document.getElementById('poli-submit-btn').textContent = 'Perbarui';
    document.getElementById('poli-cancel-btn').classList.remove('hidden');
}
function resetPoliForm() {
    document.getElementById('poli-form-title').textContent = 'Kelola Poliklinik (poli.json)';
    document.getElementById('poli-action').value = 'create_poli';
    document.getElementById('poli-id').value = '';
    document.getElementById('poli-crud-form').reset();
    document.getElementById('poli-submit-btn').textContent = 'Tambah Poli';
    document.getElementById('poli-cancel-btn').classList.add('hidden');
}

function editDokter(item) {
    document.getElementById('dokter-form-title').textContent = 'Edit Dokter ' + item.ID_Dokter;
    document.getElementById('dokter-action').value = 'update_dokter';
    document.getElementById('dokter-id').value = item.ID_Dokter;
    document.getElementById('dokter-poli').value = item.ID_Poli;
    document.getElementById('dokter-nama').value = item.Nama_Dokter;
    document.getElementById('dokter-telp').value = item.No_Telp;
    document.getElementById('dokter-submit-btn').textContent = 'Perbarui Dokter';
    document.getElementById('dokter-cancel-btn').classList.remove('hidden');
}
function resetDokterForm() {
    document.getElementById('dokter-form-title').textContent = 'Kelola Dokter (dokter.json)';
    document.getElementById('dokter-action').value = 'create_dokter';
    document.getElementById('dokter-id').value = '';
    document.getElementById('dokter-crud-form').reset();
    document.getElementById('dokter-submit-btn').textContent = 'Simpan Dokter';
    document.getElementById('dokter-cancel-btn').classList.add('hidden');
}

function editEvent(item) {
    document.getElementById('event-form-title').textContent = 'Edit Event ' + item.id_event;
    document.getElementById('event-action').value = 'update_event';
    document.getElementById('event-id').value = item.id_event;
    document.getElementById('event-judul').value = item.judul;
    document.getElementById('event-lokasi').value = item.lokasi;
    document.getElementById('event-tgl').value = (item.tanggal_waktu || '').slice(0, 16);
    document.getElementById('event-submit-btn').textContent = 'Perbarui Event';
    document.getElementById('event-cancel-btn').classList.remove('hidden');
}
function resetEventForm() {
    document.getElementById('event-form-title').textContent = 'Kelola Event Kesehatan (events.json)';
    document.getElementById('event-action').value = 'create_event';
    document.getElementById('event-id').value = '';
    document.getElementById('event-crud-form').reset();
    document.getElementById('event-submit-btn').textContent = 'Simpan Event';
    document.getElementById('event-cancel-btn').classList.add('hidden');
}
</script>
