<?php
// SR-055 · Hapus pemasok. Pertahankan include untuk sesi dan koneksi MySQL.
require_once __DIR__ . '/../../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Metode tidak didukung.']);
    exit();
}
// Tabel pemasok+penerimaan. Parameter id.
// Ganti respons 501 di bawah dengan pekerjaan pada Issue. Lihat be/contoh/catatan.php.
http_response_code(501);
echo json_encode(['status'=>'error','msg'=>'SR-055 belum diimplementasikan.']);
