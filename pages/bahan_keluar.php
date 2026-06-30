<?php
include '../includes/config.php';
include '../includes/header.php';

$start_date = $_GET['start'] ?? '';
$end_date = $_GET['end'] ?? '';

$where = '';
if ($start_date && $end_date) {
    $where = "WHERE bk.tanggal_keluar BETWEEN '$start_date' AND '$end_date'";
}

$query = "
    SELECT bk.tanggal_keluar, b.id_bahan, b.nama_bahan, b.satuan, bk.jumlah, u.nama_lengkap as nama_user
    FROM bahan_keluar bk
    JOIN bahan b ON bk.id_bahan = b.id_bahan
    LEFT JOIN users u ON bk.user_id = u.id
    $where
    ORDER BY bk.tanggal_keluar DESC
";
$result = mysqli_query($conn, $query);
?>

<style>
    @font-face {
        font-family: 'eFootball-Stencil';
        src: url('../assets/font/eFootballStencil-Regular.ttf');
    }

    @font-face {
        font-family: 'eFootball-Bold';
        src: url('../assets/font/eFootballSans-Bold.ttf');
    }

    @font-face {
        font-family: 'eFootball-Regular';
        src: url('../assets/font/eFootballSans-Regular.ttf');
    }

    body {
        background-image: url(../assets/img/bgdark.png);
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
    }

    h2 {
        font-family: eFootball-Stencil;
        color: #fff;
    }

    label,
    a,
    p {
        color: #fff;
        font-family: eFootball-Regular;
    }

    table {
        font-family: eFootball-Regular;
    }

    .table th,
    .table td {
        border-left: none !important;
        border-right: none !important;
    }

    thead.table-dark th {
        background-color: rgb(224, 224, 26);
        color: rgb(13, 13, 97);
        border-top: 2px solid rgb(224, 224, 26);
        border-bottom: 2px solid rgb(224, 224, 26);
    }

    tbody td {
        background-color: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-top: 3px solid rgb(224, 224, 26);
        border-bottom: 3px solid rgb(224, 224, 26);
    }

    tbody tr:hover td {
        background-color: rgb(0, 7, 102) !important;
        color: #fff !important;
        cursor: pointer;
    }

    .btn-tambah {
        background: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        padding: .5rem;
        text-decoration: none;
        border-radius: .5rem;
        display: inline-block;
        font-family: eFootball-Bold;
        border: 2px solid rgb(224, 224, 26) !important;
    }
    .btn-tambah:hover {
        background: rgb(200, 200, 20) !important;
        color: rgb(13, 13, 97) !important;
    }
    .btn-primary {
        background: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        border: 2px solid rgb(224, 224, 26) !important;
        font-family: eFootball-Bold;
    }
    .btn-primary:hover {
        background: rgb(200, 200, 20) !important;
        color: rgb(13, 13, 97) !important;
    }
    .btn-secondary {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border: 3px solid rgb(224, 224, 26) !important;
        font-family: eFootball-Bold;
    }
    .btn-secondary:hover {
        background: rgb(20, 20, 120) !important;
        color: rgb(224, 224, 26) !important;
    }

    /* SweetAlert2 Custom Styling */
    .swal2-popup.pakai-bahan-modal {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        max-width: 520px !important;
        width: 98vw !important;
        padding: 1.5rem !important;
        overflow: visible !important;
        transform: scale(1);
        transform-origin: center;
    }
    .swal2-popup.pakai-bahan-modal .card,
    .swal2-popup.pakai-bahan-modal .card-header,
    .swal2-popup.pakai-bahan-modal .card-body,
    .swal2-popup.pakai-bahan-modal .form-control,
    .swal2-popup.pakai-bahan-modal .form-select,
    .swal2-popup.pakai-bahan-modal .input-group-text {
        background: rgb(13, 13, 97) !important;
        color: rgb(224, 224, 26) !important;
        border-color: rgb(224, 224, 26) !important;
        border-radius: 6px !important;
    }
    .swal2-popup.pakai-bahan-modal .form-control::placeholder {
        color: rgba(224, 224, 26, 0.5) !important;
    }
    .swal2-popup.pakai-bahan-modal label,
    .swal2-popup.pakai-bahan-modal .form-label,
    .swal2-popup.pakai-bahan-modal .card-header,
    .swal2-popup.pakai-bahan-modal h6 {
        color: rgb(224, 224, 26) !important;
    }
    .swal2-popup.pakai-bahan-modal .swal2-actions {
        gap: 16px !important;
        margin-top: 18px !important;
    }
    .swal2-popup.pakai-bahan-modal .swal2-cancel {
        background: none !important;
        color: rgb(224, 224, 26) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .swal2-popup.pakai-bahan-modal .swal2-confirm {
        background: rgb(224, 224, 26) !important;
        color: rgb(13, 13, 97) !important;
        border: none !important;
        font-weight: bold !important;
        box-shadow: none !important;
    }
    .swal2-popup.pakai-bahan-modal .swal2-validation-message {
        min-height: 22px;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    @media (max-width: 800px) {
        .swal2-popup.pakai-bahan-modal {
            max-width: 99vw !important;
            width: 99vw !important;
            padding: 0.5rem !important;
        }
    }
    .swal2-popup.pakai-bahan-modal .card-header {
        border-bottom-left-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }

    /* Calendar icon color for date inputs */
    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1) sepia(1) saturate(1000%) hue-rotate(0deg) !important;
        cursor: pointer !important;
    }

    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-calendar-picker-indicator:hover {
        filter: invert(1) sepia(1) saturate(1000%) hue-rotate(0deg) brightness(1.5) !important;
    }

    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-datetime-edit-fields-wrapper {
        color: rgb(224, 224, 26) !important;
    }

    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-datetime-edit {
        color: rgb(224, 224, 26) !important;
    }

    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-datetime-edit-month-field,
    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-datetime-edit-day-field,
    .swal2-popup.pakai-bahan-modal input[type="date"]::-webkit-datetime-edit-year-field {
        color: rgb(224, 224, 26) !important;
    }

    .filter-label {
        font-family: eFootball-Regular;
        color: #fff;
    }
