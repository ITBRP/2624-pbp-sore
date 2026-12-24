<?php
// Hanya fitur dengan halaman baca yang sudah diaktifkan yang muncul di navigasi.
require_once __DIR__.'/../assets/cek-sesi.php';
$aktif = [];
foreach (glob(__DIR__.'/../../fe/*/*/baca.html') as $file) {
    if (!str_contains(file_get_contents($file), '<!-- MENU NONAKTIF -->')) {
        $aktif[] = basename(dirname($file, 2)).'/'.basename(dirname($file));
    }
}
echo json_encode(['status'=>'success','data'=>$aktif]);
