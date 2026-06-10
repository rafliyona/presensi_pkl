<?php
/**
 * API Scan Presensi
 * Menerima NIS dari scanner barcode, memproses presensi
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$nis = trim($_POST['nis'] ?? '');

if (empty($nis)) {
    echo json_encode(['success' => false, 'message' => 'NIS tidak boleh kosong']);
    exit;
}

// Cari siswa berdasarkan NIS
$stmt = $pdo->prepare("SELECT * FROM siswa WHERE nis = ?");
$stmt->execute([$nis]);
$siswa = $stmt->fetch();

if (!$siswa) {
    echo json_encode([
        'success' => false,
        'duplicate' => false,
        'message' => 'NIS "' . $nis . '" tidak ditemukan dalam database!'
    ]);
    exit;
}

$today = date('Y-m-d');
$now = date('H:i:s');

// Tentukan status berdasarkan jam
$status = 'Hadir';
if ($now < '08:00:00') {
    $status = 'Hadir';
} elseif ($now >= '08:00:00' && $now < '14:00:00') {
    $status = 'Terlambat';
} else {
    $status = 'Pulang';
}

// Cek apakah sudah presensi hari ini
$stmt = $pdo->prepare("SELECT * FROM presensi WHERE siswa_id = ? AND tanggal = ?");
$stmt->execute([$siswa['id'], $today]);
$existing = $stmt->fetch();

if ($existing) {
    // Jika jam scan adalah waktu pulang (mulai jam 14:00)
    if ($status === 'Pulang') {
        if ($existing['status'] === 'Pulang') {
            echo json_encode([
                'success' => false,
                'duplicate' => true,
                'message' => 'Sudah presensi pulang hari ini!',
                'nama' => $siswa['nama'],
                'nis' => $siswa['nis'],
                'kelas' => $siswa['kelas'],
                'tanggal' => date('d/m/Y', strtotime($today)),
                'jam' => $existing['jam'],
                'status' => $existing['status']
            ]);
            exit;
        } else {
            // Update data masuk menjadi pulang dan catat jam pulang
            try {
                $updateStmt = $pdo->prepare("UPDATE presensi SET jam = ?, status = 'Pulang' WHERE id = ?");
                $updateStmt->execute([$now, $existing['id']]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Presensi pulang berhasil dicatat!',
                    'nama' => $siswa['nama'],
                    'nis' => $siswa['nis'],
                    'kelas' => $siswa['kelas'],
                    'tanggal' => date('d/m/Y', strtotime($today)),
                    'jam' => $now,
                    'status' => 'Pulang'
                ]);
                exit;
            } catch (PDOException $e) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal memperbarui presensi pulang: ' . $e->getMessage()
                ]);
                exit;
            }
        }
    } else {
        // Jika scan berulang di jam masuk/terlambat
        echo json_encode([
            'success' => false,
            'duplicate' => true,
            'message' => 'Sudah presensi hari ini!',
            'nama' => $siswa['nama'],
            'nis' => $siswa['nis'],
            'kelas' => $siswa['kelas'],
            'tanggal' => date('d/m/Y', strtotime($today)),
            'jam' => $existing['jam'],
            'status' => $existing['status']
        ]);
        exit;
    }
}

// Simpan presensi baru
try {
    $stmt = $pdo->prepare("INSERT INTO presensi (siswa_id, tanggal, jam, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$siswa['id'], $today, $now, $status]);

    echo json_encode([
        'success' => true,
        'message' => $status === 'Pulang' ? 'Presensi pulang berhasil dicatat!' : 'Presensi berhasil dicatat!',
        'nama' => $siswa['nama'],
        'nis' => $siswa['nis'],
        'kelas' => $siswa['kelas'],
        'tanggal' => date('d/m/Y', strtotime($today)),
        'jam' => $now,
        'status' => $status
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan presensi: ' . $e->getMessage()
    ]);
}
