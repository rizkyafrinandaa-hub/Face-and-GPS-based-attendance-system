<?php
// === absen.php (PHP 5 compatible) ===
date_default_timezone_set('Asia/Jakarta');
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: index.php');
    exit;
}
$user_id = intval($_SESSION['user_id']);
$ip_addr = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

// Ambil data POST
$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$lat = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
$lng = isset($_POST['lng']) ? floatval($_POST['lng']) : null;
$acc = isset($_POST['accuracy']) ? floatval($_POST['accuracy']) : null;

if ($type !== 'masuk' && $type !== 'keluar') {
    header('Location: dashboard.php?error=Tipe absen tidak valid');
    exit;
}

if ($lat === null || $lng === null) {
    header('Location: dashboard.php?error=Koordinat GPS tidak valid');
    exit;
}

// Konfigurasi titik kantor & radius (meter)
$OFFICE_LAT = 0.457756; // MAN 3 Pekanbaru
$OFFICE_LNG = 101.361444; // MAN 3 Pekanbaru
$ALLOWED_RADIUS_M = 200;   // Max jarak dari kantor agar dianggap valid (fake gps jika di luar)

// Batas waktu absen
$now = time(); // epoch
$today = date('Y-m-d', $now);
$absen_time = date('H:i:s', $now); // Format for TIME column
$h = intval(date('H', $now));
$i = intval(date('i', $now));

function within_masuk_window($h, $i) {
    // 06:00 - 16:00 inclusive
    $mins = $h * 60 + $i;
    return ($mins >= 6 * 60) && ($mins <= 16 * 60);
}

function within_keluar_window($h, $i) {
    // 16:01 - 05:59 (melewati tengah malam)
    $mins = $h * 60 + $i;
    return ($mins >= 16 * 60 + 1) || ($mins <= 5 * 60 + 59);
}

// Cek absen masuk/keluar yang sudah ada
$alreadyIn = false;
$alreadyOut = false;
$stmt = $conn->prepare("SELECT id FROM attendance WHERE user_id = ? AND absen_date = ? AND type = 'masuk' LIMIT 1");
if ($stmt) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $stmt->store_result();
    $alreadyIn = $stmt->num_rows > 0;
    $stmt->free_result();
    $stmt->close();
} else {
    error_log("Prepare failed for check masuk: " . $conn->error);
    header('Location: dashboard.php?error=Gagal memeriksa absen masuk');
    exit;
}

$stmt = $conn->prepare("SELECT id FROM attendance WHERE user_id = ? AND absen_date = ? AND type = 'keluar' LIMIT 1");
if ($stmt) {
    $stmt->bind_param('is', $user_id, $today);
    $stmt->execute();
    $stmt->store_result();
    $alreadyOut = $stmt->num_rows > 0;
    $stmt->free_result();
    $stmt->close();
} else {
    error_log("Prepare failed for check keluar: " . $conn->error);
    header('Location: dashboard.php?error=Gagal memeriksa absen keluar');
    exit;
}

// Validasi window waktu
if ($type === 'masuk') {
    if (!within_masuk_window($h, $i)) {
        header('Location: dashboard.php?error=Absen masuk hanya 06:00-16:00 WIB');
        exit;
    }
    if ($alreadyIn) {
        header('Location: dashboard.php?error=Absen masuk sudah dilakukan hari ini');
        exit;
    }
} else {
    if (!within_keluar_window($h, $i)) {
        header('Location: dashboard.php?error=Absen keluar hanya 16:01-05:59 WIB');
        exit;
    }
    if (!$alreadyIn) {
        header('Location: dashboard.php?error=Absen keluar hanya jika sudah absen masuk');
        exit;
    }
    if ($alreadyOut) {
        header('Location: dashboard.php?error=Absen keluar sudah dilakukan hari ini');
        exit;
    }
}

// Hitung jarak ke kantor untuk deteksi fake gps
$distance_km = haversine_km($OFFICE_LAT, $OFFICE_LNG, $lat, $lng);
$distance_m = $distance_km * 1000.0;

// Heuristik fake GPS: di luar radius atau akurasi buruk
$isFakeGPS = ($distance_m > $ALLOWED_RADIUS_M || $acc > 50) ? 1 : 0;

// Cek joki absen (IP address duplikat untuk absen masuk)
$isJoki = 0;
if ($type === 'masuk') {
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) as count FROM attendance WHERE ip_address = ? AND absen_date = ? AND type = 'masuk'");
    if ($stmt) {
        $stmt->bind_param('ss', $ip_addr, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $ip_count = $row['count'];
        $stmt->close();
        if ($ip_count > 1) {
            // Tandai sebagai joki absen
            $isJoki = 1;
        }
    } else {
        error_log("Prepare failed for joki check: " . $conn->error);
        header('Location: dashboard.php?error=Gagal memeriksa IP address');
        exit;
    }
}

// Simpan absen
$stmt = $conn->prepare("INSERT INTO attendance (user_id, absen_date, absen_time, type, latitude, longitude, ip_address, is_joki, fake_gps) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
if ($stmt) {
    $stmt->bind_param('isssddsis', $user_id, $today, $absen_time, $type, $lat, $lng, $ip_addr, $isJoki, $isFakeGPS);
    if ($stmt->execute()) {
        $msg = 'Absen ' . $type . ' berhasil';
        if ($isFakeGPS) {
            $msg .= ' (fake gps)';
        }
        if ($isJoki) {
            $msg .= ' (joki absen terdeteksi)';
        }
        header('Location: dashboard.php?success=' . urlencode($msg));
        exit;
    } else {
        error_log("Insert failed: " . $stmt->error);
        header('Location: dashboard.php?error=Gagal menyimpan absen: ' . urlencode($stmt->error));
        exit;
    }
} else {
    error_log("Prepare failed for insert: " . $conn->error);
    header('Location: dashboard.php?error=Gagal menyiapkan query');
    exit;
}

$conn->close();
?>