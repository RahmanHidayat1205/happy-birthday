<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Khusus Pendaftaran
if (!isset($_SESSION['user_id']) || $_SESSION['role_nama'] !== 'Pendaftaran') {
    header("Location: ../index.php?pesan=akses_ditolak");
    exit();
}

require_once '../config/database.php';

if (!isset($_GET['rm'])) {
    header("Location: pasien.php");
    exit();
}

$no_rm = $_GET['rm'];

$query_pasien = $DBH->prepare("SELECT * FROM pasien WHERE no_rm = :no_rm");
$query_pasien->execute([':no_rm' => $no_rm]);
$data_pasien = $query_pasien->fetch(PDO::FETCH_ASSOC);

if (!$data_pasien) {
    echo "<script>alert('Data pasien tidak ditemukan!'); window.location='pasien.php';</script>";
    exit();
}

if (isset($_POST['update'])) {
    $nik       = trim($_POST['nik']);
    $nama      = trim($_POST['nama_pasien']);
    $tgl_lahir = $_POST['tanggal_lahir'];
    $jk        = $_POST['jenis_kelamin'];
    $gol_darah = $_POST['gol_darah'];
    $alamat    = trim($_POST['alamat']);
    $no_telp   = trim($_POST['no_telp']);

    // Cek apakah NIK baru bertabrakan dengan pasien lain
    $cek_nik = $DBH->prepare("SELECT nik FROM pasien WHERE nik = :nik AND no_rm != :no_rm");
    $cek_nik->execute([
        ':nik' => $nik,
        ':no_rm' => $no_rm
    ]);
    
    if ($cek_nik->fetch()) {
        echo "<script>alert('Gagal! NIK $nik sudah digunakan oleh pasien lain.'); window.history.back();</script>";
        exit();
    } else {
        try {
            $query_update = $DBH->prepare("UPDATE pasien SET 
                                            nik = :nik, 
                                            nama_pasien = :nama, 
                                            tanggal_lahir = :tgl_lahir, 
                                            jenis_kelamin = :jk, 
                                            gol_darah = :gol_darah, 
                                            alamat = :alamat, 
                                            no_telp = :no_telp 
                                         WHERE no_rm = :no_rm");
            
            $query_update->execute([
                ':nik'       => $nik,
                ':nama'      => $nama,
                ':tgl_lahir' => $tgl_lahir,
                ':jk'        => $jk,
                ':gol_darah' => $gol_darah,
                ':alamat'    => $alamat,
                ':no_telp'   => $no_telp,
                ':no_rm'     => $no_rm
            ]);
            
            echo "<script>alert('Data pasien berhasil diperbarui!'); window.location='pasien.php';</script>";
            exit();
        } catch (PDOException $e) {
            echo "<script>alert('Gagal mengupdate data: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

include '../templates/header.php';
include '../templates/sidebar.php';
include '../templates/navbar.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-warning mb-1">Edit Data Pasien</h2>
            <p class="text-muted small mb-0">Formulir pembaruan data identitas untuk Rekam Medis: <span class="fw-bold text-dark"><?= htmlspecialchars($no_rm) ?></span></p>
        </div>
        <a href="pasien.php" class="btn btn-secondary btn-sm shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-4 border-top border-warning border-3">
        <div class="card-body p-4">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nomor Rekam Medis (No. RM)</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($data_pasien['no_rm']) ?>" readonly disabled>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NIK (Nomor Induk Kependudukan) <span class="text-danger">*</span></label>
                        <input type="text" name="nik" class="form-control" required maxlength="16" pattern="\d{16}" title="NIK harus terdiri dari 16 digit angka" value="<?= htmlspecialchars($data_pasien['nik']) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Lengkap Pasien <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pasien" class="form-control" required value="<?= htmlspecialchars($data_pasien['nama_pasien']) ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_lahir" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= htmlspecialchars($data_pasien['tanggal_lahir']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="jenis_kelamin" class="form-select" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L" <?= $data_pasien['jenis_kelamin'] == 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                            <option value="P" <?= $data_pasien['jenis_kelamin'] == 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Golongan Darah</label>
                        <select name="gol_darah" class="form-select">
                            <option value="">-- Pilih Gol. Darah --</option>
                            <option value="A" <?= $data_pasien['gol_darah'] == 'A' ? 'selected' : '' ?>>A</option>
                            <option value="B" <?= $data_pasien['gol_darah'] == 'B' ? 'selected' : '' ?>>B</option>
                            <option value="AB" <?= $data_pasien['gol_darah'] == 'AB' ? 'selected' : '' ?>>AB</option>
                            <option value="O" <?= $data_pasien['gol_darah'] == 'O' ? 'selected' : '' ?>>O</option>
                            <option value="-" <?= $data_pasien['gol_darah'] == '-' ? 'selected' : '' ?>>Belum Diketahui (-)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Nomor Telepon / HP <span class="text-danger">*</span></label>
                        <input type="text" name="no_telp" class="form-control" required maxlength="20" value="<?= htmlspecialchars($data_pasien['no_telp']) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($data_pasien['alamat']) ?></textarea>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 mt-4">
                        <a href="pasien.php" class="btn btn-light border px-4">Batal</a>
                        <button type="submit" name="update" class="btn btn-warning px-4 fw-semibold shadow-sm text-dark">
                            <i class="bi bi-save me-1"></i> Update Data Pasien
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>