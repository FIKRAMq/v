<?php
session_start();
include 'config.php';

// Pastikan user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Proses import CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    // Validasi file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        header("Location: view_input_alternatif.php?message=Error upload file");
        exit;
    }
    
    $fileType = pathinfo($file['name'], PATHINFO_EXTENSION);
    if ($fileType !== 'csv') {
        header("Location: view_input_alternatif.php?message=File harus berformat CSV");
        exit;
    }
    
    // Buka file CSV
    $handle = fopen($file['tmp_name'], 'r');
    if ($handle === false) {
        header("Location: view_input_alternatif.php?message=Gagal membaca file");
        exit;
    }
    
    // Skip header row
    fgetcsv($handle);
    
    $success_count = 0;
    $error_count = 0;
    
    // Proses setiap baris
    while (($data = fgetcsv($handle)) !== false) {
        if (count($data) >= 2) {
            $nama_alternatif = $conn->real_escape_string(trim($data[1]));
            
            if (!empty($nama_alternatif)) {
                // Cek apakah alternatif sudah ada
                $check = $conn->query("SELECT id FROM alternatif WHERE nama = '$nama_alternatif'");
                
                if ($check->num_rows == 0) {
                    // Insert alternatif baru
                    $sql = "INSERT INTO alternatif (nama) VALUES ('$nama_alternatif')";
                    
                    if ($conn->query($sql)) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                } else {
                    $error_count++; // Alternatif sudah ada
                }
            }
        }
    }
    
    fclose($handle);
    
    $message = "Import selesai. $success_count alternatif berhasil ditambahkan, $error_count gagal.";
    header("Location: view_input_alternatif.php?message=" . urlencode($message));
    exit;
}

// Redirect jika bukan POST
header("Location: view_input_alternatif.php");
exit;
?>
