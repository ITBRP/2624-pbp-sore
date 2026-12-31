<?php
// Gunakan konfigurasi lokal bila tersedia. Tanpa salinan pun aplikasi siap dibuka.
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-store');
$lokal = __DIR__.'/env.js';
readfile(is_file($lokal) ? $lokal : __DIR__.'/env-contoh.js');
