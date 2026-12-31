<?php
require_once __DIR__.'/../assets/cek-sesi.php';

// Misalnya fe/buku/katalog/baca.html mendaftarkan buku/katalog.
function folderFitur($pola) {
    $hasil = [];
    foreach (glob($pola) ?: [] as $file) {
        if (is_file($file)) {
            $hasil[] = basename(dirname($file, 2)).'/'.basename(dirname($file));
        }
    }
    return $hasil;
}

echo json_encode([
    'status' => 'success',
    'data' => folderFitur(__DIR__.'/../../fe/*/*/baca.html'),
    'aksi' => folderFitur(__DIR__.'/../../fe/*/*/aksi.html'),
    'api' => folderFitur(__DIR__.'/../*/*/baca.php')
]);
