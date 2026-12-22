<?php
// Kirim daftar reservasi ke select.html, mulai dari ID terbesar.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca daftar.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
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

// Siapkan alamat folder gambar. real_escape_string menangani karakter khusus saat alamat dimasukkan ke SQL.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');
// CONCAT menyambung alamat folder dengan nama file. AS memberi hasilnya nama referensi_url.
// Jika nama file kosong, IF mengembalikan teks kosong. ORDER BY id DESC menempatkan ID terbesar di baris pertama.
$q = "
    SELECT id, pelanggan, jam, layanan, kursi, kapster, referensi,
           IF(referensi != '', CONCAT('$urlGambar', referensi), '') AS referensi_url
    FROM reservasi_pangkas
    ORDER BY id DESC
";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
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

// Ubah id dan kursi menjadi angka agar JSON-nya sesuai contoh API.
foreach ($data as $i => $baris) {
    $data[$i]['id'] = (int) $baris['id'];
    $data[$i]['kursi'] = (int) $baris['kursi'];
}

// JIKA DATA KOSONG
// Daftar kosong tetap dikirim sebagai array agar frontend bisa memeriksa panjangnya.
if (count($data) == 0) {
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

// Status 200 menandakan permintaan berhasil. jQuery membaca daftar ini melalui res.data.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
