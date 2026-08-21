<?php
declare(strict_types=1);

$cfg = require __DIR__ . '/config.php';

function cfg(string $key, $default = null) {
    global $cfg;
    return $cfg[$key] ?? $default;
}

function start_admin_session(): void {
    $name = cfg('session_name', 'DJ_ADMIN_SESSION');
    $lifetime = (int) cfg('session_lifetime', 7200);
    session_name($name);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > $lifetime) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['created'] = time();
    }
}

function is_logged_in(): bool {
    return isset($_SESSION['admin_id']) && hash_equals(cfg('admin_user', ''), (string) $_SESSION['admin_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}

function admin_username(): string {
    return (string) ($_SESSION['admin_id'] ?? cfg('admin_user', 'admin'));
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): bool {
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

function client_ip(): string {
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- Penyimpanan data (file PHP ber-penjaga) ---------- */

function data_path(string $name): string {
    return rtrim((string) cfg('data_dir', __DIR__ . '/../data'), '/\\') . DIRECTORY_SEPARATOR . $name;
}

function attempts_file(): string {
    return data_path('attempts.data.php');
}

function aduan_file(): string {
    return data_path('aduan.data.php');
}

function read_json_php(string $file): array {
    if (!file_exists($file)) return [];
    if (!defined('DJ_CTX')) define('DJ_CTX', true);
    $data = @require $file;
    return is_array($data) ? array_values($data) : [];
}

function write_json_php(string $file, array $data): bool {
    $json = json_encode(array_values($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $safe = str_replace(['\\', "'"], ['\\\\', "\\'"], $json);
    $content = "<?php\nif (!defined('DJ_CTX')) { http_response_code(403); exit; }\nreturn json_decode('" . $safe . "', true);\n";
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $content) === false) return false;
    return @rename($tmp, $file);
}

function read_aduan(): array {
    return read_json_php(aduan_file());
}

function write_aduan(array $list): bool {
    return write_json_php(aduan_file(), $list);
}

function is_locked_out(): bool {
    $max = (int) cfg('max_attempts', 5);
    $window = (int) cfg('lockout_minutes', 15) * 60;
    $data = read_json_php(attempts_file());
    $ip = client_ip();
    if (!isset($data[$ip])) return false;
    $attempts = $data[$ip];
    return is_array($attempts) && (int) $attempts['count'] >= $max && (time() - (int) $attempts['first']) < $window;
}

function mutate_attempts(callable $fn): void {
    $data = read_json_php(attempts_file());
    $result = $fn($data);
    if (is_array($result)) {
        write_json_php(attempts_file(), $result);
    }
}

function record_failed_login(): void {
    $ip = client_ip();
    $now = time();
    $window = (int) cfg('lockout_minutes', 15) * 60;
    mutate_attempts(static function (array $data) use ($ip, $now, $window): array {
        $current = $data[$ip] ?? ['count' => 0, 'first' => $now];
        if ($now - (int) $current['first'] > $window) {
            $current = ['count' => 0, 'first' => $now];
        }
        $current['count'] = (int) $current['count'] + 1;
        $data[$ip] = $current;
        return $data;
    });
}

function reset_login_attempts(): void {
    $ip = client_ip();
    mutate_attempts(static function (array $data) use ($ip): array {
        unset($data[$ip]);
        return $data;
    });
}

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function mask_identity(string $v): string {
    if ($v === '') return '-';
    $len = mb_strlen($v);
    if ($len <= 4) return str_repeat('*', $len);
    return mb_substr($v, 0, 2) . str_repeat('*', max(1, $len - 4)) . mb_substr($v, -2);
}

function status_badge(string $status): string {
    $map = [
        'baru'     => ['Baru', 'badge--baru'],
        'proses'   => ['Diproses', 'badge--proses'],
        'selesai'  => ['Selesai', 'badge--selesai'],
    ];
    [$label, $class] = $map[$status] ?? [$status, 'badge--baru'];
    return '<span class="badge ' . $class . '">' . e($label) . '</span>';
}
