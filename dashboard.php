<?php
$pageTitle = 'Dashboard';
require_once 'includes/auth.php';
require_once 'config/database.php';

$role = $_SESSION['role'] ?? 'admin';

if ($role === 'siswa') {
    $siswa_id = $_SESSION['siswa_id'];
    $bulan = date('m');
    $tahun = date('Y');

    // Count school days in month (Mon-Sat)
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
    $hariEfektif = 0;
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dayOfWeek = date('N', mktime(0, 0, 0, (int)$bulan, $d, (int)$tahun));
        if ($dayOfWeek <= 6) $hariEfektif++; // Mon-Sat
    }

    // Personal Stats
    $stmtHadir = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE siswa_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND (status = 'Hadir' OR status = 'Terlambat' OR status = 'Pulang')");
    $stmtHadir->execute([$siswa_id, $bulan, $tahun]);
    $hadir = $stmtHadir->fetchColumn();

    $stmtSakit = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE siswa_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND status = 'Sakit'");
    $stmtSakit->execute([$siswa_id, $bulan, $tahun]);
    $sakit = $stmtSakit->fetchColumn();

    $stmtIzin = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE siswa_id = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ? AND status = 'Izin'");
    $stmtIzin->execute([$siswa_id, $bulan, $tahun]);
    $izin = $stmtIzin->fetchColumn();

    $alfa = $hariEfektif - $hadir - $sakit - $izin;
    if ($alfa < 0) $alfa = 0;

    $persentase = $hariEfektif > 0 ? round(($hadir / $hariEfektif) * 100) : 0;

    // Get student data
    $stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmtSiswa->execute([$siswa_id]);
    $siswaInfo = $stmtSiswa->fetch();

    // Check today's presence
    $stmtToday = $pdo->prepare("SELECT * FROM presensi WHERE siswa_id = ? AND tanggal = ?");
    $stmtToday->execute([$siswa_id, date('Y-m-d')]);
    $presensiHariIni = $stmtToday->fetch();

    // Personal recent attendance
    $recentStmt = $pdo->prepare("
        SELECT tanggal, jam, status
        FROM presensi
        WHERE siswa_id = ?
        ORDER BY tanggal DESC, jam DESC
        LIMIT 10
    ");
    $recentStmt->execute([$siswa_id]);
    $recentList = $recentStmt->fetchAll();
} else {
    // Stats
    $totalSiswa = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn();

    $today = date('Y-m-d');
    $hadirHariIni = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE tanggal = ?");
    $hadirHariIni->execute([$today]);
    $hadirHariIni = $hadirHariIni->fetchColumn();

    $tidakHadir = $totalSiswa - $hadirHariIni;
    $persentase = $totalSiswa > 0 ? round(($hadirHariIni / $totalSiswa) * 100) : 0;

    // Chart data: last 7 days
    $chartData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM presensi WHERE tanggal = ?");
        $stmt->execute([$date]);
        $chartData[] = [
            'date' => date('d M', strtotime($date)),
            'count' => (int)$stmt->fetchColumn()
        ];
    }

    // Recent attendance today
    $recentStmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas, p.jam, p.status
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        WHERE p.tanggal = ?
        ORDER BY p.jam DESC
        LIMIT 10
    ");
    $recentStmt->execute([$today]);
    $recentList = $recentStmt->fetchAll();
}

require_once 'includes/header.php';
?>

