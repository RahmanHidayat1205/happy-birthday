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

include __DIR__ . '/../templates/header.php';
include __DIR__ . '/../templates/sidebar.php';
include __DIR__ . '/../templates/navbar.php'; 

// Fitur pencarian nama dokter atau poli
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
?>

<div class="container-fluid fade-in">
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div class="mb-3 mb-md-0">
            <h3 class="fw-bold text-dark mb-1">Jadwal Praktik Dokter</h3>
            <span class="text-muted small">Informasi ketersediaan dokter dan jam operasional poliklinik</span>
        </div>
        <!-- Form Pencarian Cepat -->
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="cari" class="form-control" placeholder="Cari dokter atau poli..." value="<?= htmlspecialchars($cari) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
            <?php if ($cari !== ''): ?>
                <a href="jadwal_dokter.php" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel Data Jadwal Dokter -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white pb-0 pt-3 border-bottom-0">
            <h6 class="fw-bold text-secondary"><i class="bi bi-calendar-week me-2"></i> Jadwal Praktik Reguler</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="5%" class="text-center">No</th>
                            <th>Nama Dokter</th>
                            <th>Poliklinik</th>
                            <th>Hari Praktik</th>
                            <th>Jam Operasional</th>
                            <th class="text-center">Status Akun</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Menggunakan tabel 'users' (bukan 'pengguna') dan mengambil u.status
                        $sql = "SELECT j.*, u.nama_lengkap AS nama_dokter, u.status AS status_dokter, p.nama_poli 
                                FROM jadwal_dokter j 
                                JOIN users u ON j.dokter_id = u.id 
                                JOIN poli p ON j.poli_id = p.id";

                        if ($cari !== '') {
                            $sql .= " WHERE u.nama_lengkap LIKE :cari OR p.nama_poli LIKE :cari OR j.hari LIKE :cari";
                        }

                        $sql .= " ORDER BY p.nama_poli ASC, j.hari ASC";

                        $stmt = $DBH->prepare($sql);
                        if ($cari !== '') {
                            $stmt->execute([':cari' => "%$cari%"]);
                        } else {
                            $stmt->execute();
                        }
                        
                        $daftar_jadwal = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        $no = 1;
                        
                        if (count($daftar_jadwal) > 0) {
                            foreach ($daftar_jadwal as $row) {
                                $is_active = (strtolower($row['status_dokter']) === 'aktif');
                                $status_badge = $is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
                                $status_text = $is_active ? 'Tersedia' : 'Non-Aktif';
                        ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="fw-medium text-dark">
                                <i class="bi bi-person-heart text-primary me-2"></i> dr. <?= htmlspecialchars($row['nama_dokter']) ?>
                            </td>
                            <td><?= htmlspecialchars($row['nama_poli']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['hari']) ?></span></td>
                            <td>
                                <i class="bi bi-clock text-secondary me-1"></i> 
                                <?= date('H:i', strtotime($row['jam_mulai'])) ?> - <?= date('H:i', strtotime($row['jam_selesai'])) ?> WIB
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $status_badge ?> rounded-pill px-3"><?= $status_text ?></span>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                        ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-calendar-x fs-3 d-block mb-2"></i> Belum ada data jadwal dokter yang tersedia.
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>