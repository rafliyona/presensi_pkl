<?php
$pageTitle = 'Rekap Bulanan';
require_once 'includes/auth.php';
require_once 'config/database.php';

if (($_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Count school days in month (Mon-Sat)
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int)$bulan, (int)$tahun);
$hariEfektif = 0;
for ($d = 1; $d <= $daysInMonth; $d++) {
    $dayOfWeek = date('N', mktime(0, 0, 0, (int)$bulan, $d, (int)$tahun));
    if ($dayOfWeek <= 6) $hariEfektif++; // Mon-Sat
}

// Get recap per student
$stmt = $pdo->prepare("
    SELECT s.id, s.nis, s.nama, s.kelas,
        COUNT(CASE WHEN p.status = 'Hadir' THEN 1 END) as hadir,
        COUNT(CASE WHEN p.status = 'Sakit' THEN 1 END) as sakit,
        COUNT(CASE WHEN p.status = 'Izin' THEN 1 END) as izin
    FROM siswa s
    LEFT JOIN presensi p ON s.id = p.siswa_id
        AND MONTH(p.tanggal) = ? AND YEAR(p.tanggal) = ?
    GROUP BY s.id, s.nis, s.nama, s.kelas
    ORDER BY s.kelas, s.nama
");
$stmt->execute([(int)$bulan, (int)$tahun]);
$rekap = $stmt->fetchAll();

$namaBulan = [
    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
    7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
];

require_once 'includes/header.php';
?>

<div class="card-custom">
    <div class="card-header-custom flex-wrap gap-2">
        <h5><i class="fas fa-chart-bar me-2 text-primary"></i>Rekap Bulanan</h5>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form class="d-flex align-items-center gap-2" method="GET">
                <select name="bulan" class="form-select form-select-sm form-control-custom" onchange="this.form.submit()" style="width:auto">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m == $bulan ? 'selected' : '' ?>><?= $namaBulan[$m] ?></option>
                    <?php endfor; ?>
                </select>
                <select name="tahun" class="form-select form-select-sm form-control-custom" onchange="this.form.submit()" style="width:auto">
                    <?php for ($y = date('Y') - 2; $y <= date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </form>
            <a href="api/export_excel.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&type=rekap" class="btn btn-sm btn-outline-custom">
                <i class="fas fa-file-excel me-1 text-success"></i>Excel
            </a>
            <a href="api/export_pdf.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&type=rekap" target="_blank" class="btn btn-sm btn-outline-custom">
                <i class="fas fa-file-pdf me-1 text-danger"></i>PDF
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2">
                <i class="fas fa-calendar me-1"></i><?= $namaBulan[(int)$bulan] ?> <?= $tahun ?>
            </span>
            <span class="badge bg-info bg-opacity-10 text-info px-3 py-2 ms-1">
                <i class="fas fa-building me-1"></i><?= $hariEfektif ?> hari efektif
            </span>
        </div>
        <div class="table-responsive">
            <table class="table-custom" id="tableRekap" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Hadir</th>
                        <th>Sakit</th>
                        <th>Izin</th>
                        <th>Alfa</th>
                        <th>Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($rekap as $r):
                        $alfa = $hariEfektif - $r['hadir'] - $r['sakit'] - $r['izin'];
                        if ($alfa < 0) $alfa = 0;
                        $persen = $hariEfektif > 0 ? round(($r['hadir'] / $hariEfektif) * 100) : 0;
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><span class="fw-semibold"><?= htmlspecialchars($r['nis']) ?></span></td>
                        <td><?= htmlspecialchars($r['nama']) ?></td>
                        <td><?= htmlspecialchars($r['kelas']) ?></td>
                        <td><span class="badge badge-hadir rounded-pill px-3"><?= $r['hadir'] ?></span></td>
                        <td><span class="badge badge-sakit rounded-pill px-3"><?= $r['sakit'] ?></span></td>
                        <td><span class="badge badge-izin rounded-pill px-3"><?= $r['izin'] ?></span></td>
                        <td><span class="badge badge-alfa rounded-pill px-3"><?= $alfa ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:6px;border-radius:3px;background:var(--border);">
                                    <div class="progress-bar" style="width:<?= $persen ?>%;background:<?= $persen >= 75 ? 'var(--success)' : 'var(--danger)' ?>;border-radius:3px;"></div>
                                </div>
                                <small class="fw-bold" style="min-width:38px;"><?= $persen ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableRekap').DataTable({
        language: {
            search: "Cari:", lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            paginate: { previous: "←", next: "→" },
            emptyTable: "Tidak ada data", zeroRecords: "Data tidak ditemukan"
        },
        order: [[1, 'asc']]
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
