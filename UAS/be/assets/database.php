<?php
// env.php adalah konfigurasi pribadi. Jika belum ada, gunakan bawaan XAMPP.
$lokal = __DIR__.'/env.php';
require is_file($lokal) ? $lokal : __DIR__.'/env-contoh.php';

// Opsional untuk Docker Compose. Nilai ini hanya dibaca oleh PHP.
foreach (['db_host', 'db_port', 'db_user', 'db_password', 'db_name'] as $namaEnv) {
    $nilaiEnv = getenv('UAS_'.strtoupper($namaEnv));
    if ($nilaiEnv !== false) $$namaEnv = $nilaiEnv;
}
unset($nilaiEnv, $namaEnv);
require __DIR__.'/koneksi.php';
