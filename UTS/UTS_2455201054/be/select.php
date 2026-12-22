
<?php
// Kirim daftar peserta kelas renang ke tabel di select.html, mulai dari ID terbesar.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca daftar.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Gunakan koneksi MySQL dan alamat backend yang dibuat di env.php.
include('assets/env.php');

// Siapkan alamat folder kartu latihan.
// real_escape_string menangani karakter khusus saat alamat dimasukkan ke SQL.
// Jika nama file kosong, IF mengembalikan string kosong untuk kartu_url.
$urlKartu = $koneksi->real_escape_string($base_url . 'assets/img/');

// CONCAT menyambung alamat folder dengan nama file.
// AS memberi hasilnya nama kartu_url.
// ORDER BY id DESC menempatkan ID terbesar di baris pertama.
// Nama kolom database renang_peserta dikirim sebagai peserta agar sesuai dengan select.html.
$q = "
    SELECT
        id,
        renang_peserta AS peserta,
        renang_level AS level,
        renang_lintasan AS lintasan,
        renang_gaya AS gaya,
        renang_target AS target,
        renang_kartu AS kartu,
        IF(renang_kartu != '', CONCAT('$urlKartu', renang_kartu), '') AS kartu_url
    FROM kelas_renang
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
// Contohnya, $data[0]['peserta'] membaca nama peserta pada baris pertama jika ada data.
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
// jQuery membaca daftar ini melalui res.data.
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
], JSON_UNESCAPED_UNICODE);
