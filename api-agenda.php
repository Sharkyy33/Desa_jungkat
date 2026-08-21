<?php
declare(strict_types=1);
require __DIR__ . '/admin/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$list = content_collection('agenda');
$items = array_values(array_filter($list, static fn($a) => ($a['status'] ?? '') === 'terbit'));

$bulan = trim((string) ($_GET['bulan'] ?? ''));
if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $items = array_values(array_filter($items, static fn($a) => str_starts_with((string) ($a['tanggal'] ?? ''), $bulan)));
    usort($items, static fn($a, $b) => (string) ($a['tanggal'] ?? '') <=> (string) ($b['tanggal'] ?? ''));
} else {
    $today = date('Y-m-d');
    $items = array_values(array_filter($items, static fn($a) => (string) ($a['tanggal'] ?? '') >= $today));
    usort($items, static fn($a, $b) => ((string) ($a['tanggal'] ?? '') <=> (string) ($b['tanggal'] ?? '')) ?: ((int) ($a['jam'] ?? 0) <=> (int) ($b['jam'] ?? 0)));
    $limit = (int) ($_GET['limit'] ?? 0);
    if ($limit > 0) $items = array_slice($items, 0, $limit);
}

echo json_encode([
    'ok' => true,
    'items' => array_map(static fn($a) => [
        'id' => (int) $a['id'],
        'judul' => (string) ($a['judul'] ?? ''),
        'tanggal' => (string) ($a['tanggal'] ?? ''),
        'jam' => (string) ($a['jam'] ?? ''),
        'tempat' => (string) ($a['tempat'] ?? ''),
        'deskripsi' => (string) ($a['deskripsi'] ?? ''),
    ], $items),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
