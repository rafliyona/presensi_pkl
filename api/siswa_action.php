<?php
/**
 * API CRUD Siswa
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (($_SESSION['role'] ?? 'admin') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak!']);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        $nis = trim($_POST['nis'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $jurusan = trim($_POST['jurusan'] ?? '');

        if (!$nis || !$nama || !$kelas || !$jurusan) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi!']);
            exit;
        }

        // Cek NIS duplikat
        $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
        $stmt->execute([$nis]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'NIS sudah terdaftar!']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO siswa (nis, nama, kelas, jurusan, qr_code) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nis, $nama, $kelas, $jurusan, $nis]);
            echo json_encode(['success' => true, 'message' => 'Siswa berhasil ditambahkan!']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal menambahkan siswa.']);
        }
        break;

    case 'edit':
        $id = (int)($_POST['id'] ?? 0);
        $nis = trim($_POST['nis'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $kelas = trim($_POST['kelas'] ?? '');
        $jurusan = trim($_POST['jurusan'] ?? '');

        if (!$id || !$nis || !$nama || !$kelas || !$jurusan) {
            echo json_encode(['success' => false, 'message' => 'Semua field harus diisi!']);
            exit;
        }

        // Cek NIS duplikat (bukan milik sendiri)
        $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = ? AND id != ?");
        $stmt->execute([$nis, $id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'NIS sudah digunakan siswa lain!']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE siswa SET nis=?, nama=?, kelas=?, jurusan=?, qr_code=? WHERE id=?");
            $stmt->execute([$nis, $nama, $kelas, $jurusan, $nis, $id]);
            echo json_encode(['success' => true, 'message' => 'Data siswa berhasil diperbarui!']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui data.']);
        }
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid!']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Siswa berhasil dihapus!']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus siswa.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid!']);
}
