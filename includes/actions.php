<?php

declare(strict_types=1);

/**
 * Dispatcher seluruh aksi POST pada dashboard.php dengan otorisasi OOP User::canPerform()
 * dan pola Post-Redirect-Get (PRG).
 */
function handleDashboardAction(User $currentUser, JsonStorage $storage): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = trim((string) ($_POST['action'] ?? ''));
    if ($action === '') {
        return;
    }

    if (!verifyCsrf()) {
        setFlash('error', 'Token keamanan formulir tidak valid. Silakan coba lagi.');
        redirectTo('dashboard.php');
    }

    if (!$currentUser->canPerform($action)) {
        setFlash('error', 'Akses ditolak: Role ' . $currentUser->getRoleLabel() . ' tidak memiliki izin untuk aksi ini.');
        redirectTo('dashboard.php');
    }

    switch ($action) {
        // ==========================================
        // 1. PASIEN ACTIONS
        // ==========================================
        case 'daftar_berobat':
            $idPasien = (string) ($currentUser->getRefId() ?? '');
            $idPoli   = trim((string) ($_POST['ID_Poli'] ?? ''));
            $idDokter = trim((string) ($_POST['ID_Dokter'] ?? ''));
            $tgl      = trim((string) ($_POST['Tgl_Pendaftaran'] ?? date('Y-m-d')));

            $pasien = $storage->findBy('pasien', 'ID_Pasien', $idPasien);
            $poli   = $storage->findBy('poli', 'ID_Poli', $idPoli);
            $dokter = $storage->findBy('dokter', 'ID_Dokter', $idDokter);

            if ($pasien === null || $poli === null || $dokter === null) {
                setFlash('error', 'Data pasien, poliklinik, atau dokter tidak valid.');
                redirectTo('dashboard.php');
            }
            if ((string) $dokter['ID_Poli'] !== $idPoli) {
                setFlash('error', 'Dokter yang dipilih tidak terdaftar pada poliklinik tersebut.');
                redirectTo('dashboard.php');
            }

            $newId = $storage->generateNextId('pendaftaran', 'ID_Pendaftaran', 'REG');
            $storage->insert('pendaftaran', [
                'ID_Pendaftaran'  => $newId,
                'ID_Pasien'       => $idPasien,
                'ID_Poli'         => $idPoli,
                'ID_Dokter'       => $idDokter,
                'Tgl_Pendaftaran' => $tgl !== '' ? $tgl : date('Y-m-d'),
                'Status'          => 'Menunggu',
            ]);

            setFlash('success', "Pendaftaran {$newId} berhasil dikirim dengan status Menunggu.");
            redirectTo('dashboard.php');

        case 'bayar_resep':
            $idPasien    = (string) ($currentUser->getRefId() ?? '');
            $idResep     = trim((string) ($_POST['ID_Resep'] ?? ''));
            $metodeBayar = trim((string) ($_POST['metode_bayar'] ?? 'QRIS'));

            $resepList = $storage->getEnrichedResep($idPasien);
            $targetResep = null;
            foreach ($resepList as $r) {
                if ($r['ID_Resep'] === $idResep) {
                    $targetResep = $r;
                    break;
                }
            }

            if ($targetResep === null) {
                setFlash('error', 'Resep tidak ditemukan untuk akun pasien Anda.');
                redirectTo('dashboard.php');
            }
            if ($targetResep['is_paid']) {
                setFlash('error', "Resep {$idResep} sudah dibayar sebelumnya.");
                redirectTo('dashboard.php');
            }

            $allowedMethods = ['Transfer Bank', 'QRIS', 'Tunai'];
            if (!in_array($metodeBayar, $allowedMethods, true)) {
                $metodeBayar = 'QRIS';
            }

            $newPayId = $storage->generateNextId('pembayaran', 'id_pembayaran', 'PAY');
            $total    = (int) $targetResep['total_tagihan'];

            $storage->insert('pembayaran', [
                'id_pembayaran' => $newPayId,
                'ID_Pasien'     => $idPasien,
                'ID_Resep'      => $idResep,
                'tgl_bayar'     => date('Y-m-d'),
                'total_bayar'   => $total,
                'metode_bayar'  => $metodeBayar,
            ]);

            setFlash('success', "Pembayaran {$newPayId} untuk Resep {$idResep} sebesar " . formatRupiah($total) . " ({$metodeBayar}) berhasil dicatat.");
            redirectTo('dashboard.php');

        // ==========================================
        // 2. PETUGAS PENDAFTARAN ACTIONS
        // ==========================================
        case 'update_status_pendaftaran':
            $idPendaftaran = trim((string) ($_POST['ID_Pendaftaran'] ?? ''));
            $status        = trim((string) ($_POST['Status'] ?? ''));
            $allowedStatus = ['Menunggu', 'Siap Diperiksa', 'Selesai'];

            if (!in_array($status, $allowedStatus, true)) {
                setFlash('error', 'Status pendaftaran tidak valid.');
                redirectTo('dashboard.php');
            }

            if (!$storage->updateBy('pendaftaran', 'ID_Pendaftaran', $idPendaftaran, ['Status' => $status])) {
                setFlash('error', 'Data pendaftaran tidak ditemukan.');
                redirectTo('dashboard.php');
            }

            setFlash('success', "Status pendaftaran {$idPendaftaran} diperbarui menjadi \"{$status}\".");
            redirectTo('dashboard.php');

        case 'create_jadwal':
        case 'update_jadwal':
            $idDokter = trim((string) ($_POST['ID_Dokter'] ?? ''));
            $hari     = trim((string) ($_POST['Hari'] ?? ''));
            $jam      = trim((string) ($_POST['Jam'] ?? ''));
            $ruang    = trim((string) ($_POST['Ruang'] ?? ''));

            if ($storage->findBy('dokter', 'ID_Dokter', $idDokter) === null || $hari === '' || $jam === '' || $ruang === '') {
                setFlash('error', 'Dokter, hari, jam, dan ruang praktik wajib diisi dengan benar.');
                redirectTo('dashboard.php');
            }

            if ($action === 'create_jadwal') {
                $newJadwalId = $storage->generateNextId('jadwal', 'ID_Jadwal', 'JDW');
                $storage->insert('jadwal', [
                    'ID_Jadwal' => $newJadwalId,
                    'ID_Dokter' => $idDokter,
                    'Hari'      => $hari,
                    'Jam'       => $jam,
                    'Ruang'     => $ruang,
                ]);
                setFlash('success', "Jadwal praktik {$newJadwalId} berhasil ditambahkan.");
            } else {
                $idJadwal = trim((string) ($_POST['ID_Jadwal'] ?? ''));
                $storage->updateBy('jadwal', 'ID_Jadwal', $idJadwal, [
                    'ID_Dokter' => $idDokter,
                    'Hari'      => $hari,
                    'Jam'       => $jam,
                    'Ruang'     => $ruang,
                ]);
                setFlash('success', "Jadwal praktik {$idJadwal} berhasil diperbarui.");
            }
            redirectTo('dashboard.php');

        case 'delete_jadwal':
            $idJadwal = trim((string) ($_POST['ID_Jadwal'] ?? ''));
            if ($storage->deleteBy('jadwal', 'ID_Jadwal', $idJadwal)) {
                setFlash('success', "Jadwal {$idJadwal} berhasil dihapus.");
            } else {
                setFlash('error', 'Jadwal tidak ditemukan.');
            }
            redirectTo('dashboard.php');

        // ==========================================
        // 3. DOKTER ACTIONS
        // ==========================================
        case 'simpan_pemeriksaan_resep':
            $idPendaftaran  = trim((string) ($_POST['ID_Pendaftaran'] ?? ''));
            $idPasien       = trim((string) ($_POST['ID_Pasien'] ?? ''));
            $tglPemeriksaan = trim((string) ($_POST['Tgl_Pemeriksaan'] ?? date('Y-m-d')));
            $diagnosis      = trim((string) ($_POST['Diagnosis'] ?? ''));

            $obatIds = $_POST['obat_id'] ?? [];
            $dosisLs = $_POST['dosis'] ?? [];
            $jumlahs = $_POST['jumlah'] ?? [];

            $idDokter = (string) ($currentUser->getRefId() ?? '');
            if ($idPendaftaran !== '') {
                $reg = $storage->findBy('pendaftaran', 'ID_Pendaftaran', $idPendaftaran);
                if ($reg !== null) {
                    $idPasien = (string) $reg['ID_Pasien'];
                    if ($idDokter === '') {
                        $idDokter = (string) $reg['ID_Dokter'];
                    }
                }
            }

            if ($storage->findBy('pasien', 'ID_Pasien', $idPasien) === null || $idDokter === '' || $diagnosis === '') {
                setFlash('error', 'Pasien dan diagnosis pemeriksaan wajib diisi.');
                redirectTo('dashboard.php');
            }

            $obatMap = $storage->indexBy('obat', 'ID_Obat');
            $detailItems = [];
            if (is_array($obatIds)) {
                foreach ($obatIds as $idx => $oid) {
                    $oid = trim((string) $oid);
                    $dosis = trim((string) ($dosisLs[$idx] ?? ''));
                    $jml = (int) ($jumlahs[$idx] ?? 0);
                    if ($oid !== '' && isset($obatMap[$oid]) && $jml > 0) {
                        $detailItems[] = [
                            'ID_Obat' => $oid,
                            'Dosis'   => $dosis !== '' ? $dosis : '3x1 sesudah makan',
                            'Jumlah'  => $jml,
                        ];
                    }
                }
            }

            if (empty($detailItems)) {
                setFlash('error', 'Minimal tambahkan 1 item obat dengan jumlah lebih dari 0.');
                redirectTo('dashboard.php');
            }

            $newExamId  = $storage->generateNextId('pemeriksaan', 'ID_Pemeriksaan', 'EXM');
            $newResepId = $storage->generateNextId('resep', 'ID_Resep', 'RSP');

            $storage->insert('pemeriksaan', [
                'ID_Pemeriksaan'  => $newExamId,
                'ID_Pasien'       => $idPasien,
                'ID_Dokter'       => $idDokter,
                'Tgl_Pemeriksaan' => $tglPemeriksaan !== '' ? $tglPemeriksaan : date('Y-m-d'),
                'Diagnosis'       => $diagnosis,
            ]);

            $storage->insert('resep', [
                'ID_Resep'       => $newResepId,
                'ID_Pemeriksaan' => $newExamId,
                'Tgl_Resep'      => $tglPemeriksaan !== '' ? $tglPemeriksaan : date('Y-m-d'),
                'Status_Obat'    => 'Menunggu',
                'Tgl_Diserahkan' => null,
            ]);

            foreach ($detailItems as $item) {
                $storage->insert('detail_resep', [
                    'ID_Resep' => $newResepId,
                    'ID_Obat'  => $item['ID_Obat'],
                    'Dosis'    => $item['Dosis'],
                    'Jumlah'   => $item['Jumlah'],
                ]);
            }

            if ($idPendaftaran !== '') {
                $storage->updateBy('pendaftaran', 'ID_Pendaftaran', $idPendaftaran, ['Status' => 'Selesai']);
            }

            setFlash('success', "Pemeriksaan {$newExamId} & Resep Digital {$newResepId} (" . count($detailItems) . " item obat) berhasil diterbitkan.");
            redirectTo('dashboard.php');

        // ==========================================
        // 4. KASIR ACTIONS
        // ==========================================
        case 'catat_pembayaran':
            $idResep     = trim((string) ($_POST['ID_Resep'] ?? ''));
            $metodeBayar = trim((string) ($_POST['metode_bayar'] ?? 'Tunai'));
            $tglBayar    = trim((string) ($_POST['tgl_bayar'] ?? date('Y-m-d')));

            $targetResep = null;
            foreach ($storage->getEnrichedResep() as $r) {
                if ($r['ID_Resep'] === $idResep) {
                    $targetResep = $r;
                    break;
                }
            }

            if ($targetResep === null) {
                setFlash('error', 'Data resep tidak ditemukan.');
                redirectTo('dashboard.php');
            }
            if ($targetResep['is_paid']) {
                setFlash('error', "Resep {$idResep} sudah tercatat lunas.");
                redirectTo('dashboard.php');
            }

            $newPayId = $storage->generateNextId('pembayaran', 'id_pembayaran', 'PAY');
            $total    = (int) $targetResep['total_tagihan'];

            $storage->insert('pembayaran', [
                'id_pembayaran' => $newPayId,
                'ID_Pasien'     => $targetResep['ID_Pasien'],
                'ID_Resep'      => $idResep,
                'tgl_bayar'     => $tglBayar !== '' ? $tglBayar : date('Y-m-d'),
                'total_bayar'   => $total,
                'metode_bayar'  => $metodeBayar !== '' ? $metodeBayar : 'Tunai',
            ]);

            setFlash('success', "Transaksi {$newPayId} untuk Resep {$idResep} (" . formatRupiah($total) . ") telah divalidasi lunas.");
            redirectTo('dashboard.php');

        // ==========================================
        // 5. APOTEKER ACTIONS
        // ==========================================
        case 'serahkan_obat':
            $idResep = trim((string) ($_POST['ID_Resep'] ?? ''));
            $targetResep = null;
            foreach ($storage->getEnrichedResep() as $r) {
                if ($r['ID_Resep'] === $idResep) {
                    $targetResep = $r;
                    break;
                }
            }

            if ($targetResep === null) {
                setFlash('error', 'Resep tidak ditemukan.');
                redirectTo('dashboard.php');
            }
            if (!$targetResep['is_paid']) {
                setFlash('error', "Resep {$idResep} belum lunas. Pembayaran harus diselesaikan terlebih dahulu.");
                redirectTo('dashboard.php');
            }
            if ($targetResep['Status_Obat'] === 'Diserahkan') {
                setFlash('error', "Obat untuk Resep {$idResep} sudah diserahkan sebelumnya.");
                redirectTo('dashboard.php');
            }

            // Akumulasi kebutuhan stok per ID_Obat
            $neededByObat = [];
            foreach ($targetResep['items'] as $item) {
                $oid = $item['ID_Obat'];
                $neededByObat[$oid] = ($neededByObat[$oid] ?? 0) + (int) $item['Jumlah'];
            }

            $obatRows = $storage->getAll('obat');
            foreach ($obatRows as $obat) {
                $oid = (string) $obat['ID_Obat'];
                if (isset($neededByObat[$oid]) && (int) $obat['Stok'] < $neededByObat[$oid]) {
                    setFlash('error', "Stok {$obat['Nama_Obat']} tidak mencukupi (tersedia {$obat['Stok']}, dibutuhkan {$neededByObat[$oid]}).");
                    redirectTo('dashboard.php');
                }
            }

            foreach ($obatRows as &$obat) {
                $oid = (string) $obat['ID_Obat'];
                if (isset($neededByObat[$oid])) {
                    $obat['Stok'] = max(0, (int) $obat['Stok'] - $neededByObat[$oid]);
                }
            }
            unset($obat);

            $storage->saveAll('obat', $obatRows);
            $storage->updateBy('resep', 'ID_Resep', $idResep, [
                'Status_Obat'    => 'Diserahkan',
                'Tgl_Diserahkan' => date('Y-m-d'),
            ]);

            setFlash('success', "Obat pada Resep {$idResep} berhasil diserahkan ke pasien dan stok obat otomatis diperbarui.");
            redirectTo('dashboard.php');

        case 'create_obat':
        case 'update_obat':
            $nama   = trim((string) ($_POST['Nama_Obat'] ?? ''));
            $harga  = (int) ($_POST['Harga'] ?? 0);
            $stok   = (int) ($_POST['Stok'] ?? 0);
            $satuan = trim((string) ($_POST['Satuan'] ?? ''));

            if ($nama === '' || $harga < 0 || $stok < 0 || $satuan === '') {
                setFlash('error', 'Nama obat, harga, stok, dan satuan wajib diisi dengan nilai valid.');
                redirectTo('dashboard.php');
            }

            if ($action === 'create_obat') {
                $newId = $storage->generateNextId('obat', 'ID_Obat', 'OBT');
                $storage->insert('obat', [
                    'ID_Obat'   => $newId,
                    'Nama_Obat' => $nama,
                    'Harga'     => $harga,
                    'Stok'      => $stok,
                    'Satuan'    => $satuan,
                ]);
                setFlash('success', "Obat {$nama} ({$newId}) berhasil ditambahkan.");
            } else {
                $idObat = trim((string) ($_POST['ID_Obat'] ?? ''));
                $storage->updateBy('obat', 'ID_Obat', $idObat, [
                    'Nama_Obat' => $nama,
                    'Harga'     => $harga,
                    'Stok'      => $stok,
                    'Satuan'    => $satuan,
                ]);
                setFlash('success', "Data obat {$nama} ({$idObat}) berhasil diperbarui.");
            }
            redirectTo('dashboard.php');

        case 'delete_obat':
            $idObat = trim((string) ($_POST['ID_Obat'] ?? ''));
            if (!empty($storage->where('detail_resep', 'ID_Obat', $idObat))) {
                setFlash('error', "Obat {$idObat} tidak dapat dihapus karena sudah terhubung dengan riwayat detail resep.");
                redirectTo('dashboard.php');
            }
            $storage->deleteBy('obat', 'ID_Obat', $idObat);
            setFlash('success', "Obat {$idObat} berhasil dihapus.");
            redirectTo('dashboard.php');

        // ==========================================
        // 6. ADMIN RUMAH SAKIT ACTIONS
        // ==========================================
        case 'create_poli':
        case 'update_poli':
            $namaPoli = trim((string) ($_POST['Nama_Poli'] ?? ''));
            if ($namaPoli === '') {
                setFlash('error', 'Nama Poli tidak boleh kosong.');
                redirectTo('dashboard.php');
            }
            if ($action === 'create_poli') {
                $newId = $storage->generateNextId('poli', 'ID_Poli', 'POL');
                $storage->insert('poli', [
                    'ID_Poli'   => $newId,
                    'Nama_Poli' => $namaPoli,
                ]);
                setFlash('success', "Poliklinik {$namaPoli} ({$newId}) berhasil ditambahkan.");
            } else {
                $idPoli = trim((string) ($_POST['ID_Poli'] ?? ''));
                $storage->updateBy('poli', 'ID_Poli', $idPoli, ['Nama_Poli' => $namaPoli]);
                setFlash('success', "Poliklinik {$idPoli} berhasil diperbarui.");
            }
            redirectTo('dashboard.php');

        case 'delete_poli':
            $idPoli = trim((string) ($_POST['ID_Poli'] ?? ''));
            if (!empty($storage->where('dokter', 'ID_Poli', $idPoli)) || !empty($storage->where('pendaftaran', 'ID_Poli', $idPoli))) {
                setFlash('error', "Poli {$idPoli} masih menaungi dokter atau memiliki riwayat pendaftaran.");
                redirectTo('dashboard.php');
            }
            $storage->deleteBy('poli', 'ID_Poli', $idPoli);
            setFlash('success', "Poli {$idPoli} berhasil dihapus.");
            redirectTo('dashboard.php');

        case 'create_dokter':
        case 'update_dokter':
            $idPoli     = trim((string) ($_POST['ID_Poli'] ?? ''));
            $namaDokter = trim((string) ($_POST['Nama_Dokter'] ?? ''));
            $noTelp     = trim((string) ($_POST['No_Telp'] ?? ''));

            if ($storage->findBy('poli', 'ID_Poli', $idPoli) === null || $namaDokter === '' || $noTelp === '') {
                setFlash('error', 'Poli, nama dokter, dan nomor telepon wajib diisi.');
                redirectTo('dashboard.php');
            }

            if ($action === 'create_dokter') {
                $newId = $storage->generateNextId('dokter', 'ID_Dokter', 'DOK');
                $storage->insert('dokter', [
                    'ID_Dokter'   => $newId,
                    'ID_Poli'     => $idPoli,
                    'Nama_Dokter' => $namaDokter,
                    'No_Telp'     => $noTelp,
                ]);
                setFlash('success', "Dokter {$namaDokter} ({$newId}) berhasil ditambahkan.");
            } else {
                $idDokter = trim((string) ($_POST['ID_Dokter'] ?? ''));
                $storage->updateBy('dokter', 'ID_Dokter', $idDokter, [
                    'ID_Poli'     => $idPoli,
                    'Nama_Dokter' => $namaDokter,
                    'No_Telp'     => $noTelp,
                ]);
                setFlash('success', "Data dokter {$namaDokter} ({$idDokter}) berhasil diperbarui.");
            }
            redirectTo('dashboard.php');

        case 'delete_dokter':
            $idDokter = trim((string) ($_POST['ID_Dokter'] ?? ''));
            if (
                !empty($storage->where('jadwal', 'ID_Dokter', $idDokter)) ||
                !empty($storage->where('pendaftaran', 'ID_Dokter', $idDokter)) ||
                !empty($storage->where('pemeriksaan', 'ID_Dokter', $idDokter))
            ) {
                setFlash('error', "Dokter {$idDokter} tidak dapat dihapus karena masih memiliki jadwal atau riwayat pelayanan.");
                redirectTo('dashboard.php');
            }
            $storage->deleteBy('dokter', 'ID_Dokter', $idDokter);
            setFlash('success', "Dokter {$idDokter} berhasil dihapus.");
            redirectTo('dashboard.php');

        case 'create_user':
            $email    = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role     = trim((string) ($_POST['role'] ?? ''));
            $refId    = trim((string) ($_POST['ref_id'] ?? ''));

            $validRoles = array_keys(User::getRoleCatalog());
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !in_array($role, $validRoles, true)) {
                setFlash('error', 'Email valid, password minimal 6 karakter, dan role resmi wajib diisi.');
                redirectTo('dashboard.php');
            }

            foreach ($storage->getAll('users') as $u) {
                if (strcasecmp((string) $u['email'], $email) === 0) {
                    setFlash('error', 'Email pengguna sudah terdaftar.');
                    redirectTo('dashboard.php');
                }
            }

            $newUserId = $storage->generateNextId('users', 'id_user', 'USR');
            $storage->insert('users', [
                'id_user'  => $newUserId,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => $role,
                'ref_id'   => $refId !== '' ? $refId : null,
            ]);
            setFlash('success', "Akun pengguna {$email} ({$role}) berhasil dibuat.");
            redirectTo('dashboard.php');

        case 'delete_user':
            $idUser = trim((string) ($_POST['id_user'] ?? ''));
            if ($idUser === $currentUser->getIdUser()) {
                setFlash('error', 'Anda tidak dapat menghapus akun yang sedang aktif digunakan.');
                redirectTo('dashboard.php');
            }
            $storage->deleteBy('users', 'id_user', $idUser);
            setFlash('success', "Pengguna {$idUser} berhasil dihapus.");
            redirectTo('dashboard.php');

        case 'create_event':
        case 'update_event':
            $judul   = trim((string) ($_POST['judul'] ?? ''));
            $lokasi  = trim((string) ($_POST['lokasi'] ?? ''));
            $tglWkt  = trim((string) ($_POST['tanggal_waktu'] ?? ''));

            if ($judul === '' || $lokasi === '' || $tglWkt === '') {
                setFlash('error', 'Judul, lokasi, dan tanggal waktu event wajib diisi.');
                redirectTo('dashboard.php');
            }

            if ($action === 'create_event') {
                $newEventId = $storage->generateNextId('events', 'id_event', 'EVT');
                $storage->insert('events', [
                    'id_event'      => $newEventId,
                    'judul'         => $judul,
                    'lokasi'        => $lokasi,
                    'tanggal_waktu' => $tglWkt,
                ]);
                setFlash('success', "Event kesehatan {$judul} berhasil ditambahkan untuk countdown halaman depan.");
            } else {
                $idEvent = trim((string) ($_POST['id_event'] ?? ''));
                $storage->updateBy('events', 'id_event', $idEvent, [
                    'judul'         => $judul,
                    'lokasi'        => $lokasi,
                    'tanggal_waktu' => $tglWkt,
                ]);
                setFlash('success', "Event {$idEvent} berhasil diperbarui.");
            }
            redirectTo('dashboard.php');

        case 'delete_event':
            $idEvent = trim((string) ($_POST['id_event'] ?? ''));
            $storage->deleteBy('events', 'id_event', $idEvent);
            setFlash('success', "Event {$idEvent} berhasil dihapus.");
            redirectTo('dashboard.php');
    }
}
