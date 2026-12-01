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

// =============================================================
// Generate No RM Otomatis (Format: RM-YYMM-XXX, Reset Tiap Bulan)
// =============================================================
$tahun_bulan = date('ym'); 
$prefix = "RM-" . $tahun_bulan . "-";

$q_rm = $DBH->prepare("SELECT MAX(no_rm) AS max_rm FROM pasien WHERE no_rm LIKE :prefix");
$q_rm->execute([':prefix' => $prefix . '%']);
$d_rm = $q_rm->fetch(PDO::FETCH_ASSOC);

if ($d_rm && $d_rm['max_rm']) {
    $last_rm = $d_rm['max_rm'];
    $no_urut = (int) substr($last_rm, -3);
    $no_urut++;
} else {
    $no_urut = 1;
}

$no_rm = $prefix . sprintf("%03s", $no_urut);
// =============================================================

if (isset($_POST['simpan'])) {
    $nik       = trim($_POST['nik']);
    $nama      = trim($_POST['nama_pasien']);
    $tgl_lahir = $_POST['tanggal_lahir'];
    $jk        = $_POST['jenis_kelamin'];
    $gol_darah = $_POST['gol_darah'];
    $alamat    = trim($_POST['alamat']);
    $no_telp   = trim($_POST['no_telp']);

    // Cek apakah NIK sudah terdaftar di database sebelum disimpan
    $cek_nik = $DBH->prepare("SELECT nik FROM pasien WHERE nik = :nik");
    $cek_nik->execute([':nik' => $nik]);
    
    if ($cek_nik->fetch()) {
        echo "<script>alert('Gagal! NIK $nik sudah terdaftar sebagai pasien.'); window.history.back();</script>";
        exit();
    } else {
        try {
            $query = $DBH->prepare("
                INSERT INTO pasien (no_rm, nik, nama_pasien, tanggal_lahir, jenis_kelamin, gol_darah, alamat, no_telp) 
                VALUES (:no_rm, :nik, :nama, :tgl_lahir, :jk, :gol_darah, :alamat, :no_telp)
            ");
            
            $query->execute([
                ':no_rm'     => $no_rm,
                ':nik'       => $nik,
                ':nama'      => $nama,
                ':tgl_lahir' => $tgl_lahir,
                ':jk'        => $jk,
                ':gol_darah' => $gol_darah,
                ':alamat'    => $alamat,
                ':no_telp'   => $no_telp
            ]);

            $new_pasien_id = $DBH->lastInsertId();
            
            echo "<script>alert('Pasien baru berhasil didaftarkan! No RM: $no_rm. Lanjutkan pendaftaran poli.'); window.location='kunjungan_tambah.php?pasien_id=$new_pasien_id';</script>";
            exit();
        } catch (PDOException $e) {
            echo "<script>alert('Gagal menyimpan data: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
}

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
include __DIR__ . '/../templates/navbar.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-primary mb-1">Form Registrasi Pasien Baru</h2>
            <p class="text-muted small mb-0">Formulir input data identitas pasien untuk mendapatkan Nomor Rekam Medis (RM).</p>
        </div>
        <a href="pasien.php" class="btn btn-secondary btn-sm shadow-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-body p-4">
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nomor Rekam Medis (No. RM)</label>
                        <input type="text" name="no_rm" class="form-control bg-light" value="<?= htmlspecialchars($no_rm) ?>" readonly>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NIK (Nomor Induk Kependudukan) <span class="text-danger">*</span></label>
                        <input type="text" name="nik" class="form-control" required maxlength="16" pattern="\d{16}" title="NIK harus terdiri dari 16 digit angka" placeholder="Masukkan 16 digit NIK KTP">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Lengkap Pasien <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pasien" class="form-control" required placeholder="Masukkan nama lengkap pasien">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_lahir" class="form-control" max="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="jenis_kelamin" class="form-select" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Golongan Darah</label>
                        <select name="gol_darah" class="form-select">
                            <option value="">-- Pilih Gol. Darah --</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                            <option value="-">Belum Diketahui (-)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Nomor Telepon / HP <span class="text-danger">*</span></label>
                        <input type="text" name="no_telp" class="form-control" required maxlength="20" placeholder="Contoh: 081234567890">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea name="alamat" class="form-control" rows="3" required placeholder="Masukkan alamat domisili lengkap"></textarea>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 mt-4">
                        <a href="pasien.php" class="btn btn-light border px-4">Batal</a>
                        <button type="submit" name="simpan" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-save me-1"></i> Simpan Data Pasien
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>