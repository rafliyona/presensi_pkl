-- ============================================
-- Database Presensi Siswa PKL
-- Siap dijalankan di XAMPP (phpMyAdmin)
-- ============================================

CREATE DATABASE IF NOT EXISTS presensi_pkl CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE presensi_pkl;

-- Tabel Admin
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Siswa
CREATE TABLE IF NOT EXISTS siswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(30) NOT NULL,
    jurusan VARCHAR(50) NOT NULL,
    qr_code VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Presensi
CREATE TABLE IF NOT EXISTS presensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam TIME NOT NULL,
    status ENUM('Hadir','Terlambat','Pulang','Sakit','Izin','Alfa') DEFAULT 'Hadir',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_presensi (siswa_id, tanggal)
) ENGINE=InnoDB;

-- ============================================
-- Data Siswa Awal
-- ============================================
INSERT INTO siswa (nis, nama, kelas, jurusan, qr_code) VALUES
('24.012384', 'Fadly Dava Rizkyanto', 'XI TJKT A', 'TJKT', '24.012384'),
('24.012393', 'Muhammad Evan Setya Nugroho', 'XI TJKT A', 'TJKT', '24.012393'),
('24.012397', 'Muhammad Rafli Yona Saputro', 'XI TJKT A', 'TJKT', '24.012397'),
('24.012403', 'Rafi Nadhif Ariyanto', 'XI TJKT A', 'TJKT', '24.012403');
