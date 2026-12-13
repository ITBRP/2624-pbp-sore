CREATE TABLE IF NOT EXISTS penerimaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pemasok_id INT NOT NULL,
    barang_id INT NOT NULL,
    tanggal_masuk DATE NOT NULL,
    jumlah_masuk INT NOT NULL,
    FOREIGN KEY (pemasok_id) REFERENCES pemasok(id),
    FOREIGN KEY (barang_id) REFERENCES barang(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
