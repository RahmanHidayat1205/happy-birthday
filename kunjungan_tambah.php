<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Khusus Pendaftaran
if (!isset($_SESSION['user_id']) || $_SESSION['role_nama'] !== 'Pendaftaran') {
    header("Location: ../index.php?pesan=akses_ditolak");
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Menangkap parameter pasien_id jika diarahkan dari pasien.php atau pasien_tambah.php
$selected_pasien_id = isset($_GET['pasien_id']) ? (int)$_GET['pasien_id'] : 0;

if (isset($_POST['daftar'])) {
    $pasien_id = (int)$_POST['pasien_id'];
    $poli_id   = (int)$_POST['poli_id'];
    $tanggal   = date('Y-m-d');
    $status    = 'Menunggu'; // Wajib sesuai ENUM('Menunggu','Diperiksa Perawat','Diperiksa Dokter','Selesai')
    $user_id   = $_SESSION['user_id'];

    // =============================================================
    // Generate No Antrean Otomatis (Reset Tiap Hari & Tiap Poli)
    // =============================================================
    $q_antrean = $DBH->prepare("
        SELECT MAX(no_antrean) AS max_antrean 
        FROM kunjungan 
        WHERE poli_id = :poli_id 
        AND tanggal_kunjungan = :tanggal
    ");
    
    $q_antrean->execute([
        ':poli_id' => $poli_id,
        ':tanggal' => $tanggal
    ]);
    
    $d_antrean = $q_antrean->fetch(PDO::FETCH_ASSOC);
    $no_antrean = ($d_antrean && $d_antrean['max_antrean']) ? $d_antrean['max_antrean'] + 1 : 1;
    // =============================================================

    try {
        $query = $DBH->prepare("
            INSERT INTO kunjungan (pasien_id, poli_id, tanggal_kunjungan, status_kunjungan, user_id_pendaftar, no_antrean) 
            VALUES (:pasien_id, :poli_id, :tanggal, :status, :user_id, :no_antrean)
        ");
        
        $query->execute([
            ':pasien_id'  => $pasien_id,
            ':poli_id'    => $poli_id,
            ':tanggal'    => $tanggal,
            ':status'     => $status,
            ':user_id'    => $user_id,
            ':no_antrean' => $no_antrean
        ]);
        
        echo "<script>alert('Pendaftaran berobat berhasil! Nomor Antrean: $no_antrean'); window.location='kunjungan.php';</script>";
        exit();
    } catch (PDOException $e) {
        echo "<script>alert('Gagal mendaftarkan kunjungan: " . addslashes($e->getMessage()) . "');</script>";
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
include __DIR__ . '/../templates/navbar.php'; 
?>

<div class="container-fluid fade-in">
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div class="mb-3 mb-md-0">
            <h3 class="fw-bold text-dark mb-1">Form Pendaftaran Kunjungan</h3>
            <span class="text-muted small">Daftarkan pasien ke poliklinik tujuan</span>
        </div>
        <a href="kunjungan.php" class="btn btn-outline-secondary rounded-3 shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <!-- Form Card -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white pb-0 pt-3 border-bottom-0">
            <h6 class="fw-bold text-secondary"><i class="bi bi-ui-checks me-2"></i> Input Data Kunjungan</h6>
        </div>
        <div class="card-body p-4">
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label fw-medium">Pilih Pasien <span class="text-danger">*</span></label>
                    <select name="pasien_id" class="form-select" required>
                        <option value="">-- Cari / Pilih Pasien --</option>
                        <?php
                        $p = $DBH->query("SELECT id, no_rm, nama_pasien FROM pasien ORDER BY nama_pasien ASC");
                        while($row_p = $p->fetch(PDO::FETCH_ASSOC)) {
                            $selected = ($row_p['id'] == $selected_pasien_id) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($row_p['id']) . "' $selected>" . htmlspecialchars($row_p['no_rm']) . " - " . htmlspecialchars($row_p['nama_pasien']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="form-label fw-medium">Pilih Poliklinik Tujuan <span class="text-danger">*</span></label>
                    <select name="poli_id" class="form-select" required>
                        <option value="">-- Pilih Poli --</option>
                        <?php
                        $po = $DBH->query("SELECT id, nama_poli FROM poli ORDER BY nama_poli ASC");
                        while($row_po = $po->fetch(PDO::FETCH_ASSOC)) {
                            echo "<option value='" . htmlspecialchars($row_po['id']) . "'>" . htmlspecialchars($row_po['nama_poli']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <hr class="text-muted mt-4 mb-4">
                
                <div class="d-flex justify-content-end">
                    <button type="submit" name="daftar" class="btn btn-primary rounded-3 px-4 shadow-sm">
                        <i class="bi bi-check-circle me-2"></i> Daftarkan Kunjungan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>