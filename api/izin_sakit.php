<?php
/**
 * API Pengajuan Izin/Sakit Siswa
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Pastikan user adalah siswa dan sudah login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$status = $_POST['status'] ?? '';
$siswa_id = $_SESSION['siswa_id'];
$today = date('Y-m-d');
$now = date('H:i:s');

if (!in_array($status, ['Sakit', 'Izin'])) {
    echo json_encode(['success' => false, 'message' => 'Status tidak valid!']);
    exit;
}

try {
    // Cek apakah sudah presensi/izin hari ini
    $stmt = $pdo->prepare("SELECT * FROM presensi WHERE siswa_id = ? AND tanggal = ?");
    $stmt->execute([$siswa_id, $today]);
    $existing = $stmt->fetch();

    if ($existing) {
        echo json_encode([
            'success' => false,
            'message' => 'Anda sudah melakukan presensi/izin hari ini!'
        ]);
        exit;
    }

    // Simpan data presensi sakit/izin
    $insertStmt = $pdo->prepare("INSERT INTO presensi (siswa_id, tanggal, jam, status) VALUES (?, ?, ?, ?)");
    $insertStmt->execute([$siswa_id, $today, $now, $status]);

    $message = $status === 'Sakit' 
        ? 'Laporan sakit berhasil dikirim. Semoga lekas sembuh!' 
        : 'Laporan izin berhasil dikirim!';

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan data: ' . $e->getMessage()
    ]);
}
