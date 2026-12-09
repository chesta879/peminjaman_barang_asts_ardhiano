<?php
declare(strict_types=1);

$sessionPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'asasg-php-sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0700, true);
}
session_save_path($sessionPath);
session_start();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_validate(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(400);
        die('Permintaan ditolak: token keamanan tidak valid.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $page): never
{
    header('Location: ?page=' . urlencode($page));
    exit;
}

function require_login(): array
{
    if (empty($_SESSION['user'])) {
        redirect('login');
    }
    return $_SESSION['user'];
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        render('403');
        exit;
    }
    return $user;
}

function is_staff(array $user): bool
{
    return in_array($user['role'], ['admin', 'petugas'], true);
}

function log_activity(PDO $pdo, ?int $userId, string $activity, string $detail): void
{
    $stmt = $pdo->prepare('INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES (?, ?, ?)');
    $stmt->execute([$userId, $activity, $detail]);
}

function remove_item_image(?string $path): void
{
    if (!$path || !preg_match('#^uploads/barang/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) {
        return;
    }
    $file = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($file)) {
        @unlink($file);
    }
}

function mysql_client_defaults_file(): string
{
    $escape = static fn(string $value): string => '"' . strtr($value, ["\\"=>"\\\\", '"'=>'\\"', "\n"=>'\\n', "\r"=>'\\r']) . '"';
    $contents = "[client]\n"
        . 'host=' . $escape(getenv('DB_HOST') ?: DB_HOST) . "\n"
        . 'port=' . $escape(getenv('DB_PORT') ?: DB_PORT) . "\n"
        . 'user=' . $escape(getenv('DB_USER') ?: DB_USER) . "\n"
        . 'password=' . $escape(getenv('DB_PASS') ?: DB_PASS) . "\n"
        . "protocol=tcp\n";
    $path = tempnam(sys_get_temp_dir(), 'asasg-mysql-');
    if ($path === false || file_put_contents($path, $contents, LOCK_EX) === false) {
        if (is_string($path) && is_file($path)) @unlink($path);
        throw new RuntimeException('File konfigurasi sementara database tidak dapat dibuat.');
    }
    @chmod($path, 0600);
    return $path;
}

function xampp_mysql_tool(string $tool): string
{
    $extension = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
    $candidate = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $tool . $extension;
    return is_file($candidate) ? $candidate : $tool . $extension;
}

function safe_error_message(Throwable $error): string
{
    if ($error instanceof PDOException) {
        error_log(sprintf('ASASG database error [%s]: %s', date('c'), $error->getMessage()));
        return 'Terjadi kesalahan saat menyimpan data. Periksa koneksi database atau log server.';
    }
    return $error->getMessage();
}

function render(string $view, array $data = []): void
{
    extract($data);
    require __DIR__ . '/views/' . $view . '.php';
}

