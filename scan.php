<?php
$pageTitle = 'Scan Presensi';
require_once 'includes/auth.php';
require_once 'config/database.php';

if (($_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Get today's attendance for initial table
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT s.nis, s.nama, s.kelas, p.tanggal, p.jam, p.status
    FROM presensi p
    JOIN siswa s ON p.siswa_id = s.id
    WHERE p.tanggal = ?
    ORDER BY p.jam DESC
");
$stmt->execute([$today]);
$todayList = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="scan-container">
    <!-- Scan Input -->
    <div class="card-custom mb-4">
        <div class="card-body text-center py-4">
            <div style="width:70px;height:70px;background:var(--gradient);border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.8rem;color:#fff;">
                <i class="fas fa-barcode"></i>
            </div>
            <h5 class="fw-bold mb-1">Scan QR Code / Barcode</h5>
            <p class="text-muted mb-4" style="font-size:.88rem;">Arahkan scanner ke QR Code siswa. Data akan otomatis terisi.</p>

            <div class="scan-input-wrapper">
                <i class="fas fa-qrcode scan-icon"></i>
                <input type="text" id="scanInput" placeholder="Menunggu scan barcode..." autocomplete="off" autofocus>
            </div>
            <p class="scan-hint"><i class="fas fa-info-circle me-1"></i>Scanner USB akan otomatis mengirim data dan menekan Enter</p>
        </div>
    </div>

    <!-- Scan Result -->
    <div id="scanResult" class="scan-result mb-4">
        <div id="resultCard" class="result-card">
            <div id="resultStatus" class="result-status success">
                <i class="fas fa-check"></i>
            </div>
            <div id="resultName" class="result-name">-</div>
            <div id="resultMessage" class="text-muted mb-2">-</div>
            <div class="result-meta">
                <div class="result-meta-item">
                    <div class="label">NIS</div>
                    <div class="value" id="resultNis">-</div>
                </div>
                <div class="result-meta-item">
                    <div class="label">Kelas</div>
                    <div class="value" id="resultKelas">-</div>
                </div>
                <div class="result-meta-item">
                    <div class="label">Tanggal</div>
                    <div class="value" id="resultTanggal">-</div>
                </div>
                <div class="result-meta-item">
                    <div class="label">Jam</div>
                    <div class="value" id="resultJam">-</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Attendance Table -->
<div class="card-custom mt-2">
    <div class="card-header-custom">
        <h5><i class="fas fa-list-check me-2 text-success"></i>Presensi Hari Ini</h5>
        <span class="badge bg-primary bg-opacity-10 text-primary"><?= date('d M Y') ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table-custom" id="todayTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Tanggal</th>
                        <th>Jam Masuk</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="todayBody">
                    <?php if (empty($todayList)): ?>
                        <tr id="emptyRow"><td colspan="7" class="text-center py-4 text-muted">Belum ada presensi hari ini</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($todayList as $t): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><span class="fw-semibold"><?= htmlspecialchars($t['nis']) ?></span></td>
                            <td><?= htmlspecialchars($t['nama']) ?></td>
                            <td><?= htmlspecialchars($t['kelas']) ?></td>
                            <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
                            <td><span class="badge badge-hadir rounded-pill px-3"><?= $t['jam'] ?></span></td>
                            <td><span class="badge badge-<?= strtolower($t['status']) ?> rounded-pill px-3"><?= $t['status'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
