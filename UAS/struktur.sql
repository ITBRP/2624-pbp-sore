-- Jalankan di database baru khusus kelas ini.
CREATE TABLE pengguna (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(24) NOT NULL UNIQUE,
    nama_barang VARCHAR(160) NOT NULL,
    harga_jual INT NOT NULL,
    stok_tersedia INT NOT NULL,
    foto VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pemasok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pemasok VARCHAR(24) NOT NULL UNIQUE,
    nama_pemasok VARCHAR(160) NOT NULL,
    telepon VARCHAR(160) NOT NULL,
    kota VARCHAR(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penerimaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pemasok_id INT NOT NULL,
    barang_id INT NOT NULL,
    tanggal_masuk DATE NOT NULL,
    jumlah_masuk INT NOT NULL,
    FOREIGN KEY (pemasok_id) REFERENCES pemasok(id),
    FOREIGN KEY (barang_id) REFERENCES barang(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penjualan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    tanggal_jual DATE NOT NULL,
    jumlah_jual INT NOT NULL,
    uang_tunai INT NOT NULL,
    harga INT NOT NULL,
    total BIGINT NOT NULL,
    kembalian BIGINT NOT NULL,
    FOREIGN KEY (barang_id) REFERENCES barang(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
