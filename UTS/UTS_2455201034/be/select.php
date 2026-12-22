
<?php
// Kirim daftar resep kopi ke tabel di select.html, mulai dari ID terbesar.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca daftar.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Gunakan koneksi MySQL dan alamat backend yang dibuat di env.php.
include('assets/env.php');

// Siapkan alamat folder gambar.
// real_escape_string menangani karakter khusus pada alamat yang dimasukkan ke SQL.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');

// CONCAT menyambung alamat folder dengan nama file gambar.
// AS memberi hasilnya nama hasil_url.
// ORDER BY id DESC menempatkan ID terbesar di baris pertama.
$q = "
    SELECT id, minuman, resep, takaran, metode, langkah, hasil,
           IF(hasil != '', CONCAT('$urlGambar', hasil), '') AS hasil_url
    FROM resep_kopi
    ORDER BY id DESC
";

// Jalankan SELECT. Jika MySQL gagal menjalankannya, kirim status 500.
$result = $koneksi->query($q);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Ambil semua baris sebagai array dengan nama kolom sebagai kunci.
$data = $result->fetch_all(MYSQLI_ASSOC);

// JIKA DATA KOSONG
// Daftar kosong tetap dikirim sebagai array agar frontend bisa memeriksa panjangnya.
if (count($data) == 0) {
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

// Status 200 menandakan permintaan berhasil.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);

// Menutup koneksi database.
$result->free();
$koneksi->close();
?>
