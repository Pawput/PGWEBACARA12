
-- ==========================================
-- DATABASE WEBGIS INDUSTRI BANTUL
-- ==========================================

CREATE DATABASE IF NOT EXISTS db_industri_bantul
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE db_industri_bantul;


-- ==========================================
-- TABEL INDUSTRI
-- ==========================================

CREATE TABLE IF NOT EXISTS industri (

    id INT NOT NULL AUTO_INCREMENT,

    nama VARCHAR(150) NOT NULL,

    jenis VARCHAR(100) NOT NULL,

    latitude DECIMAL(12,9) NOT NULL,

    longitude DECIMAL(12,9) NOT NULL,

    PRIMARY KEY (id)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ==========================================
-- INFORMASI STRUKTUR TABEL
-- ==========================================

DESCRIBE industri;

-- Menampilkan jumlah seluruh data industri

SELECT COUNT(*) AS total_industri
FROM industri;

-- Menampilkan jumlah jenis industri

SELECT COUNT(DISTINCT jenis) AS total_jenis
FROM industri;

-- Menampilkan data industri

SELECT
    id,
    nama,
    jenis,
    latitude,
    longitude
FROM industri
ORDER BY id ASC;
