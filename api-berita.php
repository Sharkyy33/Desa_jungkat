<?php
declare(strict_types=1);
require __DIR__ . '/admin/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$list = content_collection('berita');
$items = array_values(array_filter($list, static fn($b) => ($b['status'] ?? '') === 'terbit'));

$kategori = trim((string) ($_GET['kategori'] ?? ''));
if ($kategori !== '') {
    $items = array_values(array_filter($items, static fn($b) => ($b['kategori'] ?? '') === $kategori));
}

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $terms = array_values(array_filter(preg_split('/\s+/', mb_strtolower($q))));
    $items = array_values(array_filter($items, static function ($b) use ($terms): bool {
        $hay = mb_strtolower(implode(' ', [
            $b['judul'] ?? '',
            $b['ringkas'] ?? '',
            $b['isi'] ?? '',
            $b['kategori'] ?? '',
            $b['penulis'] ?? '',
        ]));
        foreach ($terms as $t) {
            if (mb_strpos($hay, $t) === false) {
                return false;
            }
        }
        return true;
    }));
}

usort($items, static function ($a, $b): int {
    $t = (string) ($b['tanggal'] ?? '') <=> (string) ($a['tanggal'] ?? '');
    return $t !== 0 ? $t : ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
});

$total = count($items);
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = max(1, min(50, (int) ($_GET['limit'] ?? ($_GET['page_size'] ?? 9))));
$slice = array_slice($items, ($page - 1) * $pageSize, $pageSize);

$out = array_map(static fn($b) => [
    'id' => (int) $b['id'],
    'judul' => (string) ($b['judul'] ?? ''),
    'kategori' => (string) ($b['kategori'] ?? ''),
    'tanggal' => (string) ($b['tanggal'] ?? ''),
    'penulis' => (string) ($b['penulis'] ?? ''),
    'ringkas' => (string) ($b['ringkas'] ?? ''),
    'gambar' => (string) ($b['gambar'] ?? ''),
], $slice);

echo json_encode(['ok' => true, 'total' => $total, 'page' => $page, 'page_size' => $pageSize, 'items' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
