<?php
declare(strict_types=1);
require __DIR__ . '/admin/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id = (int) ($_GET['id'] ?? 0);
$list = content_collection('berita');
$item = null;
foreach ($list as $b) {
    if ((int) $b['id'] === $id && ($b['status'] ?? '') === 'terbit') { $item = $b; break; }
}
if (!$item) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Berita tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$others = array_values(array_filter($list, static fn($b) => (int) $b['id'] !== $id && ($b['status'] ?? '') === 'terbit'));
usort($others, static function ($a, $b): int {
    $t = (string) ($b['tanggal'] ?? '') <=> (string) ($a['tanggal'] ?? '');
    return $t !== 0 ? $t : ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
});
$others = array_slice($others, 0, 3);

echo json_encode([
    'ok' => true,
    'item' => [
        'id' => (int) $item['id'],
        'judul' => (string) ($item['judul'] ?? ''),
        'kategori' => (string) ($item['kategori'] ?? ''),
        'tanggal' => (string) ($item['tanggal'] ?? ''),
        'penulis' => (string) ($item['penulis'] ?? ''),
        'isi' => (string) ($item['isi'] ?? ''),
        'gambar' => (string) ($item['gambar'] ?? ''),
    ],
    'lainnya' => array_map(static fn($b) => [
        'id' => (int) $b['id'],
        'judul' => (string) ($b['judul'] ?? ''),
        'tanggal' => (string) ($b['tanggal'] ?? ''),
        'gambar' => (string) ($b['gambar'] ?? ''),
    ], $others),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
