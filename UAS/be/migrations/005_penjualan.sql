CREATE TABLE IF NOT EXISTS penjualan (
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
