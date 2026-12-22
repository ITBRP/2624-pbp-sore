<?php
require_once __DIR__ . '/assets/env.php';

function send_json($http_code, $payload)
{
    http_response_code($http_code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_method($expected)
{
    $actual = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
    if ($actual !== strtoupper($expected)) {
        header('Allow: ' . strtoupper($expected));
        send_json(405, array('status' => 'error', 'msg' => 'Method tidak diizinkan'));
    }
}

function db_connection()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $connection->set_charset('utf8mb4');
    return $connection;
}

function json_error($http_code, $message, $errors = null)
{
    $payload = array('status' => 'error', 'msg' => $message);
    if ($errors !== null) {
        $payload['errors'] = $errors;
    }
    send_json($http_code, $payload);
}

function positive_id($raw)
{
    if (is_array($raw) || is_object($raw)) {
        return false;
    }
    $value = (string) $raw;
    if ($value === '' || !preg_match('/^[0-9]+$/', $value)) {
        return false;
    }
    $id = (int) $value;
    return $id > 0 ? $id : false;
}

function validate_fields($source)
{
    $rules = array(
        'bibit_penerima' => 'penerima',
        'bibit_tanaman' => 'tanaman',
        'bibit_wilayah' => 'wilayah',
        'bibit_jumlah' => 'jumlah',
        'bibit_media' => 'media'
    );
    $values = array();
    $errors = array();

    foreach ($rules as $input_name => $column_name) {
        if (!array_key_exists($input_name, $source) || is_array($source[$input_name]) || is_object($source[$input_name])) {
            $values[$column_name] = '';
            $errors[$column_name] = 'Isian wajib dikirim dan tidak boleh kosong.';
            continue;
        }
        $value = trim((string) $source[$input_name]);
        $values[$column_name] = $value;
        if ($value === '') {
            $errors[$column_name] = 'Isian wajib tidak boleh kosong atau hanya berisi spasi.';
        }
    }

    if (!isset($errors['penerima']) && !preg_match('/^[\p{L}\p{N} ]{4,60}$/u', $values['penerima'])) {
        $errors['penerima'] = 'Kelompok penerima harus 4–60 karakter dan hanya berisi huruf, angka, serta spasi.';
    }
    if (!isset($errors['tanaman']) && !preg_match('/^[\p{L} ]{3,45}$/u', $values['tanaman'])) {
        $errors['tanaman'] = 'Nama tanaman harus 3–45 karakter dan hanya berisi huruf serta spasi.';
    }
    if (!isset($errors['wilayah']) && !preg_match('/^RW-(0[1-9]|1[0-9]|20)$/', $values['wilayah'])) {
        $errors['wilayah'] = 'Kode wilayah harus berada antara RW-01 dan RW-20.';
    }
    if (!isset($errors['jumlah'])) {
        $jumlah_raw = $values['jumlah'];
        if (!preg_match('/^[0-9]+$/', $jumlah_raw)) {
            $errors['jumlah'] = 'Jumlah bibit harus berupa bilangan bulat.';
        } else {
            $jumlah = (int) $jumlah_raw;
            if ($jumlah < 5 || $jumlah > 250) {
                $errors['jumlah'] = 'Jumlah bibit harus berada antara 5 sampai 250.';
            } elseif ($jumlah % 5 !== 0) {
                $errors['jumlah'] = 'Jumlah bibit harus merupakan kelipatan 5.';
            } else {
                $values['jumlah'] = $jumlah;
            }
        }
    }
    if (!isset($errors['media']) && !in_array($values['media'], array('Polibag', 'Pot', 'Tray'), true)) {
        $errors['media'] = 'Media tanam harus dipilih dari Polibag, Pot, atau Tray.';
    }

    return array($values, $errors);
}

function validate_image_upload($files)
{
    if (!isset($files['bibit_serah']) || !is_array($files['bibit_serah'])) {
        return array('has_file' => false, 'extension' => null, 'error' => null);
    }
    $file = $files['bibit_serah'];
    $error_code = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($error_code === UPLOAD_ERR_NO_FILE) {
        return array('has_file' => false, 'extension' => null, 'error' => null);
    }
    if ($error_code !== UPLOAD_ERR_OK) {
        return array('has_file' => false, 'extension' => null, 'error' => 'File gambar gagal diunggah. Silakan pilih ulang file.');
    }
    if (!isset($file['size']) || (int) $file['size'] <= 0) {
        return array('has_file' => false, 'extension' => null, 'error' => 'File gambar tidak valid atau kosong.');
    }
    if ((int) $file['size'] > 2 * 1024 * 1024) {
        return array('has_file' => false, 'extension' => null, 'error' => 'Ukuran gambar maksimal 2 MB.');
    }

    $original_name = isset($file['name']) ? (string) $file['name'] : '';
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    if (!in_array($extension, array('jpg', 'jpeg', 'png'), true)) {
        return array('has_file' => false, 'extension' => null, 'error' => 'Format gambar harus JPG, JPEG, atau PNG.');
    }

    $tmp_name = isset($file['tmp_name']) ? $file['tmp_name'] : '';
    if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
        return array('has_file' => false, 'extension' => null, 'error' => 'File unggahan tidak valid.');
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmp_name) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
    } elseif (function_exists('getimagesize')) {
        $image_info = @getimagesize($tmp_name);
        $mime = is_array($image_info) && isset($image_info['mime']) ? $image_info['mime'] : '';
    }
    $expected_mime = in_array($extension, array('jpg', 'jpeg'), true) ? 'image/jpeg' : 'image/png';
    if ($mime !== $expected_mime) {
        return array('has_file' => false, 'extension' => null, 'error' => 'Isi dan ekstensi file harus benar-benar berupa gambar JPG, JPEG, atau PNG yang sesuai.');
    }

    return array('has_file' => true, 'extension' => $extension, 'error' => null);
}

function store_uploaded_image($file, $extension)
{
    $safe_extension = $extension === 'jpeg' ? 'jpg' : $extension;
    $filename = 'bibit_' . bin2hex(random_bytes(8)) . '.' . $safe_extension;
    $destination = __DIR__ . '/assets/img/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan file gambar.');
    }
    return $filename;
}

function remove_image_file($filename)
{
    if ($filename === null || $filename === '') {
        return;
    }
    $safe_name = basename((string) $filename);
    $path = __DIR__ . '/assets/img/' . $safe_name;
    if (is_file($path)) {
        @unlink($path);
    }
}

function image_url($filename)
{
    if ($filename === null || $filename === '') {
        return '';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $script_dir = rtrim($script_dir, '/');
    return $scheme . '://' . $host . $script_dir . '/assets/img/' . rawurlencode($filename);
}

function bibit_object($row)
{
    $filename = isset($row['serah']) ? (string) $row['serah'] : '';
    return array(
        'id' => (int) $row['id'],
        'penerima' => (string) $row['penerima'],
        'tanaman' => (string) $row['tanaman'],
        'wilayah' => (string) $row['wilayah'],
        'jumlah' => (int) $row['jumlah'],
        'media' => (string) $row['media'],
        'serah' => $filename,
        'serah_url' => image_url($filename)
    );
}

function fetch_bibit_by_id($connection, $id)
{
    $stmt = $connection->prepare('SELECT id, penerima, tanaman, wilayah, jumlah, media, serah FROM distribusi_bibit WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row ? $row : null;
}
