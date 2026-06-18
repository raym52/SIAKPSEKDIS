<?php
/**
 * Autentikasi — login, register, logout, rate-limiting
 */

/**
 * Menangani alur logout dua-langkah:
 *   ?logout=1       → tampilkan halaman konfirmasi (ditangani di index.php)
 *   ?logout=confirm → benar-benar hancurkan sesi dan redirect ke login
 */
function handle_logout(): bool
{
    if (!isset($_GET['logout'])) {
        return false;
    }

    if ($_GET['logout'] === 'confirm') {
        // Konfirmasi: hancurkan sesi dan redirect ke halaman login
        session_destroy();
        redirect('?');
    }

    // Nilai lain (?logout=1 / ?logout=true / dll) → tampilkan halaman konfirmasi
    return true;
}

function handle_register(PDO $pdo): ?array
{
    if (!isset($_POST['register'])) {
        return null;
    }

    verify_csrf();

    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = clean($_POST['role'] ?? '');

    // Validasi
    if (!in_array($role, ALLOWED_ROLES, true)) {
        return ['message' => 'Role tidak valid.', 'type' => 'error'];
    }
    if (strlen($username) < 3 || strlen($username) > 30) {
        return ['message' => 'Username harus 3–30 karakter.', 'type' => 'error'];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['message' => 'Username hanya boleh huruf, angka, dan underscore.', 'type' => 'error'];
    }
    if (strlen($password) < 6) {
        return ['message' => 'Password minimal 6 karakter.', 'type' => 'error'];
    }

    // Cek duplikat username
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        return ['message' => 'Username sudah digunakan.', 'type' => 'error'];
    }

    // Simpan akun baru
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)')
        ->execute([$username, $hash, $role]);

    return ['message' => 'Akun berhasil dibuat. Silakan login.', 'type' => 'success'];
}

function handle_login(PDO $pdo): ?array
{
    if (!isset($_POST['login'])) {
        return null;
    }

    verify_csrf();

    // Cek lockout
    $attempts = $_SESSION['login_attempts'] ?? 0;
    $lockout  = $_SESSION['login_lockout']  ?? 0;

    if ($attempts >= LOGIN_MAX_ATTEMPTS && time() < $lockout) {
        $menit = (int) ceil(($lockout - time()) / 60);
        return [
            'message' => "Terlalu banyak percobaan. Coba lagi dalam $menit menit.",
            'type'    => 'error',
        ];
    }

    // Reset counter jika lockout sudah habis
    if (time() >= $lockout) {
        $_SESSION['login_attempts'] = 0;
    }

    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Login berhasil
        $_SESSION['login_attempts'] = 0;
        session_regenerate_id(true);
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['user_id']  = $user['id'];
        redirect('?');
    }

    // Login gagal
    $_SESSION['login_attempts'] = ($attempts + 1);
    if ($_SESSION['login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_lockout'] = time() + LOGIN_LOCKOUT_SECONDS;
    }

    return ['message' => 'Username atau password salah.', 'type' => 'error'];
}

function get_auth(): array
{
    return [
        'role'     => $_SESSION['role']     ?? '',
        'username' => $_SESSION['username'] ?? '',
        'user_id'  => $_SESSION['user_id']  ?? null,
    ];
}

function login_attempts_warning(): ?string
{
    $attempts = $_SESSION['login_attempts'] ?? 0;
    if ($attempts >= 3 && $attempts < LOGIN_MAX_ATTEMPTS) {
        $remaining = LOGIN_MAX_ATTEMPTS - $attempts;
        return "⚠ Peringatan: $remaining percobaan tersisa sebelum akun dikunci 5 menit.";
    }
    return null;
}
