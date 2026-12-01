<?php 
// File: pendaftaran/pasien.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Khusus Pendaftaran
if (!isset($_SESSION['user_id']) || $_SESSION['role_nama'] !== 'Pendaftaran') {
    header("Location: ../index.php?pesan=akses_ditolak");
    exit();
}

require_once '../config/database.php';
include '../templates/header.php'; 
include '../templates/sidebar.php'; 
include '../templates/navbar.php'; 
?>

<!-- Header Halaman -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-primary mb-1">Data Rekam Medis Pasien</h4>
        <p class="text-muted small mb-0">Kelola identitas pasien terdaftar dan riwayat nomor rekam medis.</p>
    </div>
    <a href="pasien_tambah.php" class="btn btn-primary fw-semibold shadow-sm">
        <i class="bi bi-plus-circle me-1"></i> Tambah Pasien Baru
    </a>
</div>

<!-- Kotak Tabel Data -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 border-bottom-0">
        <h6 class="mb-0 fw-bold text-secondary">Daftar Pasien Terdaftar</h6>
    </div>
    <div class="card-body">
        
        <!-- Form Pencarian (Search Bar) -->
        <form action="" method="GET" class="mb-3 d-flex" style="max-width: 450px;">
            <input type="text" name="cari" class="form-control me-2" placeholder="Cari No. RM, Nama, atau NIK..." value="<?= isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : '' ?>">
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button>
            <?php if (!empty($_GET['cari'])): ?>
                <a href="pasien.php" class="btn btn-outline-secondary ms-1" title="Reset Pencarian"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>

        <!-- Tabel Data -->
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" width="5%">No</th>
                        <th width="15%">No. RM</th>
                        <th>Nama Lengkap</th>
                        <th>NIK</th>
                        <th>Jenis Kelamin</th>
                        <th>No. HP</th>
                        <th class="text-center" width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    $cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
                    
                    if ($cari != "") {
                        $query = $DBH->prepare("SELECT * FROM pasien WHERE no_rm LIKE :cari OR nama_pasien LIKE :cari OR nik LIKE :cari ORDER BY no_rm DESC");
                        $searchTerm = "%$cari%";
                        $query->execute([':cari' => $searchTerm]);
                    } else {
                        $query = $DBH->query("SELECT * FROM pasien ORDER BY no_rm DESC");
                    }

                    $daftar_pasien = $query->fetchAll(PDO::FETCH_ASSOC);

                    if (count($daftar_pasien) > 0) {
                        foreach ($daftar_pasien as $data) {
                    ?>
                    <tr>
                        <td class="text-center"><?= $no++; ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars($data['no_rm']); ?></span></td>
                        <td class="fw-semibold"><?= htmlspecialchars($data['nama_pasien']); ?></td>
                        <td><?= htmlspecialchars($data['nik']); ?></td>
                        <td><?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                        <td><?= htmlspecialchars($data['no_telp']); ?></td>
                        <td class="text-center">
                            <!-- Diarahkan ke kunjungan_tambah.php membawa pasien_id agar langsung terpilih -->
                            <a href="kunjungan_tambah.php?pasien_id=<?= $data['id']; ?>" class="btn btn-sm btn-success" title="Daftarkan Kunjungan"><i class="bi bi-journal-plus"></i></a>
                            <a href="pasien_edit.php?rm=<?= urlencode($data['no_rm']); ?>" class="btn btn-sm btn-warning text-white" title="Edit Data"><i class="bi bi-pencil-square"></i></a>
                        </td>
                    </tr>
                    <?php 
                        }
                    } else {
                    ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada data pasien ditemukan.</td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        
    </div>
</div>

<?php include '../templates/footer.php'; ?>