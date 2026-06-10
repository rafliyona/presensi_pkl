<?php
$pageTitle = 'Data Siswa';
require_once 'includes/auth.php';
require_once 'config/database.php';

if (($_SESSION['role'] ?? 'admin') !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Get all students
$siswaList = $pdo->query("SELECT * FROM siswa ORDER BY kelas, nama")->fetchAll();

require_once 'includes/header.php';
?>

<div class="card-custom">
    <div class="card-header-custom">
        <h5><i class="fas fa-user-graduate me-2 text-primary"></i>Daftar Siswa</h5>
        <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa" onclick="resetForm()">
            <i class="fas fa-plus me-1"></i>Tambah Siswa
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table-custom" id="tableSiswa" style="width:100%">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Jurusan</th>
                        <th>QR Code</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($siswaList as $s): ?>
                    <tr id="row-<?= $s['id'] ?>">
                        <td><?= $no++ ?></td>
                        <td><span class="fw-semibold"><?= htmlspecialchars($s['nis']) ?></span></td>
                        <td><?= htmlspecialchars($s['nama']) ?></td>
                        <td><?= htmlspecialchars($s['kelas']) ?></td>
                        <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= htmlspecialchars($s['jurusan']) ?></span></td>
                        <td class="qr-code-cell"><div id="qr-<?= $s['id'] ?>" data-nis="<?= htmlspecialchars($s['nis']) ?>"></div></td>
                        <td>
                            <button class="btn btn-sm btn-outline-custom me-1" onclick='editSiswa(<?= json_encode($s) ?>)' title="Edit">
                                <i class="fas fa-pen"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-custom text-danger" onclick="hapusSiswa(<?= $s['id'] ?>, '<?= htmlspecialchars($s['nama']) ?>')" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalSiswa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formSiswa">
                <div class="modal-body">
                    <input type="hidden" id="siswaId" name="id">
                    <input type="hidden" id="formAction" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label-custom">NIS</label>
                        <input type="text" class="form-control form-control-custom" id="nis" name="nis" placeholder="Contoh: 24.012384" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Nama Lengkap</label>
                        <input type="text" class="form-control form-control-custom" id="nama" name="nama" placeholder="Nama lengkap siswa" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Kelas</label>
                        <input type="text" class="form-control form-control-custom" id="kelas" name="kelas" placeholder="Contoh: XI TJKT A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-custom">Jurusan</label>
                        <input type="text" class="form-control form-control-custom" id="jurusan" name="jurusan" placeholder="Contoh: TJKT" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent">
                        <i class="fas fa-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Initialize DataTable
$(document).ready(function() {
    $('#tableSiswa').DataTable({
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            paginate: { previous: "←", next: "→" },
            emptyTable: "Tidak ada data siswa",
            zeroRecords: "Data tidak ditemukan"
        },
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: [5, 6] }]
    });

    // Generate QR codes
    document.querySelectorAll('.qr-code-cell div[data-nis]').forEach(function(el) {
        new QRCode(el, {
            text: el.dataset.nis,
            width: 60,
            height: 60,
            colorDark: "#1a1a3e",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
    });
});

function resetForm() {
    document.getElementById('formSiswa').reset();
    document.getElementById('siswaId').value = '';
    document.getElementById('formAction').value = 'add';
    document.getElementById('modalTitle').textContent = 'Tambah Siswa';
}

function editSiswa(data) {
    document.getElementById('siswaId').value = data.id;
    document.getElementById('formAction').value = 'edit';
    document.getElementById('modalTitle').textContent = 'Edit Siswa';
    document.getElementById('nis').value = data.nis;
    document.getElementById('nama').value = data.nama;
    document.getElementById('kelas').value = data.kelas;
    document.getElementById('jurusan').value = data.jurusan;
    new bootstrap.Modal(document.getElementById('modalSiswa')).show();
}

function hapusSiswa(id, nama) {
    Swal.fire({
        title: 'Hapus Siswa?',
        html: 'Data <strong>' + nama + '</strong> akan dihapus permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e17055',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api/siswa_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=delete&id=' + id
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon:'success', title:'Terhapus!', text:data.message, timer:1500, showConfirmButton:false })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon:'error', title:'Gagal', text:data.message });
                }
            });
        }
    });
}

// Form submit
document.getElementById('formSiswa').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new URLSearchParams(new FormData(this));
    fetch('api/siswa_action.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalSiswa')).hide();
            Swal.fire({ icon:'success', title:'Berhasil!', text:data.message, timer:1500, showConfirmButton:false })
            .then(() => location.reload());
        } else {
            Swal.fire({ icon:'error', title:'Gagal', text:data.message });
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
