CREATE TABLE IF NOT EXISTS token_api (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    pengguna_id INT NOT NULL,
    kedaluwarsa DATETIME NOT NULL,
    INDEX (kedaluwarsa),
    FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
