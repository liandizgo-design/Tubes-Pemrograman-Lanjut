<?php
declare(strict_types=1);

function mulaiSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function h(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $tipe, string $pesan): void
{
    mulaiSession();
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambilFlash(): ?array
{
    mulaiSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function formatRupiah(float|int $nominal): string
{
    return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
}

function formatTanggal(?string $tanggal, bool $denganJam = false): string
{
    if ($tanggal === null || trim($tanggal) === '') {
        return '-';
    }

    $timestamp = strtotime($tanggal);
    if ($timestamp === false) {
        return $tanggal;
    }

    return date($denganJam ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
}

function labelStatusTransaksi(string $status): string
{
    return match ($status) {
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        default               => ucfirst(str_replace('_', ' ', $status)),
    };
}

function kelasStatusTransaksi(string $status): string
{
    return match ($status) {
        'menunggu_pembayaran' => 'badge-warning',
        'menunggu_verifikasi' => 'badge-info',
        'selesai'             => 'badge-success',
        'dibatalkan'          => 'badge-danger',
        default               => 'badge-secondary',
    };
}

function labelStatusVerifikasi(string $status): string
{
    return match ($status) {
        'menunggu'  => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak'   => 'Ditolak',
        default     => ucfirst($status),
    };
}

function kelasStatusVerifikasi(string $status): string
{
    return match ($status) {
        'menunggu'  => 'badge-warning',
        'disetujui' => 'badge-success',
        'ditolak'   => 'badge-danger',
        default     => 'badge-secondary',
    };
}

function csrfToken(): string
{
    mulaiSession();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verifikasiCsrf(?string $token): bool
{
    mulaiSession();
    $tersimpan = $_SESSION['csrf_token'] ?? '';

    return is_string($token)
        && $tersimpan !== ''
        && hash_equals($tersimpan, $token);
}

function penggunaAktif(): ?array
{
    mulaiSession();

    if (class_exists('Auth') && method_exists('Auth', 'user')) {
        $user = Auth::user();
        return is_array($user) ? $user : null;
    }

    $user = $_SESSION['pengguna'] ?? null;

    return is_array($user) ? $user : null;
}

function sudahLogin(): bool
{
    return penggunaAktif() !== null;
}

function kelasMenuAktif(string $namaFile): string
{
    $sekarang = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    return $sekarang === $namaFile ? ' class="active"' : '';
}