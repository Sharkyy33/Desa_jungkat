<?php
declare(strict_types=1);

/* Endpoint publik: menerima aduan dari halaman aduan.html */

require __DIR__ . '/admin/auth.php';

$lampDir = data_path('lampiran');

function json_out(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

if (!isset($_SERVER['CONTENT_TYPE']) || stripos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') === false) {
    json_out(['ok' => false, 'message' => 'Data harus dikirim sebagai multipart/form-data.'], 415);
}

$nama = trim((string) ($_POST['nama'] ?? ''));
$nik = trim((string) ($_POST['nik'] ?? ''));
$hp = preg_replace('/[^\d]/', '', (string) ($_POST['hp'] ?? ''));
$kategori = trim((string) ($_POST['kategori'] ?? ''));
$lokasi = trim((string) ($_POST['lokasi'] ?? ''));
$isi = trim((string) ($_POST['isi'] ?? ''));
$syarat = (string) ($_POST['syarat'] ?? '');

$allowedKategori = ['infrastruktur', 'lingkungan', 'layanan', 'keamanan', 'lainnya'];

$errors = [];
if (mb_strlen($nama) < 3) $errors['nama'] = 'Nama terlalu pendek.';
if (!preg_match('/^\d{16}$/', $nik)) $errors['nik'] = 'NIK harus 16 digit angka.';
if (!preg_match('/^(0|62|8)\d{8,12}$/', $hp)) $errors['hp'] = 'Nomor HP tidak valid.';
if (!in_array($kategori, $allowedKategori, true)) $errors['kategori'] = 'Kategori tidak valid.';
if (mb_strlen($lokasi) < 5) $errors['lokasi'] = 'Lokasi terlalu pendek.';
if (mb_strlen($isi) < 20) $errors['isi'] = 'Isi aduan minimal 20 karakter.';
if (!in_array($syarat, ['on', '1', 'true'], true)) $errors['syarat'] = 'Syarat harus disetujui.';

/* Validasi file */
$files = [];
$maxFiles = 3;
$maxSize = 5 * 1024 * 1024;
if (isset($_FILES['files'])) {
    $up = $_FILES['files'];
    $count = is_array($up['name']) ? count($up['name']) : ($up['error'] === UPLOAD_ERR_NO_FILE ? 0 : 1);
    if ($count > $maxFiles) {
        $errors['files'] = 'Maksimal ' . $maxFiles . ' file lampiran.';
    } else {
        $names = is_array($up['name']) ? $up['name'] : [$up['name']];
        $types = is_array($up['type']) ? $up['type'] : [$up['type']];
        $errorsF = is_array($up['error']) ? $up['error'] : [$up['error']];
        $sizes = is_array($up['size']) ? $up['size'] : [$up['size']];
        $tmps = is_array($up['tmp_name']) ? $up['tmp_name'] : [$up['tmp_name']];
        foreach ($names as $i => $name) {
            if ($errorsF[$i] === UPLOAD_ERR_NO_FILE) continue;
            if ($errorsF[$i] !== UPLOAD_ERR_OK) { $errors['files'] = 'Gagal mengunggah: ' . $name; break; }
            $size = (int) $sizes[$i];
            $type = (string) $types[$i];
            if ($size > $maxSize) { $errors['files'] = 'File "' . $name . '" melebihi 5 MB.'; break; }
            if (!preg_match('#^(image/|application/pdf)#', $type)) { $errors['files'] = 'File "' . $name . '" harus gambar atau PDF.'; break; }
            $files[] = ['tmp' => $tmps[$i], 'name' => preg_replace('/[^\w.\- ]+/u', '_', basename((string) $name)), 'type' => $type, 'size' => $size];
        }
    }
}

if ($errors) {
    json_out(['ok' => false, 'errors' => $errors, 'message' => 'Periksa kembali isian Anda.'], 422);
}

if (!is_dir($lampDir) && !mkdir($lampDir, 0775, true)) {
    json_out(['ok' => false, 'message' => 'Terjadi kesalahan server.'], 500);
}

/* Simpan lampiran */
$savedFiles = [];
foreach ($files as $f) {
    $ext = 'jpg';
    if ($f['type'] === 'application/pdf') {
        $ext = 'pdf';
    } elseif (strpos($f['type'], 'image/') === 0) {
        $extMap = ['image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg'];
        $ext = $extMap[$f['type']] ?? 'jpg';
    }
    $saved = uniqid('lamp-', true) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp'], $lampDir . '/' . $saved)) {
        json_out(['ok' => false, 'message' => 'Gagal menyimpan lampiran.'], 500);
    }
    $savedFiles[] = [
        'name' => $f['name'] !== '' ? $f['name'] : 'lampiran.' . $ext,
        'saved' => $saved,
        'size' => (string) round($f['size'] / 1024),
        'type' => $f['type'],
    ];
}

/* Baca data aduan */
$list = read_aduan();
$nextId = 1;
foreach ($list as $a) { if ((int) ($a['id'] ?? 0) >= $nextId) $nextId = (int) $a['id'] + 1; }

/* Anti-spam: maksimal 5 aduan per IP per 24 jam */
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$dayStart = strtotime('today');
$countToday = 0;
foreach ($list as $a) {
    if (($a['ip'] ?? '') === $ip && (int) ($a['waktu'] ?? 0) >= $dayStart) $countToday++;
}
if ($countToday >= 5) {
    json_out(['ok' => false, 'message' => 'Terlalu banyak aduan hari ini. Coba lagi besok.'], 429);
}

$tracking = 'ADJ-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

$entry = [
    'id' => $nextId,
    'tracking' => $tracking,
    'nama' => $nama,
    'nik' => $nik,
    'hp' => $hp,
    'kategori' => $kategori,
    'lokasi' => $lokasi,
    'isi' => $isi,
    'files' => $savedFiles,
    'status' => 'baru',
    'tanggal' => date('c'),
    'waktu' => time(),
    'ip' => $ip,
];

$list[] = $entry;
if (!write_aduan($list)) {
    json_out(['ok' => false, 'message' => 'Terjadi kesalahan server.'], 500);
}

json_out(['ok' => true, 'tracking' => $tracking, 'message' => 'Aduan berhasil dikirim.']);
