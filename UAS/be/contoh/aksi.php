<?php
// Contoh ini satu tingkat di bawah be. File tugas dua tingkat di bawah be.
// Pertahankan baris include yang ada di file tugas kalian.
require_once __DIR__ . '/../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan POST.']);
    exit();
}
// Latihan memeriksa data melalui API tanpa menyimpannya ke database.
$nama = $_POST['nama'] ?? '';
if (!is_string($nama) || mb_strlen(trim($nama)) < 3) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Periksa isian','errors'=>['nama'=>'Isi minimal tiga karakter.']]);
    exit();
}
echo json_encode(['status'=>'success','msg'=>'Data valid','data'=>['nama'=>trim($nama)]]);
