<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

function render_flash(): string {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!$f) return '';
    $cls = ($f['type'] === 'ok') ? 'alert--ok' : 'alert--error';
    return '<div class="alert ' . $cls . '" style="margin-bottom:16px">' . e((string) $f['msg']) . '</div>';
}

function content_file(string $name): string {
    return data_path($name . '.data.php');
}

function content_collection(string $name): array {
    return read_json_php(content_file($name));
}

function content_save(string $name, array $list): bool {
    return write_json_php(content_file($name), $list);
}

function content_next_id(array $list): int {
    $id = 1;
    foreach ($list as $a) { if ((int) ($a['id'] ?? 0) >= $id) $id = (int) $a['id'] + 1; }
    return $id;
}

function settings_file(): string {
    return data_path('pengaturan.data.php');
}

function read_settings(): array {
    $f = settings_file();
    if (!file_exists($f)) return [];
    if (!defined('DJ_CTX')) define('DJ_CTX', true);
    $data = @require $f;
    return is_array($data) ? $data : [];
}

function write_settings(array $data): bool {
    $f = settings_file();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $safe = str_replace(['\\', "'"], ['\\\\', "\\'"], $json);
    $content = "<?php\nif (!defined('DJ_CTX')) { http_response_code(403); exit; }\nreturn json_decode('" . $safe . "', true);\n";
    $tmp = $f . '.tmp';
    if (@file_put_contents($tmp, $content) === false) return false;
    return @rename($tmp, $f);
}

function default_settings(): array {
    return [
        'identitas' => [
            'nama_desa' => 'Desa Jongkat',
            'kabupaten' => 'Kabupaten Mempawah',
            'alamat' => 'Jl Raya Jongkat, Desa Jongkat, Kec Jongkat, Kab Mempawah, Kalimantan Barat',
            'telepon' => '0821-5567-8910',
            'whatsapp' => '6282155678910',
            'email' => 'info@desajongkat.go.id',
            'cuaca' => '27&deg;C Berawan',
            'jam_layanan' => 'Senin - Jumat : 08.00 - 16.00 WIB<br>Sabtu : 09.00 - 12.00 WIB',
            'footer_tentang' => 'Website resmi Pemerintah Desa Jongkat menyajikan informasi pelayanan publik, berita kegiatan, dan data kependudukan secara transparan dan akuntabel.',
            'copyright' => '&copy; 2026 Pemerintah Desa Jongkat. Seluruh hak cipta dilindungi.',
        ],
        'statistik' => [
            ['nilai' => '3.847'],
            ['nilai' => '1.241'],
            ['nilai' => '16'],
            ['nilai' => '100%'],
        ],
        'hero' => [
            [
                'tag' => 'Selamat Datang',
                'judul' => 'Website Resmi Desa Jongkat',
                'deskripsi' => 'Portal resmi Pemerintah Desa Jongkat untuk menyajikan informasi, layanan publik, dan agenda kegiatan desa secara transparan.',
                'btn_teks' => 'Selengkapnya',
                'btn_link' => 'index.html',
                'gambar' => 'https://images.pexels.com/photos/6532466/pexels-photo-6532466.jpeg?auto=compress&cs=tinysrgb&w=1600&h=1000&fit=crop',
            ],
            [
                'tag' => 'Pembangunan',
                'judul' => 'Membangun Desa Menuju Kemandirian',
                'deskripsi' => 'Berbagai program pembangunan infrastruktur dan pemberdayaan masyarakat terus diupayakan Pemerintah Desa Jongkat.',
                'btn_teks' => 'Lihat Berita',
                'btn_link' => 'berita.html',
                'gambar' => 'https://images.pexels.com/photos/34538420/pexels-photo-34538420.jpeg?auto=compress&cs=tinysrgb&w=1600&h=1000&fit=crop',
            ],
            [
                'tag' => 'Pelayanan',
                'judul' => 'Layanan Administrasi Desa yang Mudah',
                'deskripsi' => 'Ajukan surat keterangan, KTP, dan layanan administrasi lainnya secara mudah dan cepat di kantor desa.',
                'btn_teks' => 'Daftar Layanan',
                'btn_link' => 'layanan.html',
                'gambar' => 'https://images.pexels.com/photos/33661408/pexels-photo-33661408.jpeg?auto=compress&cs=tinysrgb&w=1600&h=1000&fit=crop',
            ],
        ],
        'sosmed' => [
            ['nama' => 'Facebook', 'url' => '#'],
            ['nama' => 'Instagram', 'url' => '#'],
            ['nama' => 'YouTube', 'url' => '#'],
            ['nama' => 'WhatsApp', 'url' => 'https://wa.me/6282155678910'],
        ],
        'etalase' => [
            ['judul' => 'Pemerintahan Desa', 'link' => 'profil.html', 'gambar' => 'https://images.pexels.com/photos/8178061/pexels-photo-8178061.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Pendidikan', 'link' => 'berita.html', 'gambar' => 'https://images.pexels.com/photos/35865718/pexels-photo-35865718.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Kesehatan', 'link' => 'layanan.html', 'gambar' => 'https://images.pexels.com/photos/12193090/pexels-photo-12193090.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Layanan Publik', 'link' => 'layanan.html', 'gambar' => 'https://images.pexels.com/photos/6532466/pexels-photo-6532466.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Keagamaan', 'link' => 'berita.html', 'gambar' => 'https://images.pexels.com/photos/20739008/pexels-photo-20739008.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Wisata Mangrove', 'link' => 'profil.html', 'gambar' => 'https://images.pexels.com/photos/29137616/pexels-photo-29137616.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'UMKM &amp; Produk Unggulan', 'link' => 'berita.html', 'gambar' => 'https://images.pexels.com/photos/32081047/pexels-photo-32081047.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Pertanian &amp; Perikanan', 'link' => 'berita.html', 'gambar' => 'https://images.pexels.com/photos/31203928/pexels-photo-31203928.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Sosial &amp; Budaya', 'link' => 'berita.html', 'gambar' => 'https://images.pexels.com/photos/30228874/pexels-photo-30228874.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['judul' => 'Statistik Penduduk', 'link' => 'index.html#layanan', 'gambar' => 'https://images.pexels.com/photos/37876960/pexels-photo-37876960.jpeg?auto=compress&cs=tinysrgb&w=800'],
        ],
    ];
}

function content_delete_img(?string $path): void {
    if (!$path || !is_string($path)) return;
    if (strpos($path, 'img/uploads/') === 0) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) @unlink($full);
    }
}

function uploads_dir(): string {
    $dir = __DIR__ . '/../img/uploads';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return $dir;
}

function handle_image_upload(string $field): ?string {
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $u = $_FILES[$field];
    if ($u['error'] !== UPLOAD_ERR_OK) return null;
    if ($u['size'] > 2 * 1024 * 1024) return null;
    if (!preg_match('#^image/#', (string) $u['type'])) return null;
    $extMap = ['image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg'];
    $ext = $extMap[$u['type']] ?? null;
    if (!$ext) return null;
    $saved = uniqid('img-', true) . '.' . $ext;
    if (!@move_uploaded_file($u['tmp_name'], uploads_dir() . '/' . $saved)) return null;
    return 'img/uploads/' . $saved;
}

function is_valid_url(string $u): bool {
    return filter_var($u, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#', $u) === 1;
}
