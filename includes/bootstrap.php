<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath !== '' && (!is_dir($savePath) || !is_writable($savePath))) {
        session_save_path(sys_get_temp_dir());
    }
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

require_once dirname(__DIR__) . '/classes/JsonStorage.php';
require_once dirname(__DIR__) . '/classes/User.php';

$storage = new JsonStorage();

function getCurrentUser(JsonStorage $storage): User
{
    $userId = $_SESSION['healix_user_id'] ?? null;
    if (is_string($userId) && $userId !== '') {
        $record = $storage->findBy('users', 'id_user', $userId);
        if ($record !== null) {
            return User::fromRecord($record, $storage);
        }
    }
    return User::guest($storage);
}

$currentUser = getCurrentUser($storage);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatRupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function formatTanggal(?string $dateStr, bool $withTime = false): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return e($dateStr);
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = (int) date('j', $ts);
    $m = $bulan[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $formatted = "{$d} {$m} {$y}";
    if ($withTime) {
        $formatted .= ' • ' . date('H:i', $ts) . ' WIB';
    }
    return $formatted;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['healix_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * @return array{type: string, message: string}|null
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['healix_flash'])) {
        return null;
    }
    $flash = $_SESSION['healix_flash'];
    unset($_SESSION['healix_flash']);
    return $flash;
}

function redirectTo(string $url): never
{
    header("Location: {$url}");
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['healix_csrf'])) {
        $_SESSION['healix_csrf'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['healix_csrf'];
}

function verifyCsrf(): bool
{
    $token = (string) ($_POST['_csrf'] ?? '');
    $sessionToken = (string) ($_SESSION['healix_csrf'] ?? '');
    return $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function renderStatusBadge(string $status): string
{
    $classes = match ($status) {
        'Menunggu'       => 'bg-yellow-100 text-slate-900 border border-yellow-200',
        'Siap Diperiksa' => 'bg-violet-100 text-slate-900 border border-violet-200',
        'Selesai'        => 'bg-blue-100 text-blue-800 border border-blue-200',
        'Lunas'          => 'bg-yellow-200 text-slate-900 border border-yellow-300',
        'Belum Bayar'    => 'bg-violet-100 text-slate-900 border border-violet-200',
        'Diserahkan'     => 'bg-yellow-100 text-slate-900 border border-yellow-200',
        default          => 'bg-slate-100 text-slate-800 border border-slate-200',
    };

    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ' . $classes . '">'
        . e($status)
        . '</span>';
}
