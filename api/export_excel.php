<?php
/**
 * Export ke Excel (format CSV/XLS)
 */
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit; }
require_once '../config/database.php';

$type = $_GET['type'] ?? 'harian';

if ($type === 'rekap') {
    // Export rekap bulanan
    $bulan = (int)($_GET['bulan'] ?? date('m'));
    $tahun = (int)($_GET['tahun'] ?? date('Y'));

    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
    $hariEfektif = 0;
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dow = date('N', mktime(0,0,0,$bulan,$d,$tahun));
        if ($dow <= 6) $hariEfektif++;
    }

    $namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas,
            COUNT(CASE WHEN p.status='Hadir' THEN 1 END) as hadir,
            COUNT(CASE WHEN p.status='Sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN p.status='Izin' THEN 1 END) as izin
        FROM siswa s
        LEFT JOIN presensi p ON s.id = p.siswa_id AND MONTH(p.tanggal)=? AND YEAR(p.tanggal)=?
        GROUP BY s.id, s.nis, s.nama, s.kelas
        ORDER BY s.kelas, s.nama
    ");
    $stmt->execute([$bulan, $tahun]);
    $data = $stmt->fetchAll();

    $filename = "Rekap_Presensi_{$namaBulan[$bulan]}_{$tahun}.xls";
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo '<h2>Rekap Presensi - ' . $namaBulan[$bulan] . ' ' . $tahun . '</h2>';
    echo '<p>Hari Efektif: ' . $hariEfektif . ' hari</p>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background:#667eea;color:#fff;font-weight:bold;">';
    echo '<th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th>';
    echo '<th>Hadir</th><th>Sakit</th><th>Izin</th><th>Alfa</th><th>Persentase</th>';
    echo '</tr>';

    $no = 1;
    foreach ($data as $r) {
        $alfa = $hariEfektif - $r['hadir'] - $r['sakit'] - $r['izin'];
        if ($alfa < 0) $alfa = 0;
        $persen = $hariEfektif > 0 ? round(($r['hadir']/$hariEfektif)*100) : 0;
        echo '<tr>';
        echo '<td>'.$no++.'</td>';
        echo '<td>'.$r['nis'].'</td>';
        echo '<td>'.$r['nama'].'</td>';
        echo '<td>'.$r['kelas'].'</td>';
        echo '<td>'.$r['hadir'].'</td>';
        echo '<td>'.$r['sakit'].'</td>';
        echo '<td>'.$r['izin'].'</td>';
        echo '<td>'.$alfa.'</td>';
        echo '<td>'.$persen.'%</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';

} else {
    // Export harian
    $tanggal = $_GET['tanggal'] ?? date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT s.nis, s.nama, s.kelas, p.tanggal, p.jam, p.status
        FROM presensi p JOIN siswa s ON p.siswa_id = s.id
        WHERE p.tanggal = ? ORDER BY p.jam ASC
    ");
    $stmt->execute([$tanggal]);
    $data = $stmt->fetchAll();

    $filename = "Presensi_" . date('d-m-Y', strtotime($tanggal)) . ".xls";
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo '<h2>Data Presensi - ' . date('d F Y', strtotime($tanggal)) . '</h2>';
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr style="background:#667eea;color:#fff;font-weight:bold;">';
    echo '<th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Tanggal</th><th>Jam Masuk</th><th>Status</th>';
    echo '</tr>';

    $no = 1;
    foreach ($data as $r) {
        echo '<tr>';
        echo '<td>'.$no++.'</td>';
        echo '<td>'.$r['nis'].'</td>';
        echo '<td>'.$r['nama'].'</td>';
        echo '<td>'.$r['kelas'].'</td>';
        echo '<td>'.date('d/m/Y', strtotime($r['tanggal'])).'</td>';
        echo '<td>'.$r['jam'].'</td>';
        echo '<td>'.$r['status'].'</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
}
