<?php
// Jalankan dari localhost setelah membuat database kosong dan menyalin env.php.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
function selesai($kode, $pesan) {
    http_response_code($kode);
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>Instalasi UAS</title><link rel="stylesheet" href="fe/assets/bootstrap.min.css"><link rel="stylesheet" href="fe/assets/kelas.css">';
    echo '<main class="container my-5"><section class="panel"><h1>Instalasi UAS</h1><p>'.htmlspecialchars($pesan).'</p>';
    echo '<a class="btn btn-primary" href="index.html">Halaman login</a> <a class="btn" href="petunjuk.html">Petunjuk</a></section></main></html>';
    exit;
}
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1','::ffff:127.0.0.1'], true)
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    selesai(403, 'Buka alamat install.php langsung dari localhost.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') selesai(405, 'Buka install.php lewat browser.');
if (!is_file(__DIR__.'/be/assets/env.php')) selesai(400, 'Salin env-contoh.php menjadi env.php di be/assets lalu sesuaikan koneksinya.');
require __DIR__.'/be/assets/env.php';
require __DIR__.'/be/assets/koneksi.php';
if (!$ada) selesai(400, 'Buat database kosong di phpMyAdmin sesuai nama pada env.php.');
$kunci = $koneksi->prepare('SELECT GET_LOCK(?, 5) AS ok');
$namaKunci = 'uas_'.sha1($db_name);
if (!$kunci || !$kunci->bind_param('s', $namaKunci) || !$kunci->execute() || !$kunci->get_result()->fetch_assoc()['ok']) {
    selesai(409, 'Instalasi lain sedang berjalan. Silakan coba lagi.');
}
// Tolak database proyek lain. Migrasi 002 berbeda untuk setiap kelas.
$tabel = $koneksi->query('SHOW TABLES');
if (!$tabel || ($tabel->num_rows && !$koneksi->query('SELECT nama FROM uas_migrasi LIMIT 1'))) {
    selesai(409, 'Database sudah berisi tabel lain. Gunakan database kosong khusus kelas ini.');
}
if (!$koneksi->query('CREATE TABLE IF NOT EXISTS uas_migrasi (nama VARCHAR(150) PRIMARY KEY, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB')) {
    selesai(500, 'Periksa izin membuat tabel.');
}
$riwayat = $koneksi->query('SELECT nama FROM uas_migrasi');
$sudah = array_column($riwayat->fetch_all(MYSQLI_ASSOC), 'nama');
$folder = __DIR__.'/be/migrations/';
foreach ($sudah as $nama) {
    if (str_starts_with($nama, '002_') && !is_file($folder.basename($nama))) {
        selesai(409, 'Database ini milik kelas lain. Periksa env.php.');
    }
}
foreach (glob($folder.'*.sql') as $file) {
    $nama = basename($file);
    if (in_array($nama, $sudah, true)) continue;
    $catat = $koneksi->prepare('INSERT INTO uas_migrasi(nama) VALUES (?)');
    $koneksi->begin_transaction();
    if (!$catat || !$catat->bind_param('s', $nama) || !$koneksi->query(file_get_contents($file))
        || !$catat->execute() || !$koneksi->commit()) {
        $koneksi->rollback();
        selesai(500, 'Periksa migrasi '.$nama.' lalu buka kembali halaman ini.');
    }
}
// Password awal hanya untuk latihan lokal. Instalasi ulang tidak akan mereset akun.
$akun = $koneksi->query("SELECT id FROM pengguna WHERE username='admin'");
if (!$akun) selesai(500, 'Periksa struktur tabel pengguna.');
if ($akun->num_rows) selesai(200, 'Tabel siap. Akun admin sudah tersedia dan sandi lama tetap berlaku.');
$stmt = $koneksi->prepare("INSERT INTO pengguna(username,password_hash,nama) VALUES ('admin',?,'Administrator')");
$hash = password_hash('admin', PASSWORD_DEFAULT);
if (!$stmt || !$stmt->bind_param('s', $hash) || !$stmt->execute()) selesai(500, 'Akun admin gagal dibuat.');
selesai(200, 'Tabel dan data awal siap. Masuk dengan username admin dan password admin. Khusus latihan lokal.');
