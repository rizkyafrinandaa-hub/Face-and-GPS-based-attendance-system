<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $descRaw  = isset($_POST['face_descriptor']) ? trim($_POST['face_descriptor']) : '';

    if ($nama==='' || $username==='' || $password==='') {
        die("<script>alert('Semua field wajib diisi');history.back();</script>");
    }

    // cek username unik
    $stmt = $conn->prepare("SELECT id FROM users WHERE username=? LIMIT 1");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        die("<script>alert('Username sudah dipakai.');history.back();</script>");
    }
    $stmt->close();

    // validasi descriptor wajah
    $face_descriptor = null;
    if ($descRaw!=='') {
        $decoded = json_decode($descRaw, true);
        if (is_array($decoded) && count($decoded)===128) {
            // pastikan semua elemen float
            $clean = [];
            for ($i=0;$i<128;$i++) {
                $clean[] = floatval($decoded[$i]);
            }
            $face_descriptor = json_encode($clean);
        }
    }

    if ($face_descriptor===null) {
        die("<script>alert('Data wajah tidak valid. Ambil ulang dengan kamera sampai 5 sampel lengkap.');history.back();</script>");
    }

    // simpan user baru
    $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role, face_descriptor) VALUES (?,?,?,?,?)");
    $role = 'user';
    $stmt->bind_param('sssss', $nama, $username, $password, $role, $face_descriptor);
    if ($stmt->execute()) {
        $stmt->close();
        echo "<script>alert('Registrasi berhasil. Silakan login.');window.location='index.php';</script>";
    } else {
        $stmt->close();
        echo "<script>alert('Registrasi gagal: ".$conn->error."');history.back();</script>";
    }
}
?>
