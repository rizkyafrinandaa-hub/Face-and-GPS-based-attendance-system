<?php
// === db.php (PHP 5 compatible) ===
date_default_timezone_set('Asia/Jakarta');

// Enable debugging for HTTP 500 errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$host = 'localhost';
$db = 'face_login_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    error_log("Koneksi gagal: " . $conn->connect_error);
    die('Koneksi gagal: ' . $conn->connect_error);
}

// ====== Konfigurasi Lokasi Kantor (sesuaikan) ======
$OFFICE_LAT = 0.457756; // MAN 3 Pekanbaru
$OFFICE_LNG = 101.361444; // MAN 3 Pekanbaru
$ALLOWED_RADIUS_M = 200;  // meter radius valid

// ====== Check if attendance table exists ======
$tableExists = $conn->query("SHOW TABLES LIKE 'attendance'")->num_rows > 0;
if (!$tableExists) {
    error_log("Tabel attendance tidak ditemukan.");
    die('Tabel attendance tidak ditemukan.');
}

// ====== Migrasi ringan: tambah kolom tanda fake GPS jika belum ada ======
$colExists = false;
if ($res = $conn->query("SHOW COLUMNS FROM attendance LIKE 'fake_gps'")) {
    if ($res->num_rows > 0) { $colExists = true; }
    $res->free();
}

// ====== Migrasi ringan: tambah kolom IP address jika belum ada ======
$ipColExists = false;
if ($res = $conn->query("SHOW COLUMNS FROM attendance LIKE 'ip_address'")) {
    if ($res->num_rows > 0) { $ipColExists = true; }
    $res->free();
}

// ====== Migrasi ringan: tambah kolom is_joki jika belum ada ======
$jokiColExists = false;
if ($res = $conn->query("SHOW COLUMNS FROM attendance LIKE 'is_joki'")) {
    if ($res->num_rows > 0) { $jokiColExists = true; }
    $res->free();
}

// ====== Jalankan migrasi dalam transaksi ======
$conn->begin_transaction();
try {
    if (!$colExists) {
        if (!$conn->query("ALTER TABLE attendance ADD COLUMN fake_gps TINYINT(1) NOT NULL DEFAULT 0")) {
            throw new Exception("Gagal menambahkan kolom fake_gps: " . $conn->error);
        }
    }
    if (!$ipColExists) {
        if (!$conn->query("ALTER TABLE attendance ADD COLUMN ip_address VARCHAR(45) NULL")) {
            throw new Exception("Gagal menambahkan kolom ip_address: " . $conn->error);
        }
    }
    if (!$jokiColExists) {
        if (!$conn->query("ALTER TABLE attendance ADD COLUMN is_joki TINYINT(1) NOT NULL DEFAULT 0")) {
            throw new Exception("Gagal menambahkan kolom is_joki: " . $conn->error);
        }
    }
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    error_log("Migrasi gagal: " . $e->getMessage());
    die("Migrasi gagal: " . $e->getMessage());
}

// Helper Haversine (KM)
if (!function_exists('haversine_km')) {
    function haversine_km($lat1, $lon1, $lat2, $lon2) {
        $R = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $R * $c;
    }
}
?>