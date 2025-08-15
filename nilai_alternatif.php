<?php
session_start();
include 'config.php';

// Pastikan admin sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Hapus semua nilai
if (isset($_POST['delete_all_nilai'])) {
    $conn->query("DELETE FROM nilai");
    $success = 'Semua nilai alternatif berhasil dihapus!';
}
// Hapus nilai per alternatif
if (isset($_POST['delete_nilai_alt'])) {
    $id_alt = intval($_POST['delete_nilai_alt']);
    $conn->query("DELETE FROM nilai WHERE id_alternatif=$id_alt");
    $success = 'Nilai alternatif berhasil dihapus!';
}

// Ambil data alternatif dan kriteria
$alternatif = $conn->query("SELECT * FROM alternatif ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

// Ambil nilai yang sudah ada
$nilai_map = [];
$res = $conn->query("SELECT * FROM nilai");
if (!$res) {
    die("Query error (nilai): " . $conn->error);
}
while ($row = $res->fetch_assoc()) {
    $nilai_map[$row['id_alternatif']][$row['id_kriteria']] = $row['nilai'];
}

// Ambil data sub-kriteria untuk setiap kriteria
$subkriteria_map = [];
$res = $conn->query("SELECT * FROM sub_kriteria");
if (!$res) {
    die("Query error (sub_kriteria): " . $conn->error);
}
while ($row = $res->fetch_assoc()) {
    $subkriteria_map[$row['id_kriteria']][] = $row;
}

$success = $success ?? '';
if (isset($_POST['save_nilai'])) {
    foreach ($_POST['nilai'] as $id_alt => $nilai_kriteria) {
        foreach ($nilai_kriteria as $id_kriteria => $nilai) {
            $id_alt = intval($id_alt);
            $id_kriteria = intval($id_kriteria);
            $nilai = floatval($nilai);
            $cek = $conn->query("SELECT id FROM nilai WHERE id_alternatif=$id_alt AND id_kriteria=$id_kriteria");
            if ($cek->num_rows > 0) {
                $conn->query("UPDATE nilai SET nilai=$nilai WHERE id_alternatif=$id_alt AND id_kriteria=$id_kriteria");
            } else {
                $conn->query("INSERT INTO nilai (id_alternatif, id_kriteria, nilai) VALUES ($id_alt, $id_kriteria, $nilai)");
            }
        }
    }
    $success = 'Nilai alternatif berhasil disimpan!';
    // Refresh nilai_map
    $nilai_map = [];
    $res = $conn->query("SELECT * FROM nilai");
    if (!$res) {
        die("Query error (nilai refresh): " . $conn->error);
    }
    while ($row = $res->fetch_assoc()) {
        $nilai_map[$row['id_alternatif']][$row['id_kriteria']] = $row['nilai'];
    }
}

// Hitung statistik
$total_alternatif = count($alternatif);
$total_kriteria = count($kriteria);
$total_nilai = 0;
foreach ($nilai_map as $alt_nilai) {
    $total_nilai += count($alt_nilai);
}
$completion_rate = $total_alternatif > 0 ? round(($total_nilai / ($total_alternatif * $total_kriteria)) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Nilai Alternatif</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .main-content { background: #fff; border-radius: 20px; box-shadow: 0 10px 30px rgba(102,126,234,0.10); margin: 40px auto 0 auto; max-width: 1200px; padding: 40px 30px 30px 30px; }
        .page-title { color: #4caf50; font-weight: 700; margin-bottom: 30px; }
        .breadcrumb { background: none; padding: 0; margin-bottom: 30px; }
        .info-box { background: #e8f5e9; border-radius: 14px; padding: 20px 18px; margin-bottom: 30px; box-shadow: 0 2px 8px rgba(76,175,80,0.08); }
        .info-box h3 { color: #4caf50; font-weight: 700; margin-bottom: 10px; }
        .info-box p { color: #333; font-size: 1.05rem; }
        .stats-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 14px; padding: 20px; margin-bottom: 30px; color: white; }
        .stats-item { text-align: center; }
        .stats-number { font-size: 2rem; font-weight: 700; margin-bottom: 5px; }
        .stats-label { font-size: 0.9rem; opacity: 0.9; }
        .card { border-radius: 16px; box-shadow: 0 2px 8px rgba(102,126,234,0.08); }
        .card-header { border-radius: 16px 16px 0 0; }
        .table thead th { background: #f8f9fa; color: #333; font-weight: 700; }
        .table td, .table th { vertical-align: middle; }
        .btn { font-weight: 600; border-radius: 8px; }
        .btn-success { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); border: none; color: #fff; }
        .btn-success:hover { background: linear-gradient(135deg, #388e3c 0%, #689f38 100%); }
        .btn-outline-primary { border-color: #667eea; color: #667eea; }
        .btn-outline-primary:hover { background: #667eea; color: #fff; }
        .btn-danger { background: #e91e63; border: none; color: #fff; }
        .btn-danger:hover { background: #ad1457; color: #fff; }
        .form-select, .form-control { border-radius: 8px; border: 1px solid #e1e5e9; }
        .form-select:focus, .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25); }
        .badge { font-size: 0.85em; }
        .auto-badge { background: linear-gradient(135deg, #4caf50 0%, #8bc34a 100%); }
        .manual-badge { background: linear-gradient(135deg, #ff9800 0%, #ffc107 100%); }
        @media (max-width: 767px) { .main-content { padding: 18px 2vw; } .page-title { font-size: 1.2rem; } }
    </style>
</head>
<body>
<div class="main-content">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Nilai Alternatif</li>
        </ol>
    </nav>
    
    <h1 class="page-title"><i class="fas fa-table"></i> Input Nilai Alternatif</h1>
    
    <!-- Statistik -->
    <div class="stats-box">
        <div class="row">
            <div class="col-md-3">
                <div class="stats-item">
                    <div class="stats-number"><?= $total_alternatif ?></div>
                    <div class="stats-label">Total Alternatif</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-item">
                    <div class="stats-number"><?= $total_kriteria ?></div>
                    <div class="stats-label">Total Kriteria</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-item">
                    <div class="stats-number"><?= $total_nilai ?></div>
                    <div class="stats-label">Nilai Terisi</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-item">
                    <div class="stats-number"><?= $completion_rate ?>%</div>
                    <div class="stats-label">Kelengkapan Data</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="info-box">
        <h3><i class="fas fa-info-circle"></i> Sistem Nilai Otomatis</h3>
        <p>Sistem telah otomatis mengisi nilai kriteria berdasarkan data alternatif yang diinput. Anda dapat mengedit nilai secara manual jika diperlukan. Nilai 1-5 menunjukkan tingkat kepentingan (1=Terendah, 5=Tertinggi).</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="mb-3 d-flex flex-wrap gap-2">
        <form method="post" onsubmit="return confirm('Yakin ingin menghapus SEMUA nilai alternatif? Data tidak bisa dikembalikan!')">
            <button type="submit" name="delete_all_nilai" class="btn btn-danger"><i class="fas fa-trash"></i> Hapus Semua Nilai</button>
        </form>
    </div>
    
    <a href="admin_dashboard.php" class="btn btn-outline-primary mb-3"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    
    <form method="post">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-edit"></i> Input/Edit Nilai Alternatif</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 200px;">Alternatif</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th style="min-width: 150px;">
                                        <?= htmlspecialchars($k['nama']) ?>
                                        <br><small class="text-muted">Bobot: <?= $k['bobot'] ?></small>
                                    </th>
                                <?php endforeach; ?>
                                <th style="min-width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alternatif as $alt): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($alt['nama']) ?></strong>
                                        <br><small class="text-muted">
                                            <?= number_format($alt['harga'], 0, ',', '.') ?> | 
                                            <?= $alt['ram'] ?>GB | 
                                            <?= $alt['processor'] ?>GHz
                                        </small>
                                    </td>
                                    <?php foreach ($kriteria as $k): ?>
                                        <td>
                                            <?php 
                                            $current_nilai = isset($nilai_map[$alt['id']][$k['id']]) ? $nilai_map[$alt['id']][$k['id']] : '';
                                            $is_auto = false;
                                            
                                            // Cek apakah nilai otomatis berdasarkan data alternatif
                                            if ($k['nama'] == 'Harga') {
                                                $auto_nilai = 0;
                                                if ($alt['harga'] < 5000000) $auto_nilai = 5;
                                                elseif ($alt['harga'] < 7000000) $auto_nilai = 4;
                                                elseif ($alt['harga'] < 10000000) $auto_nilai = 3;
                                                elseif ($alt['harga'] < 15000000) $auto_nilai = 2;
                                                else $auto_nilai = 1;
                                                $is_auto = ($current_nilai == $auto_nilai);
                                            } elseif ($k['nama'] == 'RAM') {
                                                $auto_nilai = 0;
                                                if ($alt['ram'] <= 4) $auto_nilai = 1;
                                                elseif ($alt['ram'] <= 8) $auto_nilai = 2;
                                                elseif ($alt['ram'] <= 16) $auto_nilai = 3;
                                                elseif ($alt['ram'] <= 32) $auto_nilai = 4;
                                                else $auto_nilai = 5;
                                                $is_auto = ($current_nilai == $auto_nilai);
                                            } elseif ($k['nama'] == 'Processor') {
                                                $auto_nilai = 0;
                                                if ($alt['processor'] < 2) $auto_nilai = 1;
                                                elseif ($alt['processor'] < 3) $auto_nilai = 2;
                                                elseif ($alt['processor'] < 4) $auto_nilai = 3;
                                                elseif ($alt['processor'] < 5) $auto_nilai = 4;
                                                else $auto_nilai = 5;
                                                $is_auto = ($current_nilai == $auto_nilai);
                                            } elseif ($k['nama'] == 'Baterai') {
                                                $auto_nilai = 0;
                                                if ($alt['baterai'] < 3000) $auto_nilai = 1;
                                                elseif ($alt['baterai'] < 5000) $auto_nilai = 2;
                                                elseif ($alt['baterai'] < 7000) $auto_nilai = 3;
                                                elseif ($alt['baterai'] < 10000) $auto_nilai = 4;
                                                else $auto_nilai = 5;
                                                $is_auto = ($current_nilai == $auto_nilai);
                                            } elseif ($k['nama'] == 'Grafis') {
                                                $auto_nilai = 3; // Default
                                                $grafis = strtolower($alt['grafis']);
                                                if (strpos($grafis, 'integrated') !== false || strpos($grafis, 'intel') !== false) $auto_nilai = 1;
                                                elseif (strpos($grafis, 'mx') !== false) $auto_nilai = 2;
                                                elseif (strpos($grafis, 'gtx 1650') !== false || strpos($grafis, 'gtx 1660') !== false) $auto_nilai = 3;
                                                elseif (strpos($grafis, 'rtx 3060') !== false || strpos($grafis, 'rtx 3070') !== false) $auto_nilai = 4;
                                                elseif (strpos($grafis, 'rtx 3080') !== false || strpos($grafis, 'rtx 4080') !== false) $auto_nilai = 5;
                                                $is_auto = ($current_nilai == $auto_nilai);
                                            }
                                            ?>
                                            
                                            <?php if (!empty($subkriteria_map[$k['id']])): ?>
                                                <select name="nilai[<?= $alt['id'] ?>][<?= $k['id'] ?>]" class="form-select" required>
                                                    <option value="">- Pilih -</option>
                                                    <?php foreach ($subkriteria_map[$k['id']] as $sk): ?>
                                                        <option value="<?= $sk['nilai'] ?>" <?= ($current_nilai == $sk['nilai']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($sk['nama']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            <?php else: ?>
                                                <input type="number" step="0.01" min="1" max="5" name="nilai[<?= $alt['id'] ?>][<?= $k['id'] ?>]"
                                                    value="<?= $current_nilai ?>"
                                                    class="form-control" required>
                                            <?php endif; ?>
                                            
                                            <?php if ($current_nilai): ?>
                                                <div class="mt-1">
                                                    <?php if ($is_auto): ?>
                                                        <span class="badge auto-badge"><i class="fas fa-robot"></i> Otomatis</span>
                                                    <?php else: ?>
                                                        <span class="badge manual-badge"><i class="fas fa-edit"></i> Manual</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus semua nilai untuk alternatif ini?')">
                                            <input type="hidden" name="delete_nilai_alt" value="<?= $alt['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Hapus Nilai</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <button type="submit" name="save_nilai" class="btn btn-success btn-lg">
                <i class="fas fa-save"></i> Simpan Nilai Alternatif
            </button>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
