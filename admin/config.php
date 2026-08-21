<?php
declare(strict_types=1);

return [
    'admin_user'         => 'admin',
    'admin_password_hash' => (static function (): string {
        $f = __DIR__ . '/../data/admin_pass.php';
        if (!defined('DJ_CTX')) define('DJ_CTX', true);
        $h = file_exists($f) ? (require $f) : '';
        return is_string($h) ? $h : '';
    })(),
    'session_name'       => 'DJ_ADMIN_SESSION',
    'session_lifetime'   => 7200,
    'session_secret'     => 'dj-adm-8f3k2m9q7x',
'data_dir'           => __DIR__ . '/../data',
    'max_attempts'       => 5,
    'lockout_minutes'    => 15,
];
