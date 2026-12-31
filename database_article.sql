-- Jalankan file ini jika database wira_udinus sudah ada.
-- File ini hanya membuat tabel article dan tidak mengubah data produk/galeri/jadwal.
USE wira_udinus;

CREATE TABLE IF NOT EXISTS article (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    judul TEXT NOT NULL,
    isi TEXT NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    username VARCHAR(50) NOT NULL,
    INDEX idx_article_tanggal (tanggal, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
