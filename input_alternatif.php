<?php
/**
 * Input Alternatif Laptop
 * Halaman untuk mengelola data alternatif laptop dalam sistem SPK ELECTRE
 */

// Start session and check admin login
session_start();
require_once 'config.php';

// Redirect to login if not authenticated as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Initialize variables
$import_export_enabled = false;
$import_message = '';

// Check if SimpleXLSX library is available
$simpleXLSXPath = __DIR__ . '/lib/simplexlsx/src/Shuchkin/SimpleXLSX.php';
$simpleXLSXGenPath = __DIR__ . '/lib/simplexlsx/src/Shuchkin/SimpleXLSXGen.php';

if (file_exists($simpleXLSXPath) && file_exists($simpleXLSXGenPath)) {
    require_once $simpleXLSXPath;
    require_once $simpleXLSXGenPath;
    $import_export_enabled = true;
} else {
    $import_message = 'Peringatan: Fitur import/export Excel dinonaktifkan. File library SimpleXLSX tidak ditemukan.';
}

// --- HANDLE IMPORT EXCEL ---
if (isset($_POST['import_excel']) && $import_export_enabled) {
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === 0) {
        $xlsx = \Shuchkin\SimpleXLSX::parse($_FILES['excel_file']['tmp_name']);
        if (!$xlsx) {
            $import_message = "Gagal membaca file Excel.";
        } else {
            $rows = $xlsx->rows();
            $count = 0;
            $conn->begin_transaction();
            try {
                foreach ($rows as $i => $row) {
                    if ($i === 0) continue; // skip header
                    $nama_produk = $row[0] ?? '';
                    $jumlah_core = $row[1] ?? '';
                    $base_clock = $row[2] ?? '';
                    $max_turbo = $row[3] ?? '';
                    $tipe_gpu = $row[4] ?? '';
                    $memori_gpu = $row[5] ?? '';
                    $ukuran_ram = floatval(preg_replace('/[^0-9]/', '', $row[6] ?? '0'));
                    $tipe_ram = $row[7] ?? '';
                    $penyimpanan = $row[8] ?? '';
                    $ukuran_layar = floatval($row[9] ?? 0);
                    $resolusi_layar = $row[10] ?? '';
                    $jenis_layar = $row[11] ?? '';
                    $baterai = $row[12] ?? '';
                    $harga_raw = $row[13] ?? 0;
                    $harga = floatval(preg_replace('/[^0-9]/', '', $harga_raw));

                    if ($nama_produk) {
                        // Insert alternatif
                        $stmt = $conn->prepare("INSERT INTO alternatif (nama_produk, jumlah_core, base_clock, max_turbo, tipe_gpu, memori_gpu, ukuran_ram, tipe_ram, penyimpanan, ukuran_layar, resolusi_layar, jenis_layar, baterai, harga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssssdssdsssd", $nama_produk, $jumlah_core, $base_clock, $max_turbo, $tipe_gpu, $memori_gpu, $ukuran_ram, $tipe_ram, $penyimpanan, $ukuran_layar, $resolusi_layar, $jenis_layar, $baterai, $harga);
                        $stmt->execute();
                        
                        $count++;
                    }
                }
                $conn->commit();
                $import_message = "Import berhasil! $count data alternatif telah ditambahkan.";
            } catch (Exception $e) {
                $conn->rollback();
                $import_message = "Gagal import: " . $e->getMessage();
            }
        }
    } else {
        $import_message = "Silakan pilih file Excel (.xlsx) yang valid.";
    }
}

