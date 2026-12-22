<?php
// Simpan paket wisata baru dari form create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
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
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaImage = '';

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

// Setelah semua isian benar, muat koneksi database dan alamat backend dari env.php.
include('assets/env.php');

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

// INSERT menambah satu baris di tabel paket_wisata. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO paket_wisata (paket, rute, kapasitas, pos, agenda, panorama)
    VALUES (?, ?, ?, ?, ?, ?)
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
    mysqli_stmt_bind_param($stmt, "ssisss", $tur_paket, $tur_rute, $tur_kapasitas, $tur_pos, $tur_agenda, $namaImage);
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

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlImage = '';
if($namaImage != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlImage = $base_url . 'assets/img/' . rawurlencode($namaImage);
}

// Status 201 berarti data baru berhasil dibuat. Kirim kembali data tersebut sebagai JSON.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        // insert_id berisi ID yang baru dibuat MySQL untuk baris ini.
        'id' => $koneksi->insert_id,
        'paket' => $tur_paket,
        'rute' => $tur_rute,
        'kapasitas' => $tur_kapasitas,
        'pos' => $tur_pos,
        'agenda' => $tur_agenda,
        'panorama' => $namaImage,
        'panorama_url' => $urlImage
    ]
]);
