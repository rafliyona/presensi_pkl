/**
 * PresensiKu - Main JavaScript
 * Handles: Theme toggle, Sidebar, Scanner barcode, AJAX
 */

document.addEventListener('DOMContentLoaded', function () {

    // ============================================
    // THEME (Dark/Light Mode)
    // ============================================
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);

    // ============================================
    // SCANNER BARCODE HANDLER
    // ============================================
    const scanInput = document.getElementById('scanInput');
    if (scanInput) {
        scanInput.focus();

        // Auto-submit on Enter (barcode scanner sends Enter after scan)
        scanInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const nis = this.value.trim();
                if (nis) {
                    processScan(nis);
                }
                this.value = '';
            }
        });

        // Keep focus on scan input at all times
        document.addEventListener('click', function (e) {
            // Don't steal focus from other interactive elements
            if (!e.target.closest('a, button, input:not(#scanInput), select, textarea')) {
                scanInput.focus();
            }
        });

        // Refocus when window regains focus
        window.addEventListener('focus', function () {
            scanInput.focus();
        });
    }
});

// ============================================
// THEME TOGGLE
// ============================================
function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme');
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    updateThemeIcon(next);
}

function updateThemeIcon(theme) {
    const icon = document.getElementById('themeIcon');
    if (icon) {
        icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
}

// ============================================
// SIDEBAR TOGGLE (Mobile)
// ============================================
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('show');
    document.getElementById('sidebarOverlay').classList.remove('show');
}

// ============================================
// PROCESS SCAN
// ============================================
function processScan(nis) {
    // Show loading
    Swal.fire({
        title: 'Memproses...',
        text: 'Mencari data siswa',
        allowOutsideClick: false,
        showConfirmButton: false,
        timer: 800,
        didOpen: () => Swal.showLoading()
    });

    fetch('api/scan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'nis=' + encodeURIComponent(nis)
    })
    .then(response => response.json())
    .then(data => {
        Swal.close();

        const resultDiv = document.getElementById('scanResult');
        const card = document.getElementById('resultCard');
        const statusIcon = document.getElementById('resultStatus');

        if (data.success) {
            // SUCCESS - Presensi berhasil
            card.className = 'result-card';
            statusIcon.className = 'result-status success';
            statusIcon.innerHTML = '<i class="fas fa-check"></i>';
            document.getElementById('resultName').textContent = data.nama;
            document.getElementById('resultMessage').textContent = 'Presensi berhasil dicatat!';
            document.getElementById('resultNis').textContent = data.nis;
            document.getElementById('resultKelas').textContent = data.kelas;
            document.getElementById('resultTanggal').textContent = data.tanggal;
            document.getElementById('resultJam').textContent = data.jam;
            resultDiv.classList.add('show');

            Swal.fire({
                icon: 'success',
                title: 'Presensi Berhasil! ✅',
                html: '<strong>' + data.nama + '</strong><br>' + data.kelas + '<br><small>Jam: ' + data.jam + '</small>',
                timer: 2500,
                showConfirmButton: false,
                background: getComputedStyle(document.documentElement).getPropertyValue('--bg-card')
            });

            // Add row to today's table
            addRowToTable(data);

        } else if (data.duplicate) {
            // DUPLICATE - Sudah presensi
            card.className = 'result-card warning';
            statusIcon.className = 'result-status warning';
            statusIcon.innerHTML = '<i class="fas fa-exclamation"></i>';
            document.getElementById('resultName').textContent = data.nama;
            document.getElementById('resultMessage').textContent = 'Sudah presensi hari ini!';
            document.getElementById('resultNis').textContent = data.nis;
            document.getElementById('resultKelas').textContent = data.kelas;
            document.getElementById('resultTanggal').textContent = data.tanggal;
            document.getElementById('resultJam').textContent = data.jam;
            resultDiv.classList.add('show');

            Swal.fire({
                icon: 'warning',
                title: 'Sudah Presensi! ⚠️',
                html: '<strong>' + data.nama + '</strong> sudah presensi hari ini.<br><small>Jam: ' + data.jam + '</small>',
                timer: 2500,
                showConfirmButton: false
            });

        } else {
            // ERROR - NIS tidak ditemukan
            card.className = 'result-card error';
            statusIcon.className = 'result-status error';
            statusIcon.innerHTML = '<i class="fas fa-times"></i>';
            document.getElementById('resultName').textContent = 'Tidak Ditemukan';
            document.getElementById('resultMessage').textContent = data.message;
            document.getElementById('resultNis').textContent = nis;
            document.getElementById('resultKelas').textContent = '-';
            document.getElementById('resultTanggal').textContent = '-';
            document.getElementById('resultJam').textContent = '-';
            resultDiv.classList.add('show');

            Swal.fire({
                icon: 'error',
                title: 'NIS Tidak Ditemukan! ❌',
                text: data.message,
                timer: 2500,
                showConfirmButton: false
            });
        }

        // Refocus scan input
        setTimeout(function() {
            const scanInput = document.getElementById('scanInput');
            if (scanInput) scanInput.focus();
        }, 300);
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error Sistem',
            text: 'Tidak dapat terhubung ke server.'
        });
        console.error('Scan error:', error);
    });
}

// ============================================
// ADD ROW TO TODAY TABLE (Realtime)
// ============================================
function addRowToTable(data) {
    const tbody = document.getElementById('todayBody');
    if (!tbody) return;

    // Remove empty message row
    const emptyRow = document.getElementById('emptyRow');
    if (emptyRow) emptyRow.remove();

    const rowCount = tbody.querySelectorAll('tr:not(#emptyRow)').length + 1;

    const newRow = document.createElement('tr');
    newRow.style.animation = 'fadeUp .4s ease-out';
    newRow.innerHTML = `
        <td>${rowCount}</td>
        <td><span class="fw-semibold">${escapeHtml(data.nis)}</span></td>
        <td>${escapeHtml(data.nama)}</td>
        <td>${escapeHtml(data.kelas)}</td>
        <td>${escapeHtml(data.tanggal)}</td>
        <td><span class="badge badge-hadir rounded-pill px-3">${escapeHtml(data.jam)}</span></td>
        <td><span class="badge badge-${data.status.toLowerCase()} rounded-pill px-3">${escapeHtml(data.status)}</span></td>
    `;

    // Insert at top
    tbody.insertBefore(newRow, tbody.firstChild);
}

// ============================================
// HELPER: Escape HTML
// ============================================
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
}