// --- HANDLE MANUAL INPUT ---
if (isset($_POST['add_manual'])) {
    $nama_produk = $_POST['nama_produk'] ?? '';
    $jumlah_core = $_POST['jumlah_core'] ?? '';
    $base_clock = $_POST['base_clock'] ?? '';
    $max_turbo = $_POST['max_turbo'] ?? '';
    $tipe_gpu = $_POST['tipe_gpu'] ?? '';
    $memori_gpu = $_POST['memori_gpu'] ?? '';
    $ukuran_ram = floatval($_POST['ukuran_ram'] ?? 0);
    $tipe_ram = $_POST['tipe_ram'] ?? '';
    $penyimpanan = $_POST['penyimpanan'] ?? '';
    $ukuran_layar = floatval($_POST['ukuran_layar'] ?? 0);
    $resolusi_layar = $_POST['resolusi_layar'] ?? '';
    $jenis_layar = $_POST['jenis_layar'] ?? '';
    $baterai = $_POST['baterai'] ?? '';
    $harga = floatval($_POST['harga'] ?? 0);

    if ($nama_produk) {
        $stmt = $conn->prepare("INSERT INTO alternatif (nama_produk, jumlah_core, base_clock, max_turbo, tipe_gpu, memori_gpu, ukuran_ram, tipe_ram, penyimpanan, ukuran_layar, resolusi_layar, jenis_layar, baterai, harga) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssdssdsssd", $nama_produk, $jumlah_core, $base_clock, $max_turbo, $tipe_gpu, $memori_gpu, $ukuran_ram, $tipe_ram, $penyimpanan, $ukuran_layar, $resolusi_layar, $jenis_layar, $baterai, $harga);
        $stmt->execute();
        
        $import_message = "Data alternatif berhasil ditambahkan!";
    } else {
        $import_message = "Nama produk harus diisi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Alternatif - SPK ELECTRE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-content {
            padding: 2rem;
            min-height: 100vh;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="container">
            <h2 class="fw-bold text-dark">Input Alternatif Laptop</h2>

            <!-- Alert Messages -->
            <?php if ($import_message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <?= htmlspecialchars($import_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Form for Importing Excel -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Import Data Excel</h5>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="excel_file" class="form-label">Pilih File Excel (.xlsx)</label>
                            <input type="file" name="excel_file" id="excel_file" accept=".xlsx" class="form-control" required>
                        </div>
                        <button type="submit" name="import_excel" class="btn btn-success">
                            <i class="fas fa-file-import me-2"></i>Import
                        </button>
                    </form>
                </div>
            </div>

            <!-- Form for Manual Input -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Tambah Data Manual</h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label for="nama_produk" class="form-label">Nama Produk</label>
                            <input type="text" name="nama_produk" id="nama_produk" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="jumlah_core" class="form-label">Jumlah Core</label>
                            <input type="text" name="jumlah_core" id="jumlah_core" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="base_clock" class="form-label">Base Clock (GHz)</label>
                            <input type="text" name="base_clock" id="base_clock" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="max_turbo" class="form-label">Max Turbo (GHz)</label>
                            <input type="text" name="max_turbo" id="max_turbo" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="tipe_gpu" class="form-label">Tipe GPU</label>
                            <input type="text" name="tipe_gpu" id="tipe_gpu" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="memori_gpu" class="form-label">Memori GPU</label>
                            <input type="text" name="memori_gpu" id="memori_gpu" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="ukuran_ram" class="form-label">Ukuran RAM (GB)</label>
                            <input type="number" step="0.01" name="ukuran_ram" id="ukuran_ram" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="tipe_ram" class="form-label">Tipe RAM</label>
                            <input type="text" name="tipe_ram" id="tipe_ram" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="penyimpanan" class="form-label">Penyimpanan</label>
                            <input type="text" name="penyimpanan" id="penyimpanan" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="ukuran_layar" class="form-label">Ukuran Layar (inci)</label>
                            <input type="number" step="0.01" name="ukuran_layar" id="ukuran_layar" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="resolusi_layar" class="form-label">Resolusi Layar</label>
                            <input type="text" name="resolusi_layar" id="resolusi_layar" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="jenis_layar" class="form-label">Jenis Layar</label>
                            <input type="text" name="jenis_layar" id="jenis_layar" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="baterai" class="form-label">Baterai (mAH)</label>
                            <input type="text" name="baterai" id="baterai" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="harga" class="form-label">Harga (RP)</label>
                            <input type="number" name="harga" id="harga" class="form-control">
                        </div>
                        <button type="submit" name="add_manual" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Tambah Manual
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
