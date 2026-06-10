<?php
/**
 * Export ke PDF (print-friendly HTML)
 */
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit; }
require_once '../config/database.php';

$type = $_GET['type'] ?? 'harian';
$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Presensi</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; padding: 30px; color: #333; }
        h2 { text-align: center; margin-bottom: 4px; font-size: 18px; }
        .subtitle { text-align: center; color: #666; margin-bottom: 20px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        th { background: #667eea; color: #fff; padding: 8px 10px; text-align: left; }
        td { padding: 7px 10px; border-bottom: 1px solid #ddd; }
        tr:nth-child(even) { background: #f9f9f9; }
        .info { margin-bottom: 15px; font-size: 13px; }
        .info span { background: #f0f0f0; padding: 3px 10px; border-radius: 4px; margin-right: 8px; }
        .footer { text-align: center; margin-top: 30px; font-size: 11px; color: #999; }
        @media print {
            body { padding: 15px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="padding:8px 20px;background:#667eea;color:#fff;border:none;border-radius:6px;cursor:pointer;margin-bottom:20px;font-size:14px;">
        🖨️ Cetak / Simpan PDF
    </button>

<?php if ($type === 'rekap'):
    $bulan = (int)($_GET['bulan'] ?? date('m'));
    $tahun = (int)($_GET['tahun'] ?? date('Y'));

    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
    $hariEfektif = 0;
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dow = date('N', mktime(0,0,0,$bulan,$d,$tahun));
        if ($dow <= 6) $hariEfektif++;
    }

    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas,
            COUNT(CASE WHEN p.status='Hadir' THEN 1 END) as hadir,
            COUNT(CASE WHEN p.status='Sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN p.status='Izin' THEN 1 END) as izin
        FROM siswa s
        LEFT JOIN presensi p ON s.id = p.siswa_id AND MONTH(p.tanggal)=? AND YEAR(p.tanggal)=?
        GROUP BY s.id ORDER BY s.kelas, s.nama
    ");
    $stmt->execute([$bulan, $tahun]);
    $data = $stmt->fetchAll();
?>
    <h2>REKAP PRESENSI SISWA</h2>
    <p class="subtitle"><?= $namaBulan[$bulan] ?> <?= $tahun ?> — Hari Efektif: <?= $hariEfektif ?> hari</p>
    <table>
        <thead>
            <tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Hadir</th><th>Sakit</th><th>Izin</th><th>Alfa</th><th>%</th></tr>
        </thead>
        <tbody>
            <?php $no=1; foreach($data as $r):
                $alfa = $hariEfektif - $r['hadir'] - $r['sakit'] - $r['izin'];
                if ($alfa < 0) $alfa = 0;
                $persen = $hariEfektif > 0 ? round(($r['hadir']/$hariEfektif)*100) : 0;
            ?>
            <tr>
                <td><?=$no++?></td><td><?=$r['nis']?></td><td><?=$r['nama']?></td><td><?=$r['kelas']?></td>
                <td><?=$r['hadir']?></td><td><?=$r['sakit']?></td><td><?=$r['izin']?></td><td><?=$alfa?></td><td><?=$persen?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php else:
    $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas, p.tanggal, p.jam, p.status
        FROM presensi p JOIN siswa s ON p.siswa_id = s.id
        WHERE p.tanggal = ? ORDER BY p.jam ASC
    ");
    $stmt->execute([$tanggal]);
    $data = $stmt->fetchAll();
?>
    <h2>DATA PRESENSI SISWA</h2>
    <p class="subtitle"><?= date('l, d F Y', strtotime($tanggal)) ?> — Total: <?= count($data) ?> siswa</p>
    <table>
        <thead>
            <tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Tanggal</th><th>Jam Masuk</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php $no=1; foreach($data as $r): ?>
            <tr>
                <td><?=$no++?></td><td><?=$r['nis']?></td><td><?=$r['nama']?></td><td><?=$r['kelas']?></td>
                <td><?=date('d/m/Y', strtotime($r['tanggal']))?></td><td><?=$r['jam']?></td><td><?=$r['status']?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

    <div class="footer">Dicetak pada <?= date('d/m/Y H:i:s') ?> — Sistem Presensi Digital</div>

    <script>
        // Auto-trigger print dialog
        window.onload = function() { window.print(); };
    </script>
</body>
</html>
