CREATE DATABASE IF NOT EXISTS wira_udinus
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE wira_udinus;

CREATE TABLE IF NOT EXISTS site_profile (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    site_name VARCHAR(100) NOT NULL,
    tagline VARCHAR(150) NOT NULL,
    hero_title VARCHAR(150) NOT NULL,
    hero_subtitle VARCHAR(150) NOT NULL,
    hero_description TEXT NOT NULL,
    hero_image VARCHAR(255) DEFAULT NULL,
    owner_title VARCHAR(150) NOT NULL,
    owner_description TEXT NOT NULL,
    owner_image VARCHAR(255) DEFAULT NULL,
    whatsapp_number VARCHAR(25) NOT NULL DEFAULT '',
    instagram_url VARCHAR(255) NOT NULL DEFAULT '#',
    telegram_url VARCHAR(255) NOT NULL DEFAULT '#',
    footer_description VARCHAR(255) NOT NULL DEFAULT '',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    name VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    price_text VARCHAR(100) NOT NULL DEFAULT 'Hubungi Admin',
    image VARCHAR(255) DEFAULT NULL,
    badge_color VARCHAR(30) NOT NULL DEFAULT 'secondary',
    button_text VARCHAR(80) NOT NULL DEFAULT 'Tanya Produk',
    whatsapp_message VARCHAR(500) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_visible (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gallery (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_gallery_visible (is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS class_schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    schedule_text VARCHAR(180) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_schedules_visible (is_active, sort_order)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS article (
    id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    judul TEXT NOT NULL,
    isi TEXT NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    username VARCHAR(50) NOT NULL,
    INDEX idx_article_tanggal (tanggal, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO site_profile (
    id, site_name, tagline, hero_title, hero_subtitle, hero_description,
    hero_image, owner_title, owner_description, owner_image,
    whatsapp_number, instagram_url, telegram_url, footer_description
) VALUES (
    1,
    'WIRA UDINUS',
    'Digital Tools & Script Store',
    'WIRA UDINUS',
    'Digital Tools & Script Store',
    'Temukan berbagai bot, script, tools developer, dan produk digital untuk kebutuhan teknologi serta pembelajaran keamanan siber.',
    'assets/placeholder.svg',
    'Halo, saya pemilik WIRA UDINUS',
    'Saya memiliki ketertarikan pada teknologi digital, pengembangan tools, dan keamanan siber. Melalui WIRA UDINUS, saya ingin berbagi produk, pengetahuan, serta edukasi keamanan digital yang bermanfaat dan bertanggung jawab.',
    'assets/placeholder.svg',
    '6281226436772',
    '#',
    '#',
    'Edukasi Keamanan Siber & Perlindungan Digital'
) ON DUPLICATE KEY UPDATE id = VALUES(id);

INSERT INTO products (category, name, description, price_text, image, badge_color, button_text, whatsapp_message, sort_order) VALUES
('Edukasi Siber', 'Kelas Dasar Keamanan Siber', 'Pelajari cara membuat kata sandi kuat, mengenali phishing, dan menjaga keamanan akun digital.', 'Rp25.000/sesi', 'assets/placeholder.svg', 'success', 'Daftar Kelas', 'Halo, saya tertarik Kelas Dasar Keamanan Siber', 1),
('Keamanan Website', 'Pemeriksaan Keamanan Website', 'Pemeriksaan dasar konfigurasi dan rekomendasi perbaikan hanya untuk website milik Anda atau dengan izin tertulis.', 'Rp150.000/situs', 'assets/placeholder.svg', 'primary', 'Konsultasi Layanan', 'Halo, saya tertarik Pemeriksaan Keamanan Website dengan izin pemilik', 2),
('Konsultasi Siber', 'Konsultasi Keamanan Akun & Perangkat', 'Dapatkan panduan mengaktifkan autentikasi dua faktor, memperbarui perangkat, dan melindungi data pribadi.', 'Rp50.000/sesi', 'assets/placeholder.svg', 'info', 'Jadwalkan Konsultasi', 'Halo, saya tertarik Konsultasi Keamanan Akun dan Perangkat', 3),
('Cyber Security', 'Remote Access Trojan (RAT)', 'Kategori materi dan simulasi keamanan siber untuk memahami risiko akses jarak jauh serta analisis ancaman di lingkungan pengujian berizin.', 'Hubungi Admin', 'assets/placeholder.svg', 'danger', 'Tanya Produk', 'Halo, saya ingin bertanya tentang materi RAT', 4),
('Malware Analysis', 'Script Malware', 'Materi analisis malware dan simulasi aman untuk mempelajari cara kerja ancaman digital serta teknik deteksi.', 'Hubungi Admin', 'assets/placeholder.svg', 'dark', 'Tanya Produk', 'Halo, saya ingin bertanya tentang materi malware analysis', 5),
('Digital Tools', 'Tools Digital Lainnya', 'Koleksi script, tools developer, dan produk digital lainnya untuk mendukung aktivitas teknologi.', 'Hubungi Admin', 'assets/placeholder.svg', 'secondary', 'Tanya Produk', 'Halo, saya ingin melihat produk digital lainnya', 6);

INSERT INTO gallery (title, image, sort_order) VALUES
('Galeri WIRA UDINUS 1', 'assets/placeholder.svg', 1),
('Galeri WIRA UDINUS 2', 'assets/placeholder.svg', 2),
('Galeri WIRA UDINUS 3', 'assets/placeholder.svg', 3),
('Galeri WIRA UDINUS 4', 'assets/placeholder.svg', 4),
('Galeri WIRA UDINUS 5', 'assets/placeholder.svg', 5),
('Galeri WIRA UDINUS 6', 'assets/placeholder.svg', 6);

INSERT INTO class_schedules (title, description, schedule_text, sort_order) VALUES
('Kelas terbuka 1', 'Dasar keamanan siber untuk pemula.', NULL, 1),
('Kelas terbuka 2', 'Keamanan akun dan pengenalan phishing.', NULL, 2),
('Kelas terbuka 3', 'Langkah praktis melindungi perangkat digital.', NULL, 3),
('Kelas terbuka 4', 'Pengenalan analisis ancaman dan keamanan website.', NULL, 4);

-- Akun admin demo disimpan sebagai hash; ganti kredensial sebelum website dipublikasikan.
INSERT INTO users (username, password_hash, full_name, role) VALUES
('admin', '$2y$12$HuCKj.jadB0Wdnts75blzO5JOmetsEqeSZAfQGMt7YpCLEOL1x.oO', 'Administrator WIRA UDINUS', 'admin')
ON DUPLICATE KEY UPDATE username = VALUES(username);
