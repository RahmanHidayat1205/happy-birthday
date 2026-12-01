<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi Halaman Khusus Pendaftaran
if (!isset($_SESSION['user_id']) || $_SESSION['role_nama'] !== 'Pendaftaran') {
    echo "<script>alert('Akses Ditolak!'); window.close();</script>";
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Ambil ID KUNJUNGAN dari parameter URL
$id_kunjungan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data gabungan dari kunjungan, pasien, dan poli
$query = $DBH->prepare("
    SELECT k.*, p.no_rm, p.nama_pasien, p.jenis_kelamin, po.nama_poli 
    FROM kunjungan k
    JOIN pasien p ON k.pasien_id = p.id
    JOIN poli po ON k.poli_id = po.id
    WHERE k.id = :id_kunjungan
");
$query->execute([':id_kunjungan' => $id_kunjungan]);
$kunjungan = $query->fetch(PDO::FETCH_ASSOC);

if (!$kunjungan) {
    echo "<script>alert('Data kunjungan tidak ditemukan!'); window.close();</script>";
    exit();
}

// Ambil identitas RS dari tabel pengaturan
$q_rs = $DBH->query("SELECT nama_rs, alamat FROM pengaturan LIMIT 1");
$rs = $q_rs ? $q_rs->fetch(PDO::FETCH_ASSOC) : null;
$nama_rs = $rs['nama_rs'] ?? 'E-HOSPITAL';
$alamat_rs = $rs['alamat'] ?? '';

// Gunakan kolom no_antrean dari tabel kunjungan (bukan k.id)
$no_antrean = sprintf("%03d", $kunjungan['no_antrean']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Bukti Pendaftaran - <?= htmlspecialchars($kunjungan['no_rm']) ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #e9ecef;
            font-family: 'Inter', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 2rem;
        }

        .id-card {
            width: 80mm;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            padding: 15px;
            text-align: center;
            border: 1px solid #ced4da;
        }

        .rs-title { font-size: 15px; font-weight: 700; margin-bottom: 2px; }
        .rs-address { font-size: 10px; color: #6c757d; border-bottom: 2px dashed #000; padding-bottom: 6px; margin-bottom: 10px; }
        .antrean-title { font-size: 11px; color: #6c757d; text-transform: uppercase; margin-bottom: 0; }
        .antrean-number { font-size: 36px; font-weight: 800; color: #0d6efd; margin: 4px 0; letter-spacing: 2px; }
        .poli-name { font-size: 13px; font-weight: 600; background-color: #f8f9fa; padding: 5px; border-radius: 4px; }
        
        .data-pasien { font-size: 11px; text-align: left; margin-top: 12px; border-top: 1px dashed #ced4da; padding-top: 10px; }
        .data-pasien div { margin-bottom: 3px; }

        @media print {
            @page { margin: 0; size: auto; }
            body { background-color: #ffffff; padding: 0; display: block; }
            .id-card { 
                box-shadow: none; 
                margin: 0 auto; 
                border: none; 
                border-radius: 0; 
                width: 100%;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Tombol Aksi (Hilang saat dicetak) -->
    <div class="no-print mb-4 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary rounded-3 shadow-sm">
            <i class="bi bi-printer me-1"></i> Cetak Bukti
        </button>
        <button onclick="window.close()" class="btn btn-secondary rounded-3 shadow-sm">
            <i class="bi bi-x-circle me-1"></i> Tutup
        </button>
    </div>

    <!-- Area Struk Antrean -->
    <div class="id-card">
        <div class="rs-title"><i class="bi bi-hospital-fill me-1"></i> <?= strtoupper(htmlspecialchars($nama_rs)) ?></div>
        <div class="rs-address"><?= htmlspecialchars($alamat_rs) ?></div>
        
        <p class="antrean-title">Nomor Antrean Poli</p>
        <div class="antrean-number"><?= $no_antrean ?></div>
        <div class="poli-name"><?= htmlspecialchars($kunjungan['nama_poli']) ?></div>
        
        <div class="data-pasien">
            <div><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($kunjungan['created_at'])) ?></div>
            <div><strong>No. RM:</strong> <?= htmlspecialchars($kunjungan['no_rm']) ?></div>
            <div><strong>Nama:</strong> <?= strtoupper(htmlspecialchars($kunjungan['nama_pasien'])) ?></div>
        </div>
        
        <div style="font-size: 9px; margin-top: 14px; color: #6c757d;">
            Harap menunggu panggilan dari petugas poli.
        </div>
    </div>

</body>
</html>