<?php
// Mulai session untuk pengecekan hak akses khusus folder ini
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman: Pastikan yang mengakses adalah role Pendaftaran
if (!isset($_SESSION['user_id']) || $_SESSION['role_nama'] !== 'Pendaftaran') {
    header("Location: ../index.php?pesan=akses_ditolak");
    exit();
}

require_once '../config/database.php';

include '../templates/header.php';
include '../templates/sidebar.php';
include '../templates/navbar.php'; 

// ==========================================
// BLOK QUERY MENGHITUNG STATISTIK DASHBOARD
// ==========================================

// A. Menghitung Total Pasien Terdaftar
$q_pasien = $DBH->query("SELECT COUNT(id) AS total FROM pasien");
$total_pasien = $q_pasien->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// B. Menghitung Kunjungan Hari Ini
$q_kunjungan = $DBH->query("SELECT COUNT(id) AS total FROM kunjungan WHERE tanggal_kunjungan = CURDATE()");
$total_kunjungan = $q_kunjungan->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// C. Menghitung Pasien yang Masih Menunggu Hari Ini (Sesuai ENUM 'Menunggu' di database)
$q_antrean = $DBH->query("SELECT COUNT(id) AS total FROM kunjungan WHERE status_kunjungan = 'Menunggu' AND tanggal_kunjungan = CURDATE()");
$total_antrean = $q_antrean->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!-- KONTEN UTAMA DASHBOARD PENDAFTARAN -->
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Dashboard Front Office</h3>
            <p class="text-muted small mb-0">Selamat datang kembali, <b><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Petugas') ?></b>!</p>
        </div>
        <span class="text-muted small"><?= date('d F Y') ?></span>
    </div>

    <!-- Kartu Informasi / Statistik Singkat -->
    <div class="row">
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="bg-primary text-white rounded-3 p-3 me-3">
                        <i class="bi bi-person-lines-fill fs-2"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Total Pasien Terdaftar</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_pasien) ?></h3> 
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="bg-success text-white rounded-3 p-3 me-3">
                        <i class="bi bi-journal-plus fs-2"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Kunjungan Hari Ini</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_kunjungan) ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-body d-flex align-items-center p-4">
                    <div class="bg-warning text-white rounded-3 p-3 me-3">
                        <i class="bi bi-clock-history fs-2"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Antrean Menunggu</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_antrean) ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pintasan Cepat (Quick Actions) -->
    <div class="row mt-2">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white pb-0 pt-3 border-bottom-0">
                    <h5 class="fw-bold">Aksi Cepat</h5>
                </div>
                <div class="card-body">
                    <a href="pasien_tambah.php" class="btn btn-primary me-2 mb-2">
                        <i class="bi bi-person-plus me-1"></i> Registrasi Pasien Baru
                    </a>
                    <a href="kunjungan_tambah.php" class="btn btn-success me-2 mb-2">
                        <i class="bi bi-file-earmark-medical me-1"></i> Daftarkan Kunjungan Berobat
                    </a>
                    <a href="pasien.php" class="btn btn-outline-secondary mb-2">
                        <i class="bi bi-search me-1"></i> Cari Data Pasien
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>