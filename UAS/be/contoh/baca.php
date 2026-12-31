<?php
// Contoh API GET yang benar-benar dipakai beranda. File tugas berada satu tingkat lebih dalam.
require_once __DIR__ . '/../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan GET.']);
    exit();
}
// UNION ALL menggabungkan hasil hitung menjadi satu daftar.
$q = "
    SELECT 'Barang' AS nama, COUNT(*) AS jumlah FROM barang
    UNION ALL
    SELECT 'Pemasok' AS nama, COUNT(*) AS jumlah FROM pemasok
    UNION ALL
    SELECT 'Penerimaan' AS nama, COUNT(*) AS jumlah FROM penerimaan
";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'Periksa tabel aplikasi.']);
    exit();
}
echo json_encode(['status'=>'success','msg'=>'Data awal','data'=>$result->fetch_all(MYSQLI_ASSOC)]);
