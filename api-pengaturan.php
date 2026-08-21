<?php
declare(strict_types=1);
require __DIR__ . '/admin/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$saved = read_settings();
$out = $saved !== [] ? $saved : default_settings();

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
