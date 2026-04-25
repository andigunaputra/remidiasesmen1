-- =============================================
-- Database: smartflood_sensor
-- =============================================

CREATE DATABASE IF NOT EXISTS smartflood_sensor
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE smartflood_sensor;

-- ---------------------------------------------
-- Tabel: users
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------
-- Tabel: monitoring
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS monitoring (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lokasi_sungai VARCHAR(200) NOT NULL,
    waktu_pengukuran DATETIME NOT NULL,
    tinggi_air DECIMAL(8,2) NOT NULL,
    status_banjir ENUM('aman','waspada','bahaya') NOT NULL,
    deskripsi TEXT,
    foto_bukti VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
