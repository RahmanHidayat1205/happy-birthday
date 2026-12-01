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
?>

<div class="container-fluid fade-in">
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div class="mb-3 mb-md-0">
            <h3 class="fw-bold text-dark mb-1">Pendaftaran Berobat</h3>
            <span class="text-muted small">Kelola antrean dan kunjungan pasien rumah sakit</span>
        </div>
        <a href="kunjungan_tambah.php" class="btn btn-primary rounded-3 shadow-sm">
            <i class="bi bi-journal-plus me-2"></i> Kunjungan Baru
        </a>
    </div>

    <!-- Tabel Data Kunjungan -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white pb-0 pt-3 border-bottom-0">
            <h6 class="fw-bold text-secondary"><i class="bi bi-list-ul me-2"></i> Daftar Kunjungan Pasien</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="8%" class="text-center">Antrean</th>
                            <th width="13%">No. RM</th>
                            <th>Nama Pasien</th>
                            <th>Poli Tujuan</th>
                            <th>Waktu Daftar</th>
                            <th class="text-center">Status</th>
                            <th width="12%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = $DBH->query("SELECT k.*, p.nama_pasien, p.no_rm, po.nama_poli 
                                              FROM kunjungan k 
                                              JOIN pasien p ON k.pasien_id = p.id 
                                              JOIN poli po ON k.poli_id = po.id 
                                              ORDER BY k.id DESC");
                        
                        $daftar_kunjungan = $query->fetchAll(PDO::FETCH_ASSOC);
                        
                        if(count($daftar_kunjungan) > 0) {
                            foreach($daftar_kunjungan as $row) {
                                // Fallback jika data lama berstatus kosong ''
                                $status_label = !empty($row['status_kunjungan']) ? $row['status_kunjungan'] : 'Menunggu';

                                // Penyesuaian warna badge sesuai ENUM database
                                $status_badge = 'bg-secondary';
                                if ($status_label === 'Menunggu') {
                                    $status_badge = 'bg-warning text-dark';
                                } elseif ($status_label === 'Diperiksa Perawat') {
                                    $status_badge = 'bg-info text-dark';
                                } elseif ($status_label === 'Diperiksa Dokter') {
                                    $status_badge = 'bg-primary';
                                } elseif ($status_label === 'Selesai') {
                                    $status_badge = 'bg-success';
                                }
                        ?>
                        <tr>
                            <td class="text-center">
                                <span class="badge bg-primary-subtle text-primary fs-6">
                                    <?= sprintf("%03d", $row['no_antrean']) ?>
                                </span>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['no_rm']) ?></span></td>
                            <td class="fw-medium text-dark"><?= htmlspecialchars($row['nama_pasien']) ?></td>
                            <td><?= htmlspecialchars($row['nama_poli']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $status_badge ?> rounded-pill px-3"><?= htmlspecialchars($status_label) ?></span>
                            </td>
                            <td class="text-center">
                                <a href="cetak_bukti.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank" title="Cetak Antrean">
                                    <i class="bi bi-printer"></i> Cetak
                                </a>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                        ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-folder-x fs-3 d-block mb-2"></i> Belum ada data kunjungan.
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