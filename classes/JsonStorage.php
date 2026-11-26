<?php

declare(strict_types=1);

/**
 * Class JsonStorage
 * Helper OOP untuk membaca, menulis, menginisialisasi, dan merelasikan data pada folder data/*.json.
 */
class JsonStorage
{
    private string $dataDir;

    /** @var array<string, string> */
    private array $entityFiles = [
        'users'       => 'users.json',
        'poli'        => 'poli.json',
        'dokter'      => 'dokter.json',
        'jadwal'      => 'jadwal.json',
        'pasien'      => 'pasien.json',
        'pendaftaran' => 'pendaftaran.json',
        'pemeriksaan' => 'pemeriksaan.json',
        'resep'       => 'resep.json',
        'detail_resep'=> 'detail_resep.json',
        'obat'        => 'obat.json',
        'pembayaran'  => 'pembayaran.json',
        'events'      => 'events.json',
    ];

    public function __construct(?string $dataDir = null)
    {
        $this->dataDir = $dataDir ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
        $this->ensureInitialized();
    }

    /**
     * Memastikan folder data dan seluruh 12 file JSON beserta data awal saling terhubung tersedia.
     */
    public function ensureInitialized(): void
    {
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0775, true);
        }

        $seeds = null;
        foreach ($this->entityFiles as $entity => $filename) {
            $path = $this->getFilePath($entity);
            if (!file_exists($path) || filesize($path) === 0) {
                if ($seeds === null) {
                    $seeds = $this->getDefaultSeedData();
                }
                $this->writeRaw($path, $seeds[$entity] ?? []);
            }
        }
    }

    private function getFilePath(string $entity): string
    {
        if (!isset($this->entityFiles[$entity])) {
            throw new InvalidArgumentException("Entitas JSON tidak dikenal: {$entity}");
        }
        return $this->dataDir . DIRECTORY_SEPARATOR . $this->entityFiles[$entity];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $entity): array
    {
        $path = $this->getFilePath($entity);
        if (!file_exists($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function saveAll(string $entity, array $rows): bool
    {
        $path = $this->getFilePath($entity);
        return $this->writeRaw($path, array_values($rows));
    }

    /**
     * @param array<int, array<string, mixed>> $data
     */
    private function writeRaw(string $path, array $data): bool
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        return file_put_contents($path, $json . PHP_EOL, LOCK_EX) !== false;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBy(string $entity, string $key, mixed $value): ?array
    {
        foreach ($this->getAll($entity) as $row) {
            if (isset($row[$key]) && (string) $row[$key] === (string) $value) {
                return $row;
            }
        }
        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function where(string $entity, string $key, mixed $value): array
    {
        $result = [];
        foreach ($this->getAll($entity) as $row) {
            if (isset($row[$key]) && (string) $row[$key] === (string) $value) {
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * Mengindeks data berdasarkan kolom key untuk lookup relasi O(1).
     *
     * @return array<string, array<string, mixed>>
     */
    public function indexBy(string $entity, string $key): array
    {
        $indexed = [];
        foreach ($this->getAll($entity) as $row) {
            if (isset($row[$key])) {
                $indexed[(string) $row[$key]] = $row;
            }
        }
        return $indexed;
    }

    /**
     * @param array<string, mixed> $record
     */
    public function insert(string $entity, array $record): bool
    {
        $rows = $this->getAll($entity);
        $rows[] = $record;
        return $this->saveAll($entity, $rows);
    }

    /**
     * @param array<string, mixed> $updates
     */
    public function updateBy(string $entity, string $key, mixed $value, array $updates): bool
    {
        $rows = $this->getAll($entity);
        $updated = false;
        foreach ($rows as &$row) {
            if (isset($row[$key]) && (string) $row[$key] === (string) $value) {
                $row = array_merge($row, $updates);
                $updated = true;
                break;
            }
        }
        unset($row);

        return $updated ? $this->saveAll($entity, $rows) : false;
    }

    public function deleteBy(string $entity, string $key, mixed $value): bool
    {
        $rows = $this->getAll($entity);
        $filtered = array_filter(
            $rows,
            static fn(array $row): bool => !isset($row[$key]) || (string) $row[$key] !== (string) $value
        );

        if (count($filtered) === count($rows)) {
            return false;
        }
        return $this->saveAll($entity, array_values($filtered));
    }

    /**
     * Menghasilkan ID unik dengan prefix dan nomor urut berikutnya (misal POL005, REG006).
     */
    public function generateNextId(string $entity, string $key, string $prefix, int $padLength = 3): string
    {
        $maxNum = 0;
        $prefixLen = strlen($prefix);
        foreach ($this->getAll($entity) as $row) {
            $id = (string) ($row[$key] ?? '');
            if (str_starts_with($id, $prefix)) {
                $numPart = substr($id, $prefixLen);
                if (ctype_digit($numPart)) {
                    $maxNum = max($maxNum, (int) $numPart);
                }
            }
        }
        return $prefix . str_pad((string) ($maxNum + 1), $padLength, '0', STR_PAD_LEFT);
    }

    /**
     * Menghasilkan ID Pasien numerik unik (melanjutkan format 10-digit seperti 2530521007).
     */
    public function generateNextPasienId(): string
    {
        $maxId = 2530521009;
        foreach ($this->getAll('pasien') as $row) {
            $id = (string) ($row['ID_Pasien'] ?? '');
            if (ctype_digit($id)) {
                $maxId = max($maxId, (int) $id);
            }
        }
        return (string) ($maxId + 1);
    }

    /**
     * Menghitung total biaya resep otomatis dari detail_resep.json * Harga pada obat.json.
     *
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    public function calculateResepDetail(string $idResep): array
    {
        $obatMap = $this->indexBy('obat', 'ID_Obat');
        $details = $this->where('detail_resep', 'ID_Resep', $idResep);

        $total = 0;
        $items = [];
        foreach ($details as $detail) {
            $idObat = (string) ($detail['ID_Obat'] ?? '');
            $obat = $obatMap[$idObat] ?? null;
            $harga = (int) ($obat['Harga'] ?? 0);
            $jumlah = (int) ($detail['Jumlah'] ?? 0);
            $subtotal = $harga * $jumlah;
            $total += $subtotal;

            $items[] = [
                'ID_Obat'   => $idObat,
                'Nama_Obat' => $obat['Nama_Obat'] ?? 'Obat Tidak Ditemukan',
                'Satuan'    => $obat['Satuan'] ?? '-',
                'Harga'     => $harga,
                'Stok'      => (int) ($obat['Stok'] ?? 0),
                'Dosis'     => (string) ($detail['Dosis'] ?? '-'),
                'Jumlah'    => $jumlah,
                'Subtotal'  => $subtotal,
            ];
        }

        return [
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * Mengambil data Pendaftaran yang sudah direlasikan dengan Pasien, Poli, dan Dokter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEnrichedPendaftaran(?string $idPasien = null, ?string $statusFilter = null): array
    {
        $pasienMap = $this->indexBy('pasien', 'ID_Pasien');
        $poliMap   = $this->indexBy('poli', 'ID_Poli');
        $dokterMap = $this->indexBy('dokter', 'ID_Dokter');

        $rows = $this->getAll('pendaftaran');
        $result = [];
        foreach ($rows as $row) {
            if ($idPasien !== null && (string) ($row['ID_Pasien'] ?? '') !== $idPasien) {
                continue;
            }
            if ($statusFilter !== null && (string) ($row['Status'] ?? '') !== $statusFilter) {
                continue;
            }

            $pid = (string) ($row['ID_Pasien'] ?? '');
            $polid = (string) ($row['ID_Poli'] ?? '');
            $did = (string) ($row['ID_Dokter'] ?? '');

            $row['Nama_Pasien'] = $pasienMap[$pid]['Nama_Pasien'] ?? 'Pasien Tidak Ditemukan';
            $row['Alamat_Pasien'] = $pasienMap[$pid]['Alamat'] ?? '-';
            $row['Nama_Poli']   = $poliMap[$polid]['Nama_Poli'] ?? '-';
            $row['Nama_Dokter'] = $dokterMap[$did]['Nama_Dokter'] ?? '-';
            $result[] = $row;
        }

        return array_reverse($result);
    }

    /**
     * Mengambil seluruh Resep beserta relasi Pemeriksaan, Pasien, Dokter, Detail Obat, dan Pembayaran.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEnrichedResep(?string $idPasien = null): array
    {
        $pemeriksaanMap = $this->indexBy('pemeriksaan', 'ID_Pemeriksaan');
        $pasienMap      = $this->indexBy('pasien', 'ID_Pasien');
        $dokterMap      = $this->indexBy('dokter', 'ID_Dokter');
        $poliMap        = $this->indexBy('poli', 'ID_Poli');
        $pembayaranMap  = $this->indexBy('pembayaran', 'ID_Resep');

        $result = [];
        foreach ($this->getAll('resep') as $resep) {
            $idResep = (string) ($resep['ID_Resep'] ?? '');
            $idPem   = (string) ($resep['ID_Pemeriksaan'] ?? '');
            $pem     = $pemeriksaanMap[$idPem] ?? null;

            $pid = (string) ($pem['ID_Pasien'] ?? '');
            if ($idPasien !== null && $pid !== $idPasien) {
                continue;
            }

            $did    = (string) ($pem['ID_Dokter'] ?? '');
            $dokter = $dokterMap[$did] ?? null;
            $polid  = (string) ($dokter['ID_Poli'] ?? '');
            $pay    = $pembayaranMap[$idResep] ?? null;
            $calc   = $this->calculateResepDetail($idResep);

            $result[] = [
                'ID_Resep'        => $idResep,
                'ID_Pemeriksaan'  => $idPem,
                'Tgl_Resep'       => (string) ($resep['Tgl_Resep'] ?? ''),
                'Status_Obat'     => (string) ($resep['Status_Obat'] ?? 'Menunggu'),
                'Tgl_Diserahkan'  => $resep['Tgl_Diserahkan'] ?? null,
                'ID_Pasien'       => $pid,
                'Nama_Pasien'     => $pasienMap[$pid]['Nama_Pasien'] ?? 'Pasien Tidak Ditemukan',
                'Alamat_Pasien'   => $pasienMap[$pid]['Alamat'] ?? '-',
                'ID_Dokter'       => $did,
                'Nama_Dokter'     => $dokter['Nama_Dokter'] ?? '-',
                'Nama_Poli'       => $poliMap[$polid]['Nama_Poli'] ?? '-',
                'Diagnosis'       => (string) ($pem['Diagnosis'] ?? '-'),
                'Tgl_Pemeriksaan' => (string) ($pem['Tgl_Pemeriksaan'] ?? '-'),
                'items'           => $calc['items'],
                'total_tagihan'   => $calc['total'],
                'is_paid'         => $pay !== null,
                'pembayaran'      => $pay,
            ];
        }

        return array_reverse($result);
    }

    /**
     * Mengambil data Dokter lengkap dengan Nama_Poli dan daftar Jadwal praktiknya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDokterWithJadwal(): array
    {
        $poliMap = $this->indexBy('poli', 'ID_Poli');
        $jadwalAll = $this->getAll('jadwal');

        $jadwalByDokter = [];
        foreach ($jadwalAll as $j) {
            $did = (string) ($j['ID_Dokter'] ?? '');
            $jadwalByDokter[$did][] = $j;
        }

        $result = [];
        foreach ($this->getAll('dokter') as $dokter) {
            $did = (string) ($dokter['ID_Dokter'] ?? '');
            $polid = (string) ($dokter['ID_Poli'] ?? '');
            $dokter['Nama_Poli'] = $poliMap[$polid]['Nama_Poli'] ?? '-';
            $dokter['jadwal'] = $jadwalByDokter[$did] ?? [];
            $result[] = $dokter;
        }

        return $result;
    }

    /**
     * Mengambil ringkasan statistik untuk Hospital Impact Counter di halaman utama.
     *
     * @return array{total_pasien: int, total_pemeriksaan: int, total_poli: int, total_dokter: int}
     */
    public function getHospitalImpactStats(): array
    {
        return [
            'total_pasien'      => count($this->getAll('pasien')),
            'total_pemeriksaan' => count($this->getAll('pemeriksaan')),
            'total_poli'        => count($this->getAll('poli')),
            'total_dokter'      => count($this->getAll('dokter')),
        ];
    }

    /**
     * Mengambil event kesehatan terdekat (yang belum lewat, atau paling baru jika semua lewat).
     *
     * @return array<string, mixed>|null
     */
    public function getNearestEvent(): ?array
    {
        $events = $this->getAll('events');
        if (empty($events)) {
            return null;
        }

        $now = time();
        $upcoming = [];
        foreach ($events as $ev) {
            $ts = strtotime((string) ($ev['tanggal_waktu'] ?? ''));
            if ($ts !== false && $ts >= $now) {
                $ev['_ts'] = $ts;
                $upcoming[] = $ev;
            }
        }

        if (!empty($upcoming)) {
            usort($upcoming, static fn(array $a, array $b): int => $a['_ts'] <=> $b['_ts']);
            unset($upcoming[0]['_ts']);
            return $upcoming[0];
        }

        return $events[0];
    }

    /**
     * Data dummy awal saling terhubung sesuai skema ERD 12 file JSON.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function getDefaultSeedData(): array
    {
        $demoPasswordHash = password_hash('healix123', PASSWORD_DEFAULT);

        return [
            'poli' => [
                ['ID_Poli' => 'POL001', 'Nama_Poli' => 'Poli Umum & Keluarga'],
                ['ID_Poli' => 'POL002', 'Nama_Poli' => 'Poli Gigi & Estetika'],
                ['ID_Poli' => 'POL003', 'Nama_Poli' => 'Poli Anak & Tumbuh Kembang'],
                ['ID_Poli' => 'POL004', 'Nama_Poli' => 'Poli Jantung & Kardiovaskular'],
            ],
            'dokter' => [
                [
                    'ID_Dokter'   => 'DOK001',
                    'ID_Poli'     => 'POL001',
                    'Nama_Dokter' => 'dr. Arga Mahendra, Sp.PD',
                    'No_Telp'     => '0812-3456-7801',
                ],
                [
                    'ID_Dokter'   => 'DOK002',
                    'ID_Poli'     => 'POL002',
                    'Nama_Dokter' => 'drg. Clara Wijaya, Sp.KG',
                    'No_Telp'     => '0812-3456-7802',
                ],
                [
                    'ID_Dokter'   => 'DOK003',
                    'ID_Poli'     => 'POL003',
                    'Nama_Dokter' => 'dr. Bima Putra, Sp.A',
                    'No_Telp'     => '0812-3456-7803',
                ],
                [
                    'ID_Dokter'   => 'DOK004',
                    'ID_Poli'     => 'POL004',
                    'Nama_Dokter' => 'dr. Nadira Kusuma, Sp.JP',
                    'No_Telp'     => '0812-3456-7804',
                ],
            ],
            'jadwal' => [
                [
                    'ID_Jadwal' => 'JDW001',
                    'ID_Dokter' => 'DOK001',
                    'Hari'      => 'Senin & Rabu',
                    'Jam'       => '08:00 - 12:00',
                    'Ruang'     => 'Ruang Helix A-101',
                ],
                [
                    'ID_Jadwal' => 'JDW002',
                    'ID_Dokter' => 'DOK001',
                    'Hari'      => 'Jumat',
                    'Jam'       => '13:00 - 16:30',
                    'Ruang'     => 'Ruang Helix A-101',
                ],
                [
                    'ID_Jadwal' => 'JDW003',
                    'ID_Dokter' => 'DOK002',
                    'Hari'      => 'Selasa & Kamis',
                    'Jam'       => '09:00 - 14:00',
                    'Ruang'     => 'Ruang Lilac B-202',
                ],
                [
                    'ID_Jadwal' => 'JDW004',
                    'ID_Dokter' => 'DOK003',
                    'Hari'      => 'Senin - Kamis',
                    'Jam'       => '08:30 - 13:00',
                    'Ruang'     => 'Ruang Pediatri C-105',
                ],
                [
                    'ID_Jadwal' => 'JDW005',
                    'ID_Dokter' => 'DOK004',
                    'Hari'      => 'Rabu & Sabtu',
                    'Jam'       => '10:00 - 15:00',
                    'Ruang'     => 'Ruang Kardio D-301',
                ],
            ],
            'pasien' => [
                [
                    'ID_Pasien'   => '2530521004',
                    'Nama_Pasien' => 'Muthi/i Khairunnisaa',
                    'Alamat'      => 'Jl. Subang Jaya No. 12, Sukabumi',
                ],
                [
                    'ID_Pasien'   => '2530521008',
                    'Nama_Pasien' => 'Raka Pratama',
                    'Alamat'      => 'Jl. Siliwangi No. 45, Sukabumi',
                ],
                [
                    'ID_Pasien'   => '2530521009',
                    'Nama_Pasien' => 'Siti Aminah',
                    'Alamat'      => 'Jl. Bhayangkara No. 88, Sukabumi',
                ],
            ],
            'users' => [
                [
                    'id_user'  => 'USR001',
                    'email'    => 'tamu@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'Tamu',
                    'ref_id'   => null,
                ],
                [
                    'id_user'  => 'USR002',
                    'email'    => 'muthi@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'Pasien',
                    'ref_id'   => '2530521004',
                ],
                [
                    'id_user'  => 'USR003',
                    'email'    => 'pendaftaran@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'PetugasPendaftaran',
                    'ref_id'   => null,
                ],
                [
                    'id_user'  => 'USR004',
                    'email'    => 'dokter@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'Dokter',
                    'ref_id'   => 'DOK001',
                ],
                [
                    'id_user'  => 'USR005',
                    'email'    => 'kasir@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'Kasir',
                    'ref_id'   => null,
                ],
                [
                    'id_user'  => 'USR006',
                    'email'    => 'apoteker@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'Apoteker',
                    'ref_id'   => null,
                ],
                [
                    'id_user'  => 'USR007',
                    'email'    => 'admin@healix.id',
                    'password' => $demoPasswordHash,
                    'role'     => 'AdminRumahSakit',
                    'ref_id'   => null,
                ],
            ],
            'obat' => [
                [
                    'ID_Obat'   => 'OBT001',
                    'Nama_Obat' => 'Paracetamol 500mg',
                    'Harga'     => 12000,
                    'Stok'      => 120,
                    'Satuan'    => 'Strip',
                ],
                [
                    'ID_Obat'   => 'OBT002',
                    'Nama_Obat' => 'Amoxicillin 500mg',
                    'Harga'     => 28000,
                    'Stok'      => 85,
                    'Satuan'    => 'Strip',
                ],
                [
                    'ID_Obat'   => 'OBT003',
                    'Nama_Obat' => 'Vitamin C + Zinc Complex',
                    'Harga'     => 35000,
                    'Stok'      => 95,
                    'Satuan'    => 'Botol',
                ],
                [
                    'ID_Obat'   => 'OBT004',
                    'Nama_Obat' => 'Omeprazole 20mg',
                    'Harga'     => 24000,
                    'Stok'      => 60,
                    'Satuan'    => 'Strip',
                ],
                [
                    'ID_Obat'   => 'OBT005',
                    'Nama_Obat' => 'Loratadine 10mg',
                    'Harga'     => 18000,
                    'Stok'      => 70,
                    'Satuan'    => 'Strip',
                ],
                [
                    'ID_Obat'   => 'OBT006',
                    'Nama_Obat' => 'Bisoprolol 5mg',
                    'Harga'     => 45000,
                    'Stok'      => 40,
                    'Satuan'    => 'Strip',
                ],
            ],
            'pendaftaran' => [
                [
                    'ID_Pendaftaran'  => 'REG001',
                    'ID_Pasien'       => '2530521004',
                    'ID_Poli'         => 'POL001',
                    'ID_Dokter'       => 'DOK001',
                    'Tgl_Pendaftaran' => '2026-11-10',
                    'Status'          => 'Selesai',
                ],
                [
                    'ID_Pendaftaran'  => 'REG002',
                    'ID_Pasien'       => '2530521004',
                    'ID_Poli'         => 'POL004',
                    'ID_Dokter'       => 'DOK004',
                    'Tgl_Pendaftaran' => '2026-11-22',
                    'Status'          => 'Selesai',
                ],
                [
                    'ID_Pendaftaran'  => 'REG003',
                    'ID_Pasien'       => '2530521004',
                    'ID_Poli'         => 'POL001',
                    'ID_Dokter'       => 'DOK001',
                    'Tgl_Pendaftaran' => date('Y-m-d'),
                    'Status'          => 'Siap Diperiksa',
                ],
                [
                    'ID_Pendaftaran'  => 'REG004',
                    'ID_Pasien'       => '2530521008',
                    'ID_Poli'         => 'POL002',
                    'ID_Dokter'       => 'DOK002',
                    'Tgl_Pendaftaran' => '2026-11-24',
                    'Status'          => 'Selesai',
                ],
                [
                    'ID_Pendaftaran'  => 'REG005',
                    'ID_Pasien'       => '2530521009',
                    'ID_Poli'         => 'POL003',
                    'ID_Dokter'       => 'DOK003',
                    'Tgl_Pendaftaran' => date('Y-m-d'),
                    'Status'          => 'Menunggu',
                ],
            ],
            'pemeriksaan' => [
                [
                    'ID_Pemeriksaan'  => 'EXM001',
                    'ID_Pasien'       => '2530521004',
                    'ID_Dokter'       => 'DOK001',
                    'Tgl_Pemeriksaan' => '2026-11-10',
                    'Diagnosis'       => 'Infeksi Saluran Pernapasan Akut (ISPA) Ringan & Kelelahan',
                ],
                [
                    'ID_Pemeriksaan'  => 'EXM002',
                    'ID_Pasien'       => '2530521004',
                    'ID_Dokter'       => 'DOK004',
                    'Tgl_Pemeriksaan' => '2026-11-22',
                    'Diagnosis'       => 'Palpitasi Ringan & Defisiensi Mikronutrien',
                ],
                [
                    'ID_Pemeriksaan'  => 'EXM003',
                    'ID_Pasien'       => '2530521008',
                    'ID_Dokter'       => 'DOK002',
                    'Tgl_Pemeriksaan' => '2026-11-24',
                    'Diagnosis'       => 'Gingivitis Ringan & Sensitivitas Enamel',
                ],
            ],
            'resep' => [
                [
                    'ID_Resep'       => 'RSP001',
                    'ID_Pemeriksaan' => 'EXM001',
                    'Tgl_Resep'      => '2026-11-10',
                    'Status_Obat'    => 'Diserahkan',
                    'Tgl_Diserahkan' => '2026-11-10',
                ],
                [
                    'ID_Resep'       => 'RSP002',
                    'ID_Pemeriksaan' => 'EXM002',
                    'Tgl_Resep'      => '2026-11-22',
                    'Status_Obat'    => 'Menunggu',
                    'Tgl_Diserahkan' => null,
                ],
                [
                    'ID_Resep'       => 'RSP003',
                    'ID_Pemeriksaan' => 'EXM003',
                    'Tgl_Resep'      => '2026-11-24',
                    'Status_Obat'    => 'Menunggu',
                    'Tgl_Diserahkan' => null,
                ],
            ],
            'detail_resep' => [
                [
                    'ID_Resep' => 'RSP001',
                    'ID_Obat'  => 'OBT001',
                    'Dosis'    => '3x1 tablet sesudah makan',
                    'Jumlah'   => 2,
                ],
                [
                    'ID_Resep' => 'RSP001',
                    'ID_Obat'  => 'OBT003',
                    'Dosis'    => '1x1 tablet pagi hari',
                    'Jumlah'   => 1,
                ],
                [
                    'ID_Resep' => 'RSP002',
                    'ID_Obat'  => 'OBT006',
                    'Dosis'    => '1x1 tablet pagi hari',
                    'Jumlah'   => 1,
                ],
                [
                    'ID_Resep' => 'RSP002',
                    'ID_Obat'  => 'OBT003',
                    'Dosis'    => '1x1 tablet sesudah sarapan',
                    'Jumlah'   => 1,
                ],
                [
                    'ID_Resep' => 'RSP003',
                    'ID_Obat'  => 'OBT002',
                    'Dosis'    => '3x1 kapsul sesudah makan (habiskan)',
                    'Jumlah'   => 1,
                ],
                [
                    'ID_Resep' => 'RSP003',
                    'ID_Obat'  => 'OBT001',
                    'Dosis'    => '3x1 tablet bila nyeri',
                    'Jumlah'   => 1,
                ],
            ],
            'pembayaran' => [
                [
                    'id_pembayaran' => 'PAY001',
                    'ID_Pasien'     => '2530521004',
                    'ID_Resep'      => 'RSP001',
                    'tgl_bayar'     => '2026-11-10',
                    'total_bayar'   => 59000,
                    'metode_bayar'  => 'QRIS',
                ],
                [
                    'id_pembayaran' => 'PAY002',
                    'ID_Pasien'     => '2530521008',
                    'ID_Resep'      => 'RSP003',
                    'tgl_bayar'     => '2026-11-24',
                    'total_bayar'   => 40000,
                    'metode_bayar'  => 'Transfer Bank',
                ],
            ],
            'events' => [
                [
                    'id_event'      => 'EVT001',
                    'judul'         => 'Healix DNA Precision Health & Donor Darah Nasional',
                    'lokasi'        => 'Atrium Utama Healix Digital Hospital, Sukabumi',
                    'tanggal_waktu' => date('Y-m-d\TH:i:s', strtotime('+12 days 09:00:00')),
                ],
                [
                    'id_event'      => 'EVT002',
                    'judul'         => 'Simposium Skrining Jantung & Terapi Genetik Modern',
                    'lokasi'        => 'Auditorium Helix Lt. 3, Healix Hub',
                    'tanggal_waktu' => date('Y-m-d\TH:i:s', strtotime('+25 days 13:30:00')),
                ],
            ],
        ];
    }
}
