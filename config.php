<?php
// Basic configuration and helpers

// Database config (can be overridden by environment variables on hosting)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'kasir_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// Ensure PHP uses WITA (Asia/Makassar, UTC+08)
// Force to WITA to keep consistency across pages
date_default_timezone_set('Asia/Makassar');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // Align MySQL session timezone so CURDATE(), NOW() and TIMESTAMP display match local time (WITA)
        try { $pdo->exec("SET time_zone = '+08:00'"); } catch (Throwable $e) { /* ignore */ }
    }
    return $pdo;
}

// --- Path / URL helpers (handle deployment in subfolder or root)
function base_url_path(): string {
    static $base = null;
    if ($base !== null) return $base;
    $dir = trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    $base = $dir === '' ? '' : '/' . $dir;
    return $base;
}
function asset_url(string $file): string { return base_url_path() . '/assets/' . ltrim($file,'/'); }
function page_url(string $file): string { return base_url_path() . '/' . ltrim($file,'/'); }

function rupiah($amount): string {
    if ($amount === null) return 'Rp0';
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

function ensure_session() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

// --- Flash messages ---
function set_flash(string $type, string $message): void {
    ensure_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    ensure_session();
    if (!isset($_SESSION['flash'])) return null;
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $msg;
}

function get_cart(): array {
    ensure_session();
    return $_SESSION['cart'] ?? [];
}

function save_cart(array $cart): void {
    ensure_session();
    $_SESSION['cart'] = $cart;
}

function clear_cart(): void {
    ensure_session();
    unset($_SESSION['cart']);
}

// --- Date/Time formatting (Indonesian, WITA)
function indo_datetime_parts(string $mysqlTs): array {
    $dt = new DateTime($mysqlTs); // Asia/Makassar
    $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $w = (int)$dt->format('w');
    $n = (int)$dt->format('n');
    $time = $dt->format('H.i');
    $dateLine = $hari[$w] . ', ' . $dt->format('d') . ' ' . $bulan[$n-1] . ' ' . $dt->format('Y') . ' (WITA)';
    return ['time'=>$time, 'date'=>$dateLine];
}

// --- Auth helpers ---
function current_user(): ?array {
    ensure_session();
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return current_user() !== null;
}

function require_login(): void {
    if (!is_logged_in()) {
        $next = $_SERVER['REQUEST_URI'] ?? page_url('admin.php');
        redirect('login.php?next=' . urlencode($next));
    }
}

function attempt_login(string $username, string $password): bool {
    $stmt = db()->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        ensure_session();
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role'] ?? 'admin',
        ];
        return true;
    }
    return false;
}

function logout(): void {
    ensure_session();
    unset($_SESSION['user']);
}

?>
