<?php

declare(strict_types=1);

/**
 * Parent Class User (OOP)
 * Merepresentasikan pengguna terautentikasi maupun Tamu,
 * dengan pewarisan ke 7 Class Role rumah sakit Healix.
 */
abstract class User
{
    protected string $idUser;
    protected string $email;
    protected string $role;
    protected ?string $refId;
    protected string $displayName;
    protected JsonStorage $storage;

    public function __construct(
        string $idUser,
        string $email,
        string $role,
        ?string $refId,
        JsonStorage $storage
    ) {
        $this->idUser = $idUser;
        $this->email = $email;
        $this->role = $role;
        $this->refId = $refId !== '' ? $refId : null;
        $this->storage = $storage;
        $this->displayName = $this->resolveDisplayName();
    }

    protected function resolveDisplayName(): string
    {
        return ucfirst(strtok($this->email, '@') ?: $this->role);
    }

    public function getIdUser(): string
    {
        return $this->idUser;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getRefId(): ?string
    {
        return $this->refId;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    public function isGuest(): bool
    {
        return $this instanceof Tamu;
    }

    /**
     * Memeriksa apakah role ini memiliki izin melakukan aksi tertentu.
     */
    public function canPerform(string $action): bool
    {
        return in_array($action, $this->getAllowedActions(), true);
    }

    abstract public function getRoleLabel(): string;

    abstract public function getRoleSubtitle(): string;

    abstract public function getBadgeStyle(): string;

    abstract public function getViewFile(): string;

    /**
     * @return array<int, string>
     */
    abstract public function getAllowedActions(): array;

    public static function verifyPassword(string $plainPassword, string $storedPassword): bool
    {
        if ($storedPassword === '') {
            return false;
        }
        if (str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$argon2')) {
            return password_verify($plainPassword, $storedPassword);
        }
        return hash_equals($storedPassword, $plainPassword);
    }

    /**
     * Factory OOP untuk membentuk instance Class Role yang tepat dari data users.json.
     *
     * @param array<string, mixed> $record
     */
    public static function fromRecord(array $record, JsonStorage $storage): User
    {
        $idUser = (string) ($record['id_user'] ?? '');
        $email  = (string) ($record['email'] ?? '');
        $role   = (string) ($record['role'] ?? 'Tamu');
        $refId  = isset($record['ref_id']) && $record['ref_id'] !== null ? (string) $record['ref_id'] : null;

        return match ($role) {
            'Pasien'             => new Pasien($idUser, $email, $role, $refId, $storage),
            'PetugasPendaftaran' => new PetugasPendaftaran($idUser, $email, $role, $refId, $storage),
            'Dokter'             => new Dokter($idUser, $email, $role, $refId, $storage),
            'Kasir'              => new Kasir($idUser, $email, $role, $refId, $storage),
            'Apoteker'           => new Apoteker($idUser, $email, $role, $refId, $storage),
            'AdminRumahSakit'    => new AdminRumahSakit($idUser, $email, $role, $refId, $storage),
            default              => new Tamu($idUser, $email, 'Tamu', $refId, $storage),
        };
    }

    public static function guest(JsonStorage $storage): Tamu
    {
        return new Tamu('GUEST', 'tamu@healix.id', 'Tamu', null, $storage);
    }

    /**
     * Daftar 7 role resmi beserta deskripsi singkat untuk manajemen pengguna & demo login.
     *
     * @return array<string, array{label: string, subtitle: string}>
     */
    public static function getRoleCatalog(): array
    {
        return [
            'Tamu'               => ['label' => 'Tamu', 'subtitle' => 'Akses katalog poli, dokter, obat & pendaftaran akun'],
            'Pasien'             => ['label' => 'Pasien', 'subtitle' => 'Daftar berobat, riwayat medis, resep & pembayaran mandiri'],
            'PetugasPendaftaran' => ['label' => 'Petugas Pendaftaran', 'subtitle' => 'Manajemen antrean pendaftaran & jadwal praktik dokter'],
            'Dokter'             => ['label' => 'Dokter', 'subtitle' => 'Pemeriksaan pasien siap diperiksa & penerbitan resep digital'],
            'Kasir'              => ['label' => 'Kasir', 'subtitle' => 'Verifikasi tagihan resep otomatis & pencatatan pembayaran'],
            'Apoteker'           => ['label' => 'Apoteker', 'subtitle' => 'Penyerahan obat resep lunas & manajemen master stok obat'],
            'AdminRumahSakit'    => ['label' => 'Admin Rumah Sakit', 'subtitle' => 'Master Poli, Dokter, Akun Pengguna & Event Kesehatan'],
        ];
    }
}

/**
 * 1. Role Tamu
 */
class Tamu extends User
{
    protected function resolveDisplayName(): string
    {
        return 'Pengunjung Tamu';
    }

    public function getRoleLabel(): string
    {
        return 'Tamu';
    }

    public function getRoleSubtitle(): string
    {
        return 'Jelajahi poliklinik, jadwal dokter, katalog obat, dan daftar sebagai pasien.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-violet-100 text-slate-900 border border-violet-200';
    }

    public function getViewFile(): string
    {
        return 'tamu.php';
    }

    public function getAllowedActions(): array
    {
        return ['view_public'];
    }
}

/**
 * 2. Role Pasien
 */
class Pasien extends User
{
    protected function resolveDisplayName(): string
    {
        $profile = $this->getProfile();
        return $profile['Nama_Pasien'] ?? parent::resolveDisplayName();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProfile(): ?array
    {
        if ($this->refId === null) {
            return null;
        }
        return $this->storage->findBy('pasien', 'ID_Pasien', $this->refId);
    }

    public function getRoleLabel(): string
    {
        return 'Pasien';
    }

    public function getRoleSubtitle(): string
    {
        return 'Daftar poliklinik, pantau antrean, lihat diagnosis & resep, serta bayar tagihan.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-blue-100 text-blue-800 border border-blue-200';
    }

    public function getViewFile(): string
    {
        return 'pasien.php';
    }

    public function getAllowedActions(): array
    {
        return ['daftar_berobat', 'bayar_resep'];
    }
}

/**
 * 3. Role Petugas Pendaftaran
 */
class PetugasPendaftaran extends User
{
    protected function resolveDisplayName(): string
    {
        return 'Petugas Pendaftaran';
    }

    public function getRoleLabel(): string
    {
        return 'Petugas Pendaftaran';
    }

    public function getRoleSubtitle(): string
    {
        return 'Kelola antrean pendaftaran pasien & pembaruan jadwal praktik dokter.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-violet-100 text-violet-900 border border-violet-200';
    }

    public function getViewFile(): string
    {
        return 'petugas_pendaftaran.php';
    }

    public function getAllowedActions(): array
    {
        return ['update_status_pendaftaran', 'create_jadwal', 'update_jadwal', 'delete_jadwal'];
    }
}

/**
 * 4. Role Dokter
 */
class Dokter extends User
{
    protected function resolveDisplayName(): string
    {
        $profile = $this->getDokterProfile();
        return $profile['Nama_Dokter'] ?? 'Dokter Healix';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDokterProfile(): ?array
    {
        if ($this->refId === null) {
            return null;
        }
        return $this->storage->findBy('dokter', 'ID_Dokter', $this->refId);
    }

    public function getRoleLabel(): string
    {
        return 'Dokter';
    }

    public function getRoleSubtitle(): string
    {
        return 'Periksa pasien berstatus Siap Diperiksa, catat diagnosis & terbitkan resep digital.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-blue-100 text-blue-900 border border-blue-200';
    }

    public function getViewFile(): string
    {
        return 'dokter.php';
    }

    public function getAllowedActions(): array
    {
        return ['simpan_pemeriksaan_resep'];
    }
}

/**
 * 5. Role Kasir
 */
class Kasir extends User
{
    protected function resolveDisplayName(): string
    {
        return 'Kasir Billing Healix';
    }

    public function getRoleLabel(): string
    {
        return 'Kasir';
    }

    public function getRoleSubtitle(): string
    {
        return 'Verifikasi tagihan resep otomatis & validasi transaksi pembayaran pasien.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-yellow-100 text-slate-900 border border-yellow-200';
    }

    public function getViewFile(): string
    {
        return 'kasir.php';
    }

    public function getAllowedActions(): array
    {
        return ['catat_pembayaran'];
    }
}

/**
 * 6. Role Apoteker
 */
class Apoteker extends User
{
    protected function resolveDisplayName(): string
    {
        return 'Apoteker Farmasi Healix';
    }

    public function getRoleLabel(): string
    {
        return 'Apoteker';
    }

    public function getRoleSubtitle(): string
    {
        return 'Serahkan obat untuk resep lunas (potong stok otomatis) & kelola master obat.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-violet-100 text-violet-900 border border-violet-200';
    }

    public function getViewFile(): string
    {
        return 'apoteker.php';
    }

    public function getAllowedActions(): array
    {
        return ['serahkan_obat', 'create_obat', 'update_obat', 'delete_obat'];
    }
}

/**
 * 7. Role Admin Rumah Sakit
 */
class AdminRumahSakit extends User
{
    protected function resolveDisplayName(): string
    {
        return 'Admin Rumah Sakit';
    }

    public function getRoleLabel(): string
    {
        return 'Admin Rumah Sakit';
    }

    public function getRoleSubtitle(): string
    {
        return 'Kelola master Poli, Dokter, Akun Pengguna (7 Role), dan Event Kesehatan.';
    }

    public function getBadgeStyle(): string
    {
        return 'bg-yellow-200 text-slate-900 border border-yellow-300';
    }

    public function getViewFile(): string
    {
        return 'admin.php';
    }

    public function getAllowedActions(): array
    {
        return [
            'create_poli', 'update_poli', 'delete_poli',
            'create_dokter', 'update_dokter', 'delete_dokter',
            'create_user', 'delete_user',
            'create_event', 'update_event', 'delete_event',
        ];
    }
}
