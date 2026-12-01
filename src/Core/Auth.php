<?php
declare(strict_types=1);

class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function login(array $pengguna): void
    {
        self::startSession();
        session_regenerate_id(true);

        $_SESSION['admin'] = [
            'id_pengguna' => (int) $pengguna['id_pengguna'],
            'nama' => (string) $pengguna['nama'],
            'username' => (string) $pengguna['username'],
            'role' => (string) ($pengguna['role'] ?? 'admin'),
        ];
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION['admin']);
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        self::startSession();

        return isset($_SESSION['admin']['id_pengguna']);
    }

    public static function user(): ?array
    {
        self::startSession();

        return $_SESSION['admin'] ?? null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user !== null ? (int) $user['id_pengguna'] : null;
    }

    public static function requireLogin(string $redirectTo = 'admin-login.php'): void
    {
        if (!self::check()) {
            header('Location: ' . $redirectTo);
            exit;
        }
    }
}