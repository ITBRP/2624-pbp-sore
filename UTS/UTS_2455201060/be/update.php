<?php
// Perbarui data paket wisata sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    // Content-Type memberi tahu PHP cara membaca data yang dikirim. Gunakan teks kosong jika header ini tidak ada.
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($tipe, 'application/x-www-form-urlencoded') === 0) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && strpos($tipe, 'multipart/form-data;') === 0) {
        // Jika fungsi ini tersedia, pisahkan isian biasa ke $_POST dan file unggahan ke $_FILES.
        [$_POST, $_FILES] = request_parse_body();
    } else {
        // Format yang dikirim tidak dapat dibaca. Beri tahu pengguna format yang bisa dipakai.
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel paket_wisata ke baris dengan ID yang diminta.
$q = "SELECT id, paket, rute, kapasitas, pos, agenda, panorama FROM paket_wisata WHERE id = $id";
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

// Data lama diperlukan jika pengguna tidak memilih gambar baru.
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

// VALIDASI ISIAN FORM
// PHP membaca nilai input dengan name="tur_paket" dari $_POST['tur_paket'].
// Kumpulkan pesan per kolom. Jika tur_paket salah, kirim pesannya dengan kunci paket.
$errors = [];

// isset memeriksa apakah data tersedia. is_string memastikan nilainya berbentuk teks.
// Tanda ! membalik hasil pemeriksaan. Dengan ||, satu syarat yang gagal sudah cukup untuk mencatat kesalahan.
// trim membuang spasi di awal dan akhir, sehingga isian yang hanya berisi spasi menjadi teks kosong dan ditolak.
if(!isset($_POST['tur_paket']) || !is_string($_POST['tur_paket'])){
    $errors['paket'] = 'tur_paket is required';
}else{
    $tur_paket = trim($_POST['tur_paket']);
    // Pola memeriksa seluruh teks dari ^ sampai $. Tanda titik menerima karakter apa saja.
    // Huruf u membuat pola membaca UTF-8. D memastikan $ cocok tepat di ujung teks.
    // {5,75} membatasi panjangnya antara 5 dan 75 karakter.
    if(!preg_match('/^.{5,75}$/uD', $tur_paket)){
        $errors['paket'] = 'Nama paket wajib diisi dan harus 5 sampai 75 karakter';
    }
}

// Periksa jenis rute di server agar nilainya tetap sesuai dengan pilihan di form.
if(!isset($_POST['tur_rute']) || !is_string($_POST['tur_rute'])){
    $errors['rute'] = 'tur_rute is required';
}else{
    $tur_rute = $_POST['tur_rute'];
    // in_array memeriksa apakah nilai yang dikirim termasuk dalam daftar yang diizinkan.
    // Parameter true membuat pemeriksaan harus sama persis, termasuk huruf besar dan kecil.
    if(!in_array($tur_rute, ['Alam', 'Budaya', 'Kuliner'], true)){
        $errors['rute'] = 'Pilih jenis rute yang tersedia';
    }
}

// Batas tamu minimal 4 dan maksimal 40. Masukkan angka saja tanpa titik atau satuan.
if(!isset($_POST['tur_kapasitas']) || !is_string($_POST['tur_kapasitas'])){
    $errors['kapasitas'] = 'tur_kapasitas is required';
}else{
    $tur_kapasitas = trim($_POST['tur_kapasitas']);
    // Pola [0-9]+ meminta satu digit atau lebih. Setelah itu periksa rentang angkanya.
    if(!preg_match('/^[0-9]+$/D', $tur_kapasitas) || $tur_kapasitas < 4 || $tur_kapasitas > 40){
        $errors['kapasitas'] = 'Batas tamu harus bilangan bulat antara 4 dan 40';
    }
}

// Titik kumpul berpola kata POS, satu spasi, lalu huruf kapital A sampai F. Contoh yang diterima adalah POS C.
if(!isset($_POST['tur_pos']) || !is_string($_POST['tur_pos'])){
    $errors['pos'] = 'tur_pos is required';
}else{
    $tur_pos = trim($_POST['tur_pos']);
    // Periksa aturan satu per satu agar pesan kesalahan menunjuk aturan yang dilanggar.
    if(!preg_match('/^POS/', $tur_pos)){
        $errors['pos'] = 'Titik kumpul harus diawali kata POS dengan huruf kapital';
    }elseif(!preg_match('/^POS [^\s]/', $tur_pos)){
        // Kata POS harus diikuti tepat satu spasi, bukan tanda hubung, tanpa spasi, atau dua spasi.
        $errors['pos'] = 'Gunakan satu spasi antara POS dan huruf lokasi.';
    }elseif(!preg_match('/^POS [A-F]$/D', $tur_pos)){
        // Setelah spasi hanya boleh ada satu huruf kapital dari A sampai F.
        $errors['pos'] = 'Huruf lokasi harus satu huruf kapital A sampai F';
    }
}

// Agenda utama berupa teks 15 sampai 200 karakter. Huruf s membuat tanda titik juga menerima baris baru dari textarea.
if(!isset($_POST['tur_agenda']) || !is_string($_POST['tur_agenda'])){
    $errors['agenda'] = 'tur_agenda is required';
}else{
    $tur_agenda = trim($_POST['tur_agenda']);
    if(!preg_match('/^.{15,200}$/usD', $tur_agenda)){
        $errors['agenda'] = 'Agenda utama wajib diisi dan harus 15 sampai 200 karakter';
    }
}

// VALIDASI GAMBAR
// $statusImage baru bernilai true setelah gambar lolos pemeriksaan.
$statusImage = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaImage = $row['panorama'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['tur_panorama']) && $_FILES['tur_panorama']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['tur_panorama'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    if($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE){
        // File yang melewati batas upload_max_filesize di php.ini juga dianggap terlalu besar.
        $errors['panorama'] = 'Ukuran gambar maksimal 2 MB';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['panorama'] = 'Gambar gagal diunggah';
    }elseif($file['size'] > 2 * 1024 * 1024){
        // PHP menghitung ukuran file dalam byte. Batas 2 MB di sini dihitung dengan 2 × 1024 × 1024.
        $errors['panorama'] = 'Ukuran gambar maksimal 2 MB';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['panorama'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusImage = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    // Status 400 memicu fungsi error di jQuery. Form menampilkan pesan di bawah isian yang salah.
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Ubah teks angka menjadi bilangan bulat agar tersimpan dan dikirim sebagai angka.
$tur_kapasitas = (int) $tur_kapasitas;

if($statusImage){
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter untuk nama file baru.
    // Dengan nama ini, dua foto yang sama-sama bernama foto.jpg bisa disimpan tanpa saling menimpa.
    $namaImage = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaImage)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel paket_wisata. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE paket_wisata SET paket = ?, rute = ?, kapasitas = ?, pos = ?, agenda = ?, panorama = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $tur_paket, masuk ke kolom paket.
    // Array di execute() hanya ada di PHP 8.1+, jadi nilai diikat dulu dengan bind_param agar jalan di PHP 7/8.0 (XAMPP lama).
    // Kode tipe: s = teks, i = bilangan bulat, sesuai urutan tanda tanya.
    mysqli_stmt_bind_param($stmt, "ssisssi", $tur_paket, $tur_rute, $tur_kapasitas, $tur_pos, $tur_agenda, $namaImage, $id);
    $result = mysqli_stmt_execute($stmt);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusImage){
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $namaImage);
    }
    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah.
if($statusImage){
    // basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
    $fileLama = __DIR__ . '/assets/img/' . basename($row['panorama'] ?? '');
    // Panggil unlink hanya jika file benar-benar ada di folder gambar.
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if($namaImage != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'paket' => $tur_paket,
        'rute' => $tur_rute,
        'kapasitas' => $tur_kapasitas,
        'pos' => $tur_pos,
        'agenda' => $tur_agenda,
        'panorama' => $namaImage,
        'panorama_url' => $urlImage
    ]
]);
