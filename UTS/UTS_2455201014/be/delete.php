<?php
// Hapus satu usulan mural sesuai ID yang dipilih pada tabel di select.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima DELETE untuk menghapus data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel usulan_mural ke baris dengan ID yang diminta.
// Nama kolom sama dengan kunci JSON pada spesifikasi API.
$q = "SELECT id, dinding, seniman, gaya, luas, konsep, rancangan FROM usulan_mural WHERE id = $id";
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

// Simpan nama gambar sebelum barisnya dihapus dari database.
$row = $result->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// WHERE id membatasi penghapusan ke satu baris. Tanpa WHERE, semua baris bisa terhapus.
$sql = "DELETE FROM usulan_mural WHERE id = $id";
// Jalankan DELETE terlebih dahulu. Jika gagal, hentikan proses supaya file gambar tetap ada.
$result = mysqli_query($koneksi, $sql);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// HAPUS FILE JIKA ADA
// Setelah DELETE berhasil, cari file gambar di folder assets/img pada server.
// basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
$fileLama = __DIR__ . '/assets/img/' . basename($row['rancangan'] ?? '');
// Panggil unlink hanya jika file benar-benar ada di folder gambar.
if (is_file($fileLama)) {
    unlink($fileLama);
}

// Kirim kembali ID yang dihapus agar pemanggil dapat mengenali data yang sudah dihapus.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => ['id' => $id]
]);