</style>

<div class="container mt-4">
    <h2>Data Bahan Keluar</h2>

    <button type="button" class="btn-tambah mb-3" onclick="showPakaiBahanForm()" style="background: rgb(224, 224, 26); color: rgb(13, 13, 97); border: 2px solid rgb(224, 224, 26); font-family: eFootball-Bold;">
        <i class="bi bi-dash-circle-fill"></i> Pakai Bahan
    </button>

    <!-- Filter Tanggal -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label for="start" class="form-label">Dari Tanggal</label>
            <input type="date" class="form-control" id="start" name="start" value="<?= htmlspecialchars($start_date) ?>">
        </div>
        <div class="col-md-4">
            <label for="end" class="form-label">Sampai Tanggal</label>
            <input type="date" class="form-control" id="end" name="end" value="<?= htmlspecialchars($end_date) ?>">
        </div>
        <div class="col-md-4 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1" style="background: rgb(224, 224, 26); color: rgb(13, 13, 97); border: 2px solid rgb(224, 224, 26); font-family: eFootball-Bold;">Filter</button>
            <a href="bahan_keluar.php" class="btn btn-secondary flex-grow-1" style="background: rgb(13, 13, 97); color: rgb(224, 224, 26); border: 3px solid rgb(224, 224, 26) !important; font-family: eFootball-Bold;">Reset</a>
        </div>
    </form>

    <!-- Tabel Data -->
    <table class="table table-sm table-hover mt-4">
        <thead class="table-dark text-center">
            <tr>
                <th>ID Bahan</th>
                <th>Nama Bahan</th>
                <th>Jumlah Keluar</th>
                <th>Tanggal Keluar</th>
                <th>Dikeluarkan Oleh</th>
            </tr>
        </thead>
        <tbody class="text-center">
            <?php if (mysqli_num_rows($result) > 0) : ?>
                <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                    <tr>
                        <td><?= htmlspecialchars($row['id_bahan']) ?></td>
                        <td><?= htmlspecialchars($row['nama_bahan']) ?></td>
                        <td><?= htmlspecialchars($row['jumlah']) . ' ' . htmlspecialchars($row['satuan']) ?></td>
                        <td><?= date('d/m/Y | H:i:s', strtotime($row['tanggal_keluar'])) ?> WIB</td>
                        <td><?= htmlspecialchars($row['nama_user']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else : ?>
                <tr>
                    <td colspan="4">Tidak ada data bahan keluar.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- SweetAlert + Validasi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Fungsi untuk menampilkan form SweetAlert2
    function showPakaiBahanForm() {
        // Ambil data bahan dari PHP
        const bahanOptions = <?php 
            $bahanQuery = mysqli_query($conn, "SELECT * FROM bahan ORDER BY nama_bahan ASC");
            $bahanArray = [];
            while ($row = mysqli_fetch_assoc($bahanQuery)) {
                $bahanArray[] = [
                    'id' => $row['id_bahan'],
                    'nama' => $row['nama_bahan'],
                    'stok' => $row['stok']
                ];
            }
            echo json_encode($bahanArray);
        ?>;

        // Buat HTML untuk select bahan
        let bahanSelectHTML = '<select name="id_bahan" id="swal-id_bahan" class="form-select" required>';
        bahanSelectHTML += '<option value="">-- Pilih Bahan --</option>';
        bahanOptions.forEach(bahan => {
            bahanSelectHTML += `<option value="${bahan.id}">${bahan.nama} (Stok: ${bahan.stok})</option>`;
        });
        bahanSelectHTML += '</select>';

        Swal.fire({
            title: '<span style="color: rgb(224,224,26)">Pakai Bahan</span>',
            html: `
                <form id="pakaiBahanForm" class="text-start">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Informasi Penggunaan Bahan</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="swal-id_bahan" class="form-label">Pilih Bahan</label>
                                ${bahanSelectHTML}
                            </div>
                            <div class="mb-3">
                                <label for="swal-jumlah" class="form-label">Jumlah Pakai</label>
                                <input type="number" name="jumlah" id="swal-jumlah" class="form-control" min="1" placeholder="Masukkan jumlah" required>
                            </div>
                            <div class="mb-3">
                                <label for="swal-tanggal" class="form-label">Tanggal Pakai</label>
                                <input type="date" name="tanggal" id="swal-tanggal" class="form-control" value="${new Date().toISOString().split('T')[0]}" required>
                            </div>
                            <small style="color: rgba(224, 224, 26, 0.7); display: block; margin-top: 15px; font-size: 12px;">Waktu akan diambil otomatis dari sistem saat data disimpan.</small>
                        </div>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'swal2-popup pakai-bahan-modal',
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            },
            buttonsStyling: false,
            reverseButtons: true,
            preConfirm: () => {
                const form = document.getElementById('pakaiBahanForm');
                const formData = new FormData(form);
                
                if (!formData.get('id_bahan') || !formData.get('jumlah') || !formData.get('tanggal')) {
                    Swal.showValidationMessage('Silakan lengkapi semua field');
                    setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                    return false;
                }
                
                if (formData.get('jumlah') <= 0) {
                    Swal.showValidationMessage('Jumlah pakai harus lebih dari 0');
                    setTimeout(() => { Swal.resetValidationMessage(); }, 1500);
                    return false;
                }
                
                return { 
                    idBahan: formData.get('id_bahan'), 
                    jumlah: formData.get('jumlah'), 
                    tanggal: formData.get('tanggal') 
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Buat form dan submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'tambah_bahan_keluar.php';
                
                const idBahanInput = document.createElement('input');
                idBahanInput.type = 'hidden';
                idBahanInput.name = 'id_bahan';
                idBahanInput.value = result.value.idBahan;
                
                const jumlahInput = document.createElement('input');
                jumlahInput.type = 'hidden';
                jumlahInput.name = 'jumlah';
                jumlahInput.value = result.value.jumlah;
                
                const tanggalInput = document.createElement('input');
                tanggalInput.type = 'hidden';
                tanggalInput.name = 'tanggal';
                tanggalInput.value = result.value.tanggal;
                
                form.appendChild(idBahanInput);
                form.appendChild(jumlahInput);
                form.appendChild(tanggalInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Validasi untuk form filter
    const filterForm = document.querySelector('form[method="GET"]');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            const start = document.getElementById('start').value;
            const end = document.getElementById('end').value;

            if (!start || !end) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Tanggal belum lengkap',
                    text: 'Silakan pilih tanggal awal dan akhir terlebih dahulu.',
                    confirmButtonColor: '#0072ff',
                    background: '#f1f1f1'
                });
            }
        });
    }
</script>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php include '../includes/footer.php'; ?>