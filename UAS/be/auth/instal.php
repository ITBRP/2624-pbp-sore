<?php
// Instalasi hanya melalui formulir di komputer lokal. Tidak pernah DROP atau TRUNCATE.
require_once __DIR__ . '/../assets/awal.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1','::ffff:127.0.0.1'])
    || !isset($_SESSION['setup']) || !is_string($_POST['setup'] ?? null) || !hash_equals($_SESSION['setup'], $_POST['setup'])) {
    http_response_code(403);
    echo json_encode(['status'=>'error','msg'=>'Buka ulang halaman melalui localhost.']);
    exit();
}
require __DIR__.'/pengaturan.php';
// Hanya petugas yang sudah login boleh menambah tabel demo pada versi lama.
if (isset($_POST['perbarui'])) {
    if (empty($_SESSION['pengguna_id']) || !$tersimpan || !$koneksi->query('SELECT nama FROM uas_migrasi LIMIT 1')) {
        http_response_code(403);
        echo json_encode(['status'=>'error','msg'=>'Silakan login terlebih dahulu.']);
        exit();
    }
    if (!$koneksi->query(file_get_contents(__DIR__.'/../migrations/008_catatan_demo.sql')) ||
        !$koneksi->query("INSERT IGNORE INTO uas_migrasi(nama) VALUES ('008_catatan_demo.sql')")) {
        http_response_code(500);
        echo json_encode(['status'=>'error','msg'=>'Periksa izin membuat tabel demo.']);
        exit();
    }
    echo json_encode(['status'=>'success','msg'=>'Tabel demo siap.']);
    exit();
}
$user = $_POST['username'] ?? '';
$pass = $_POST['password'] ?? '';
if (!is_string($user) || !preg_match('/^[a-zA-Z0-9_]{3,30}$/D', $user) || !is_string($pass) || strlen($pass)<8 || strlen($pass)>72 || str_contains($pass, chr(0))) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Username 3–30 huruf, angka atau garis bawah. Password 8–72 byte.']);
    exit();
}
if (!preg_match('/^[a-zA-Z0-9_]+$/D',$db_name)) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Periksa nama database.']);
    exit();
}
// Kunci mencegah dua tab menjalankan instalasi pada saat yang sama.
$lock = $koneksi->query("SELECT GET_LOCK('setup_$db_name', 3) AS berhasil");
if (!$lock || $lock->fetch_assoc()['berhasil'] != 1) {
    http_response_code(409);
    echo json_encode(['status'=>'error','msg'=>'Instalasi sedang diproses.']);
    exit();
}
// Jangan menyentuh database lama milik pengguna. Penanda hanya dibuat pada database kosong.
$tables = $koneksi->query('SHOW TABLES');
if (!$tables || ($tables->num_rows>0 && !$koneksi->query('SELECT nama FROM uas_migrasi LIMIT 1'))) {
    http_response_code(409);
    echo json_encode(['status'=>'error','msg'=>'Database telah berisi tabel lain. Gunakan nama database kosong di env.php.']);
    exit();
}
$cek = $koneksi->query('SELECT id FROM pengguna LIMIT 1');
if ($cek && $cek->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['status'=>'error','msg'=>'Aplikasi sudah terpasang. Silakan masuk.']);
    exit();
}
// Simpan sekali setelah database diperiksa. Mode x mencegah penimpaan env milik pengguna.
if (!$tersimpan) {
    $isi = "<?php\n// Lokal. Jangan commit file ini.\n";
    foreach (['db_host','db_port','db_user','db_password','db_name'] as $key) {
        $isi .= '$'.$key.' = '.var_export($$key, true).";\n";
    }
    $path = __DIR__.'/../assets/env.php';
    $file = @fopen($path, 'x');
    if (!$file || fwrite($file, $isi) !== strlen($isi)) {
        if ($file) {
            fclose($file);
            unlink($path);
        }
        http_response_code(500);
        echo json_encode(['status'=>'error','msg'=>'Periksa izin tulis be/assets atau salin env-contoh.php ke env.php dan sesuaikan koneksi. Muat ulang.']);
        exit();
    }
    fclose($file);
    @chmod($path, 0600);
}
$koneksi->query('CREATE TABLE IF NOT EXISTS uas_migrasi (nama VARCHAR(150) PRIMARY KEY, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
// Satu query per file. Migrasi yang sudah berhasil dilewati jika koneksi sempat terputus.
$files = glob(__DIR__.'/../migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $nama = $koneksi->real_escape_string(basename($file));
    $cek = $koneksi->query("SELECT nama FROM uas_migrasi WHERE nama='$nama'");
    if ($cek && $cek->num_rows > 0) {
        continue;
    }
    if (!$cek || !$koneksi->query(file_get_contents($file)) || !$koneksi->query("INSERT INTO uas_migrasi(nama) VALUES ('$nama')")) {
        http_response_code(500);
        echo json_encode(['status'=>'error','msg'=>'Periksa file migrasi '.$nama.' dan izin MySQL.']);
        exit();
    }
}
// Akun disimpan setelah seluruh migrasi berhasil. Password asli tidak ditulis ke file.
$stmt = $koneksi->prepare("INSERT INTO pengguna(username,password_hash,nama) VALUES (?,?,?)");
if (!$stmt || !$stmt->execute([$user,password_hash($pass,PASSWORD_DEFAULT),$user])) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'Akun belum berhasil dibuat. Periksa tabel pengguna.']);
    exit();
}
unset($_SESSION['setup']);
http_response_code(201);
echo json_encode(['status'=>'success','msg'=>'Instalasi selesai. Silakan masuk.']);
