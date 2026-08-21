<?php
declare(strict_types=1);
require __DIR__ . '/admin/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$list = content_collection('layanan');
$items = array_values(array_filter($list, static fn($a) => ($a['status'] ?? '') === 'terbit'));

echo json_encode([
    'ok' => true,
    'items' => array_map(static fn($a) => [
        'id' => (int) $a['id'],
        'nama' => (string) ($a['nama'] ?? ''),
        'deskripsi' => (string) ($a['deskripsi'] ?? ''),
        'kategori' => (string) ($a['kategori'] ?? ''),
        'durasi' => (string) ($a['durasi'] ?? ''),
        'biaya' => (string) ($a['biaya'] ?? ''),
        'url' => (string) ($a['url'] ?? ''),
    ], $items),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
