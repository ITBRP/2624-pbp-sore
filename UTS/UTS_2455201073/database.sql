CREATE DATABASE IF NOT EXISTS db_distribusi_bibit
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_distribusi_bibit;

CREATE TABLE IF NOT EXISTS distribusi_bibit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penerima VARCHAR(60) NOT NULL,
  tanaman VARCHAR(45) NOT NULL,
  wilayah VARCHAR(5) NOT NULL,
  jumlah INT NOT NULL,
  media ENUM('Polibag', 'Pot', 'Tray') NOT NULL,
  serah TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
