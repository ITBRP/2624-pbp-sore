<?php
// Gunakan konfigurasi lokal bila tersedia. Tanpa salinan pun aplikasi siap dibuka.
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');
$lokal = __DIR__.'/env.js';
readfile(is_file($lokal) ? $lokal : __DIR__.'/env-contoh.js');

// Menu ditemukan di server frontend, meskipun API berjalan di port lain.
$fitur = ['baca'=>[], 'aksi'=>[]];
foreach (['baca','aksi'] as $bagian) {
    foreach (glob(__DIR__.'/../*/*/'.$bagian.'.html') ?: [] as $file) {
        if (is_file($file)) $fitur[$bagian][] = basename(dirname($file, 2)).'/'.basename(dirname($file));
    }
}
echo "\nvar halamanFitur = ".json_encode($fitur, JSON_HEX_TAG).";\n";
echo "var base_url = new URL('./', (window.uasBackend || new URL('be/', location.href).href).replace(/\/$/, '') + '/').href;\n";
