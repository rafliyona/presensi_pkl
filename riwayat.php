<?php
$pageTitle = 'Riwayat Presensi';
require_once 'includes/auth.php';
require_once 'config/database.php';

$role = $_SESSION['role'] ?? 'admin';

if ($role === 'siswa') {
    $siswa_id = $_SESSION['siswa_id'];
    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas, s.jurusan, p.tanggal, p.jam, p.status
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        WHERE p.siswa_id = ?
        ORDER BY p.tanggal DESC, p.jam DESC
    ");
    $stmt->execute([$siswa_id]);
    $list = $stmt->fetchAll();
} else {
    $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas, s.jurusan, p.tanggal, p.jam, p.status
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        WHERE p.tanggal = ?
        ORDER BY p.jam ASC
    ");
    $stmt->execute([$tanggal]);
    $list = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="card-custom mb-4">
    <div class="card-header-custom flex-wrap gap-2">
        <h5><i class="fas fa-clock-rotate-left me-2 text-primary"></i><?= $role === 'siswa' ? 'Riwayat Kehadiran Saya' : 'Riwayat Presensi' ?></h5>
        <?php if ($role === 'admin'): ?>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form class="d-flex align-items-center gap-2" method="GET">
                <input type="date" name="tanggal" class="form-control form-control-custom form-control-sm" value="<?= $tanggal ?>" onchange="this.form.submit()">
            </form>
            <a href="api/export_excel.php?tanggal=<?= $tanggal ?>" class="btn btn-sm btn-outline-custom">
                <i class="fas fa-file-excel me-1 text-success"></i>Excel
            </a>
            <a href="api/export_pdf.php?tanggal=<?= $tanggal ?>" target="_blank" class="btn btn-sm btn-outline-custom">
                <i class="fas fa-file-pdf me-1 text-danger"></i>PDF
            </a>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <?php if ($role === 'siswa'): ?>
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2">
                    <i class="fas fa-calendar-check me-1"></i>Total Kehadiran: <?= count($list) ?> Hari
                </span>
            <?php else: ?>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2">
                    <i class="fas fa-calendar me-1"></i><?= date('l, d F Y', strtotime($tanggal)) ?>
                </span>
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 ms-1">
                    <i class="fas fa-users me-1"></i><?= count($list) ?> siswa hadir
                </span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table-custom" id="tableRiwayat" style="width:100%">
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
                <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data presensi</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($list as $l): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><span class="fw-semibold"><?= htmlspecialchars($l['nis']) ?></span></td>
                            <td><?= htmlspecialchars($l['nama']) ?></td>
                            <td><?= htmlspecialchars($l['kelas']) ?></td>
                            <td><?= date('d/m/Y', strtotime($l['tanggal'])) ?></td>
                            <td><?= $l['jam'] ?></td>
                            <td><span class="badge badge-<?= strtolower($l['status']) ?> rounded-pill px-3"><?= $l['status'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#tableRiwayat').DataTable({
        language: {
            search: "Cari:", lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            paginate: { previous: "←", next: "→" },
            emptyTable: "Tidak ada data", zeroRecords: "Data tidak ditemukan"
        },
        order: <?= $role === 'siswa' ? '[[4, "desc"]]' : '[[5, "asc"]]' ?>
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
