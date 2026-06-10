<?php
/**
 * Konfigurasi Database & Timezone
 * Membaca konfigurasi dari environment variables dengan fallback default
 */

// Set Timezone ke WIB (Western Indonesia Time)
date_default_timezone_set('Asia/Jakarta');

// Mengambil variabel koneksi dari environment atau menggunakan default fallback
$host     = getenv('DB_HOST') ?: 'localhost';
$dbname   = getenv('DB_NAME') ?: 'presensi_pkl';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Auto-create user admin jika belum ada
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
if ($stmt->fetch()['total'] == 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (username, password, nama) VALUES (?, ?, ?)")
        ->execute(['admin', $hash, 'Administrator']);
}

// Auto-migration: memperbarui status ENUM pada tabel presensi jika diperlukan
try {
    $pdo->exec("ALTER TABLE presensi MODIFY COLUMN status ENUM('Hadir','Terlambat','Pulang','Sakit','Izin','Alfa') DEFAULT 'Hadir'");
} catch (PDOException $e) {
    // Abaikan jika tabel belum terbuat
}
