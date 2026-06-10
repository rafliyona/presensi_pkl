<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/database.php';

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        // Coba login sebagai Admin
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = 'admin';
            header('Location: dashboard.php');
            exit;
        } else {
            // Coba login sebagai Siswa (NIS sebagai username dan password)
            $stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE nis = ?");
            $stmtSiswa->execute([$username]);
            $siswa = $stmtSiswa->fetch();

            if ($siswa && $password === $siswa['nis']) {
                $_SESSION['user_id'] = $siswa['id']; // Digunakan untuk auth middleware
                $_SESSION['siswa_id'] = $siswa['id'];
                $_SESSION['username'] = $siswa['nis'];
                $_SESSION['nama'] = $siswa['nama'];
                $_SESSION['nis'] = $siswa['nis'];
                $_SESSION['role'] = 'siswa';
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah!';
            }
        }
    } else {
        $error = 'Harap isi semua field!';
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login - Sistem Presensi Siswa Digital">
    <title>Login - PresensiKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <i class="fas fa-qrcode"></i>
        </div>
        <h2 class="text-center">PresensiKu</h2>
        <p class="text-center">Sistem Presensi Siswa Digital</p>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 px-3 rounded-3" style="font-size:.88rem; background:rgba(225,112,85,0.15); border:1px solid rgba(225,112,85,0.3); color:#e17055;">
                <i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-login">
                <i class="fas fa-right-to-bracket me-2"></i>Masuk
            </button>
        </form>
    </div>
</div>
</body>
</html>