<?php if ($role === 'siswa'): ?>
<!-- TAMPILAN SISWA -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-1">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-value"><?= $hadir ?></div>
            <div class="stat-label">Hadir Bulan Ini</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-2">
            <div class="stat-icon"><i class="fas fa-hand-holding-medical"></i></div>
            <div class="stat-value"><?= $sakit + $izin ?></div>
            <div class="stat-label">Sakit / Izin</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-3">
            <div class="stat-icon"><i class="fas fa-user-times"></i></div>
            <div class="stat-value"><?= $alfa ?></div>
            <div class="stat-label">Alfa (Tanpa Keterangan)</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-4">
            <div class="stat-icon"><i class="fas fa-percentage"></i></div>
            <div class="stat-value"><?= $persentase ?>%</div>
            <div class="stat-label">Persentase Kehadiran</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Student Profile Info -->
    <div class="col-lg-5">
        <div class="card-custom h-100">
            <div class="card-header-custom">
                <h5><i class="fas fa-id-card me-2 text-primary"></i>Profil Saya</h5>
            </div>
            <div class="card-body text-center py-4">
                <div class="qr-code-cell d-inline-block p-3 bg-white rounded-3 mb-3 shadow-sm">
                    <div id="student-qr" data-nis="<?= htmlspecialchars($siswaInfo['nis'] ?? '') ?>"></div>
                </div>
                <h4 class="fw-bold mb-1 text-color"><?= htmlspecialchars($siswaInfo['nama'] ?? '') ?></h4>
                <p class="text-muted mb-4"><?= htmlspecialchars($siswaInfo['nis'] ?? '') ?></p>

                <div class="text-start mb-4">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted"><i class="fas fa-school me-2"></i>Kelas</span>
                        <span class="fw-semibold text-color"><?= htmlspecialchars($siswaInfo['kelas'] ?? '') ?></span>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted"><i class="fas fa-graduation-cap me-2"></i>Jurusan</span>
                        <span class="fw-semibold text-color"><?= htmlspecialchars($siswaInfo['jurusan'] ?? '') ?></span>
                    </div>
                </div>

                <!-- Izin / Sakit Form -->
                <div class="pt-3 border-top text-start">
                    <h6 class="fw-bold mb-2">Presensi Hari Ini:</h6>
                    <?php if ($presensiHariIni): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-0 py-2 px-3 rounded-3" style="font-size: .88rem; background:rgba(0, 184, 148, 0.12); border:1px solid rgba(0, 184, 148, 0.3); color: #00b894;">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                Anda sudah tercatat <strong><?= htmlspecialchars($presensiHariIni['status']) ?></strong> pada jam <?= htmlspecialchars($presensiHariIni['jam']) ?>.
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-3">Belum melakukan presensi hari ini. Jika berhalangan hadir (Sakit/Izin), silakan lapor di bawah:</p>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-danger flex-grow-1 py-2" onclick="laporKetidakhadiran('Sakit')">
                                <i class="fas fa-hand-holding-medical me-1"></i>Sakit
                            </button>
                            <button class="btn btn-outline-warning flex-grow-1 py-2 text-dark" onclick="laporKetidakhadiran('Izin')">
                                <i class="fas fa-envelope-open-text me-1"></i>Izin
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <!-- Recent Personal Attendance -->
    <div class="col-lg-7">
        <div class="card-custom h-100">
            <div class="card-header-custom">
                <h5><i class="fas fa-history me-2 text-success"></i>10 Presensi Terakhir</h5>
                <span class="badge bg-primary bg-opacity-10 text-primary">Bulan Ini</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                        <small>Belum ada riwayat presensi bulan ini</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jam Masuk</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentList as $r): ?>
                                <tr>
                                    <td><span class="fw-semibold"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></span></td>
                                    <td><span class="badge badge-hadir rounded-pill px-3"><?= $r['jam'] ?></span></td>
                                    <td><span class="badge badge-<?= strtolower($r['status']) ?> rounded-pill px-3"><?= $r['status'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const el = document.getElementById('student-qr');
    if (el) {
        new QRCode(el, {
            text: el.dataset.nis,
            width: 130,
            height: 130,
            colorDark: "#1a1a3e",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
    }
});

function laporKetidakhadiran(status) {
    const statusText = status === 'Sakit' ? 'Sakit (Tidak Masuk)' : 'Izin (Keperluan Lain)';
    Swal.fire({
        title: 'Laporkan Ketidakhadiran?',
        html: 'Apakah Anda ingin melaporkan status hari ini sebagai <strong>' + statusText + '</strong>?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 'Sakit' ? '#e17055' : '#fdcb6e',
        confirmButtonText: 'Ya, Kirim Laporan',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Mengirim...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('api/izin_sakit.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'status=' + encodeURIComponent(status)
            })
            .then(r => r.json())
            .then(data => {
                Swal.close();
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message
                    });
                }
            })
            .catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error Sistem',
                    text: 'Gagal menghubungkan ke server.'
                });
            });
        }
    });
}
</script>

<?php else: ?>
<!-- TAMPILAN ADMIN -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-1">
            <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
            <div class="stat-value"><?= $totalSiswa ?></div>
            <div class="stat-label">Total Siswa</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-2">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-value"><?= $hadirHariIni ?></div>
            <div class="stat-label">Hadir Hari Ini</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-3">
            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
            <div class="stat-value"><?= $tidakHadir ?></div>
            <div class="stat-label">Belum Hadir</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card stat-gradient-4">
            <div class="stat-icon"><i class="fas fa-chart-pie"></i></div>
            <div class="stat-value"><?= $persentase ?>%</div>
            <div class="stat-label">Persentase Hadir</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Chart -->
    <div class="col-lg-7">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-chart-line me-2 text-primary"></i>Kehadiran 7 Hari Terakhir</h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent -->
    <div class="col-lg-5">
        <div class="card-custom">
            <div class="card-header-custom">
                <h5><i class="fas fa-clock me-2 text-success"></i>Presensi Terbaru</h5>
                <span class="badge bg-success bg-opacity-10 text-success"><?= date('d M Y') ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                        <small>Belum ada presensi hari ini</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Kelas</th>
                                    <th>Jam</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentList as $r): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($r['nama']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($r['nis']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($r['kelas']) ?></td>
                                    <td><span class="badge badge-<?= strtolower($r['status']) ?> rounded-pill px-3"><?= $r['jam'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Chart.js initialization
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('attendanceChart');
    if (ctx) {
        const chartData = <?= json_encode($chartData) ?>;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.map(d => d.date),
                datasets: [{
                    label: 'Jumlah Hadir',
                    data: chartData.map(d => d.count),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102,126,234,0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: getComputedStyle(document.documentElement).getPropertyValue('--text-muted') },
                        grid: { color: 'rgba(128,128,128,0.1)' }
                    },
                    x: {
                        ticks: { color: getComputedStyle(document.documentElement).getPropertyValue('--text-muted') },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
