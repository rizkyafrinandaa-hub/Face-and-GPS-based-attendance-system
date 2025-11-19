<?php
date_default_timezone_set('Asia/Jakarta'); // Set timezone to WIB
session_start();
include 'db.php'; // Ensure this file establishes a valid MySQLi connection

// Redirect to login if user is not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Retrieve session data
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0; // Sanitize user_id
$user_nama = isset($_SESSION['nama']) ? htmlspecialchars($_SESSION['nama']) : ''; // Sanitize user name

// Handle success or error messages from absen.php
$success_message = isset($_GET['success']) ? urldecode($_GET['success']) : '';
$error_message = isset($_GET['error']) ? urldecode($_GET['error']) : '';

// Admin: Filter for attendance and joki history
$filter_date = isset($_POST['filter_date']) ? $_POST['filter_date'] : date('Y-m-d');
$search_query = '';
if (isset($_POST['search_attendance']) && !empty($_POST['search_query'])) {
    $search_query = mysqli_real_escape_string($conn, $_POST['search_query']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#007bff">
    <title>Dashboard Absensi</title>
    <link rel="icon" href="icon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="manifest" href="manifest.json">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.20/jspdf.plugin.autotable.min.js"></script>
    <style>
        body {
            min-height: 100vh;
            background: #0b2a4a;
            background: radial-gradient(900px 480px at 10% 10%, #1a73e8 0%, #0b2a4a 50%, #071a2b 100%);
            color: #e9eef6;
            font-family: Arial, sans-serif;
        }
        .auth-card {
            background: rgba(255, 255, 255, .08);
            border: 1px solid rgba(255, 255, 255, .2);
            border-radius: 16px;
            padding: 24px 22px;
            margin-top: 40px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        .form-control {
            border-radius: 12px;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #e9eef6;
        }
        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.2);
            border-color: #1a73e8;
            box-shadow: none;
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        .btn-soft {
            border-radius: 999px;
            background-color: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #e9eef6;
            transition: all 0.3s ease;
        }
        .btn-soft:hover, .btn-soft:focus {
            background-color: rgba(255, 255, 255, 0.25);
            color: #e9eef6;
            border-color: rgba(255, 255, 255, 0.5);
        }
        .btn-primary, .btn-success, .btn-warning, .btn-danger, .btn-info {
            border-radius: 999px;
            transition: all 0.3s ease;
        }
        .btn-primary { background-color: #1a73e8; border-color: #1a73e8; }
        .btn-primary:hover { background-color: #155cb8; border-color: #155cb8; }
        .btn-success { background-color: #28a745; border-color: #28a745; }
        .btn-success:hover { background-color: #218838; border-color: #218838; }
        .btn-warning { background-color: #ffc107; border-color: #ffc107; color: #333; }
        .btn-warning:hover { background-color: #e0a800; border-color: #e0a800; color: #333; }
        .btn-danger { background-color: #dc3545; border-color: #dc3545; }
        .btn-danger:hover { background-color: #c82333; border-color: #c82333; }
        .btn-info { background-color: #17a2b8; border-color: #17a2b8; }
        .btn-info:hover { background-color: #138496; border-color: #138496; }
        #map {
            height: 300px;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
        }
        .submenu, .user-submenu {
            display: none;
            margin-top: 20px;
        }
        .submenu.active, .user-submenu.active {
            display: block;
        }
        .success-message, .error-message {
            animation: fadeInOut 3s ease-in-out forwards;
            margin-top: 15px;
            border-radius: 8px;
        }
        @keyframes fadeInOut {
            0% { opacity: 0; transform: translateY(-10px); }
            10% { opacity: 1; transform: translateY(0); }
            90% { opacity: 1; transform: translateY(0); }
            100% { opacity: 0; transform: translateY(-10px); }
        }
        @media (max-width: 600px) {
            #map { height: 250px; }
            table { font-size: 0.75rem; }
        }
        .table { color: #e9eef6; }
        .table-striped tbody tr:nth-child(odd) { background-color: rgba(255, 255, 255, 0.05); }
        .table-striped tbody tr:nth-child(even) { background-color: rgba(0, 0, 0, 0.05); }
        .table-striped tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.15);
            transition: background-color 0.3s ease;
        }
        .table-striped th {
            background-color: rgba(255, 255, 255, 0.1);
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #e9eef6;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        .table-striped td, .table-striped th {
            padding: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .user-link {
            cursor: pointer;
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
            background-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 8px;
            color: #e9eef6;
        }
        .user-link:hover {
Daemon:            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        .user-link.active {
            background-color: rgba(255, 255, 255, 0.3);
        }
        .search-container {
            position: relative;
        }
        .search-container input { padding-left: 2.5rem; }
        .search-container .input-group-addon {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            color: #e9eef6;
            background: transparent;
            border: none;
            padding-left: 10px;
        }
        .card-header {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 15px;
        }
        .card-title {
            margin: 0;
            font-size: 1.5em;
            color: #e9eef6;
        }
        .small-note { color: #c9d7e7; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/jquery@1.12.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
    <script>
        var map, marker, userLat, userLon;
        function initMap(lat, lon) {
            map = L.map('map').setView([lat || 0.457756, lon || 101.361444], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            marker = L.marker([lat || 0.457756, lon || 101.361444]).addTo(map)
                .bindPopup('Lokasi Anda').openPopup();
            userLat = lat;
            userLon = lon;

            var targetLat = 0.457756;
            var targetLon = 101.361444;
            L.marker([targetLat, targetLon]).addTo(map)
                .bindPopup('MAN 3 Pekanbaru');
            L.circle([targetLat, targetLon], {
                color: 'blue',
                fillColor: '#30f',
                fillOpacity: 0.2,
                radius: 200
            }).addTo(map);

            if (lat && lon) {
                var distance = calculateDistance(lat, lon, targetLat, targetLon);
                document.getElementById('location-info').innerText = 
                    'Koordinat Anda: ' + lat.toFixed(6) + ', ' + lon.toFixed(6) + 
                    ' | Jarak ke MAN 3: ' + (distance * 1000).toFixed(2) + ' meter';
            } else {
                document.getElementById('location-info').innerText = 
                    'Lokasi default: MAN 3 Pekanbaru (0.457756, 101.361444)';
            }
        }

        function getLocation(type) {
            var now = new Date();
            var hours = now.getHours();
            var minutes = now.getMinutes();
            var time = hours * 100 + minutes;

            if (type === 'masuk' && (time < 600 || time > 1600)) {
                alert('Absen masuk hanya bisa dilakukan antara 06:00 - 16:00 WIB!');
                return;
            }
            if (type === 'keluar' && (time >= 600 && time <= 1600)) {
                alert('Absen keluar hanya bisa dilakukan antara 16:01 - 05:59 WIB!');
                return;
            }

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    var lat = position.coords.latitude;
                    var lon = position.coords.longitude;
                    var accuracy = position.coords.accuracy;
                    console.log("Koordinat Anda: " + lat + ", " + lon + ", Akurasi: " + accuracy);
                    var targetLat = 0.457756;
                    var targetLon = 101.361444;
                    var distance = calculateDistance(lat, lon, targetLat, targetLon);
                    console.log("Jarak: " + distance + " km");

                    if (map) {
                        map.setView([lat, lon], 15);
                        marker.setLatLng([lat, lon]);
                    } else {
                        initMap(lat, lon);
                    }
                    userLat = lat;
                    userLon = lon;

                    document.getElementById('location-info').innerText = 
                        'Koordinat Anda: ' + lat.toFixed(6) + ', ' + lon.toFixed(6) + 
                        ' | Jarak ke MAN 3: ' + (distance * 1000).toFixed(2) + ' meter';

                    if (distance <= 0.2 && accuracy <= 50) {
                        document.getElementById('latitude').value = lat;
                        document.getElementById('longitude').value = lon;
                        document.getElementById('accuracy').value = accuracy;
                        document.getElementById('type').value = type;
                        document.getElementById('absenForm').submit();
                    } else {
                        alert('Absen gagal! Anda berada di luar radius 200 meter dari MAN 3 Pekanbaru atau akurasi GPS buruk. Jarak: ' + (distance * 1000).toFixed(2) + ' meter, Akurasi: ' + accuracy.toFixed(2) + ' meter');
                    }
                }, function(error) {
                    alert('Gagal mendapatkan lokasi: ' + error.message);
                    document.getElementById('location-info').innerText = 
                        'Gagal mendapatkan lokasi: ' + error.message;
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            } else {
                alert('Browser tidak mendukung Geolocation');
                document.getElementById('location-info').innerText = 
                    'Browser tidak mendukung Geolocation';
            }
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            var R = 6371;
            var dLat = (lat2 - lat1) * Math.PI / 180;
            var dLon = (lon2 - lon1) * Math.PI / 180;
            var a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                    Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                    Math.sin(dLon/2) * Math.sin(dLon/2);
            var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        window.onload = function() {
            <?php if ($role == 'user') { ?>
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(position) {
                        initMap(position.coords.latitude, position.coords.longitude);
                    }, function(error) {
                        console.log('Gagal inisialisasi peta: ' + error.message);
                        initMap();
                        document.getElementById('location-info').innerText = 
                            'Gagal mendapatkan lokasi: ' + error.message + 
                            ' | Menampilkan lokasi default MAN 3 Pekanbaru';
                    }, {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    });
                } else {
                    initMap();
                }
            <?php } ?>
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('service-worker.js')
                    .then(function(reg) {
                        console.log('Service Worker terdaftar', reg);
                    })
                    .catch(function(err) {
                        console.log('Gagal mendaftar Service Worker', err);
                    });
            }
        };
    </script>
</head>
<body>
    <div class="container" style="max-width: 1200px; padding: 20px;">
        <div class="auth-card">
            <div class="clearfix">
                <h2 class="pull-left card-title" style="margin-top:0;">Dashboard - <?php echo $user_nama; ?></h2>
                <a href="logout.php" class="btn btn-danger btn-soft pull-right">Logout</a>
            </div>
        </div>

        <?php if ($success_message) { ?>
            <div class="success-message alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php } ?>
        <?php if ($error_message) { ?>
            <div class="error-message alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php } ?>

        <?php if ($role == 'admin') { ?>
            <div class="auth-card" style="margin-top:20px;">
                <div class="btn-group btn-group-justified" role="group">
                    <div class="btn-group" role="group">
                        <button type="button" onclick="toggleSubmenu('users')" class="btn btn-primary btn-soft">Kelola Pengguna</button>
                    </div>
                    <div class="btn-group" role="group">
                        <button type="button" onclick="toggleSubmenu('attendance')" class="btn btn-primary btn-soft">Daftar Absensi</button>
                    </div>
                    <div class="btn-group" role="group">
                        <button type="button" onclick="toggleSubmenu('joki_history')" class="btn btn-primary btn-soft">Riwayat Joki</button>
                    </div>
                    <div class="btn-group" role="group">
                        <a href="export_joki_pdf.php" class="btn btn-warning btn-soft">Laporan Joki Absen (PDF)</a>
                    </div>
                    <div class="btn-group" role="group">
                        <a href="export_joki_excel.php" class="btn btn-warning btn-soft">Laporan Joki Absen (Excel)</a>
                    </div>
                </div>
            </div>

            <div id="users-submenu" class="submenu auth-card">
                <div class="card-header"><h3 class="card-title">Kelola Pengguna</h3></div>
                <form method="post" action="manage_user.php" class="form-horizontal">
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Nama</label>
                        <div class="col-sm-10">
                            <input type="text" name="nama" class="form-control" placeholder="Nama Lengkap" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Username</label>
                        <div class="col-sm-10">
                            <input type="text" name="username" class="form-control" placeholder="Username" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Password</label>
                        <div class="col-sm-10">
                            <input type="password" name="password" class="form-control" placeholder="Password" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Role</label>
                        <div class="col-sm-10">
                            <select name="role" class="form-control">
                                <option value="user">User</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-10 col-sm-offset-2">
                            <input type="submit" name="add_user" value="Tambah Pengguna" class="btn btn-success btn-soft btn-block">
                        </div>
                    </div>
                </form>

                <h4 class="card-title" style="margin-top:30px;">Daftar Pengguna</h4>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT id, nama, username, role FROM users";
                            $result = $conn->query($query);
                            if (!$result) {
                                error_log("Query users gagal: " . $conn->error);
                                die("Query users gagal: " . $conn->error);
                            }
                            while ($row = $result->fetch_assoc()) {
                                $id = isset($row['id']) ? $row['id'] : '';
                                $nama = isset($row['nama']) ? $row['nama'] : '';
                                $username = isset($row['username']) ? $row['username'] : '';
                                $role = isset($row['role']) ? $row['role'] : '';
                                echo "<tr>
                                    <td>" . htmlspecialchars($id) . "</td>
                                    <td>" . htmlspecialchars($nama) . "</td>
                                    <td>" . htmlspecialchars($username) . "</td>
                                    <td>" . htmlspecialchars($role) . "</td>
                                    <td>
                                        <a href='manage_user.php?edit_id=" . htmlspecialchars($id) . "' class='btn btn-sm btn-info btn-soft'>Edit</a>
                                        <a href='manage_user.php?delete_id=" . htmlspecialchars($id) . "' onclick='return confirm(\"Hapus pengguna?\")' class='btn btn-sm btn-danger btn-soft'>Hapus</a>
                                    </td>
                                </tr>";
                            }
                            $result->free();
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="attendance-submenu" class="submenu auth-card">
                <div class="card-header"><h3 class="card-title">Daftar Absensi per Pengguna</h3></div>
                <form method="post" action="" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group search-container" style="margin-right:10px;">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>
                        <input type="text" name="search_query" placeholder="Cari username" value="<?php echo htmlspecialchars($search_query); ?>" class="form-control">
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="filter_date_attendance" class="small-note" style="margin-right:5px;">Tanggal:</label>
                        <input type="date" name="filter_date" id="filter_date_attendance" value="<?php echo htmlspecialchars($filter_date); ?>" class="form-control">
                    </div>
                    <button type="submit" name="search_attendance" class="btn btn-primary btn-soft">Cari</button>
                    <button type="button" onclick="document.getElementById('filter_date_attendance').value='<?php echo date('Y-m-d'); ?>'; this.form.submit();" class="btn btn-info btn-soft">Hari Ini</button>
                </form>
                <?php
                $query = "SELECT DISTINCT u.id, u.username FROM users u JOIN attendance a ON u.id = a.user_id";
                $conditions = array();
                if ($search_query) {
                    $conditions[] = "u.username LIKE '%$search_query%'";
                }
                if ($filter_date) {
                    $conditions[] = "a.absen_date = '$filter_date'";
                }
                if (count($conditions) > 0) {
                    $query .= " WHERE " . implode(' AND ', $conditions);
                }
                $query .= " ORDER BY u.username";
                $result = $conn->query($query);
                if (!$result) {
                    error_log("Query users-attendance gagal: " . $conn->error);
                    die("Query users-attendance gagal: " . $conn->error);
                }
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $user_id_safe = isset($row['id']) ? htmlspecialchars($row['id']) : '';
                        $username_safe = isset($row['username']) ? htmlspecialchars($row['username']) : '';
                        echo "<div class='user-link' onclick='toggleUserSubmenu(\"user-$user_id_safe\")'>$username_safe</div>";
                        echo "<div id='user-$user_id_safe-submenu' class='user-submenu' style='margin-top:10px;'>
                            <div class='table-responsive'>
                                <table id='absensi-table-$user_id_safe' class='table table-striped table-bordered'>
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Waktu</th>
                                            <th>Tipe</th>
                                            <th>Latitude</th>
                                            <th>Longitude</th>
                                            <th>Fake GPS</th>
                                            <th>Joki Absen</th>
                                        </tr>
                                    </thead>
                                    <tbody>";
                        $user_query = "SELECT * FROM attendance WHERE user_id = " . intval($row['id']) . " AND absen_date = '$filter_date' ORDER BY absen_time DESC";
                        $user_result = $conn->query($user_query);
                        if (!$user_result) {
                            error_log("Query attendance user gagal: " . $conn->error);
                            die("Query attendance user gagal: " . $conn->error);
                        }
                        if ($user_result->num_rows > 0) {
                            while ($user_row = $user_result->fetch_assoc()) {
                                $fake_gps = isset($user_row['fake_gps']) && $user_row['fake_gps'] ? 'Ya' : 'Tidak';
                                $is_joki = isset($user_row['is_joki']) && $user_row['is_joki'] ? 'Ya' : 'Tidak';
                                $absen_date = isset($user_row['absen_date']) ? $user_row['absen_date'] : '';
                                $absen_time = isset($user_row['absen_time']) ? $user_row['absen_time'] : '';
                                $type = isset($user_row['type']) ? $user_row['type'] : '';
                                $latitude = isset($user_row['latitude']) ? (string)$user_row['latitude'] : '';
                                $longitude = isset($user_row['longitude']) ? (string)$user_row['longitude'] : '';
                                echo "<tr>
                                    <td>" . htmlspecialchars($absen_date) . "</td>
                                    <td>" . htmlspecialchars($absen_time) . "</td>
                                    <td>" . htmlspecialchars($type) . "</td>
                                    <td>" . htmlspecialchars($latitude) . "</td>
                                    <td>" . htmlspecialchars($longitude) . "</td>
                                    <td>" . htmlspecialchars($fake_gps) . "</td>
                                    <td>" . htmlspecialchars($is_joki) . "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center'>Tidak ada data absensi untuk tanggal ini.</td></tr>";
                        }
                        $user_result->free();
                        echo "</tbody></table>
                            </div>
                            <button onclick='generatePDF(\"$user_id_safe\", \"$username_safe\", \"" . htmlspecialchars($filter_date) . "\")' class='btn btn-primary btn-soft mt-2'>Cetak PDF</button>
                        </div>";
                    }
                } else {
                    echo "<p class='small-note text-center'>Tidak ada pengguna dengan absensi yang cocok dengan kriteria pencarian atau tanggal.</p>";
                }
                $result->free();
                ?>
            </div>

            <div id="joki_history-submenu" class="submenu auth-card">
                <div class="card-header"><h3 class="card-title">Riwayat Joki Absen</h3></div>
                <form method="post" action="" class="form-inline" style="margin-bottom:15px;">
                    <div class="form-group search-container" style="margin-right:10px;">
                        <span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>
                        <input type="text" name="search_query_joki" placeholder="Cari username" value="<?php echo isset($_POST['search_query_joki']) ? htmlspecialchars($_POST['search_query_joki']) : ''; ?>" class="form-control">
                    </div>
                    <div class="form-group" style="margin-right:10px;">
                        <label for="filter_date_joki" class="small-note" style="margin-right:5px;">Tanggal:</label>
                        <input type="date" name="filter_date_joki" id="filter_date_joki" value="<?php echo isset($_POST['filter_date_joki']) ? htmlspecialchars($_POST['filter_date_joki']) : date('Y-m-d'); ?>" class="form-control">
                    </div>
                    <button type="submit" name="search_joki_history" class="btn btn-primary btn-soft">Cari</button>
                    <button type="button" onclick="document.getElementById('filter_date_joki').value='<?php echo date('Y-m-d'); ?>'; this.form.submit();" class="btn btn-info btn-soft">Hari Ini</button>
                </form>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID Absen</th>
                                <th>Username</th>
                                <th>Tanggal</th>
                                <th>Waktu</th>
                                <th>Tipe</th>
                                <th>Latitude</th>
                                <th>Longitude</th>
                                <th>Fake GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $joki_query = "SELECT a.*, u.username FROM attendance a JOIN users u ON a.user_id = u.id WHERE a.is_joki = 1";
                            $joki_conditions = array();
                            if (isset($_POST['search_query_joki']) && $_POST['search_query_joki'] != '') {
                                $joki_search_query = mysqli_real_escape_string($conn, $_POST['search_query_joki']);
                                $joki_conditions[] = "u.username LIKE '%$joki_search_query%'";
                            }
                            if (isset($_POST['filter_date_joki']) && $_POST['filter_date_joki'] != '') {
                                $joki_filter_date = mysqli_real_escape_string($conn, $_POST['filter_date_joki']);
                                $joki_conditions[] = "a.absen_date = '$joki_filter_date'";
                            } else {
                                $joki_conditions[] = "a.absen_date = '" . date('Y-m-d') . "'";
                            }

                            if (count($joki_conditions) > 0) {
                                $joki_query .= " AND " . implode(' AND ', $joki_conditions);
                            }
                            $joki_query .= " ORDER BY a.absen_date DESC, a.absen_time DESC";
                            
                            $joki_result = $conn->query($joki_query);
                            if (!$joki_result) {
                                error_log("Query riwayat joki gagal: " . $conn->error);
                                die("Query riwayat joki gagal: " . $conn->error);
                            }
                            if ($joki_result->num_rows > 0) {
                                while ($joki_row = $joki_result->fetch_assoc()) {
                                    $fake_gps = isset($joki_row['fake_gps']) && $joki_row['fake_gps'] ? 'Ya' : 'Tidak';
                                    $id = isset($joki_row['id']) ? $joki_row['id'] : '';
                                    $username = isset($joki_row['username']) ? $joki_row['username'] : '';
                                    $absen_date = isset($joki_row['absen_date']) ? $joki_row['absen_date'] : '';
                                    $absen_time = isset($joki_row['absen_time']) ? $joki_row['absen_time'] : '';
                                    $type = isset($joki_row['type']) ? $joki_row['type'] : '';
                                    $latitude = isset($joki_row['latitude']) ? (string)$joki_row['latitude'] : '';
                                    $longitude = isset($joki_row['longitude']) ? (string)$joki_row['longitude'] : '';
                                    echo "<tr>
                                        <td>" . htmlspecialchars($id) . "</td>
                                        <td>" . htmlspecialchars($username) . "</td>
                                        <td>" . htmlspecialchars($absen_date) . "</td>
                                        <td>" . htmlspecialchars($absen_time) . "</td>
                                        <td>" . htmlspecialchars($type) . "</td>
                                        <td>" . htmlspecialchars($latitude) . "</td>
                                        <td>" . htmlspecialchars($longitude) . "</td>
                                        <td>" . htmlspecialchars($fake_gps) . "</td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='8' class='text-center'>Tidak ada riwayat joki absen yang ditemukan.</td></tr>";
                            }
                            $joki_result->free();
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
                function toggleSubmenu(menu) {
                    var submenus = document.getElementsByClassName('submenu');
                    for (var i = 0; i < submenus.length; i++) {
                        submenus[i].classList.remove('active');
                    }
                    document.getElementById(menu + '-submenu').classList.add('active');
                }

                function toggleUserSubmenu(userId) {
                    var submenu = document.getElementById(userId + '-submenu');
                    var link = document.querySelector("[onclick=\"toggleUserSubmenu('" + userId + "')\"]");
                    if (submenu.classList.contains('active')) {
                        submenu.classList.remove('active');
                        link.classList.remove('active');
                    } else {
                        var allSubmenus = document.getElementsByClassName('user-submenu');
                        var allLinks = document.getElementsByClassName('user-link');
                        for (var i = 0; i < allSubmenus.length; i++) {
                            allSubmenus[i].classList.remove('active');
                            allLinks[i].classList.remove('active');
                        }
                        submenu.classList.add('active');
                        link.classList.add('active');
                    }
                }

                function generatePDF(userId, username, date) {
                    try {
                        var jsPDF = window.jspdf.jsPDF;
                        var doc = new jsPDF({
                            orientation: 'landscape',
                            unit: 'mm',
                            format: 'a4'
                        });

                        var pageWidth = doc.internal.pageSize.width;
                        var pageHeight = doc.internal.pageSize.height;
                        var marginTop = 10;
                        var marginBottom = 10;
                        var marginLeft = 10;
                        var marginRight = 10;

                        function addHeader(doc) {
                            doc.setFontSize(12);
                            doc.setFont("helvetica", "bold");
                            doc.text("Rekap Absensi - " + username + " (Tanggal: " + date + ")", pageWidth / 2, marginTop + 10, { align: 'center' });
                        }

                        function addFooter(doc) {
                            doc.setFontSize(8);
                            doc.setTextColor(128);
                            doc.text("Generated on <?php echo date('Y-m-d H:i:s'); ?>", pageWidth / 2, pageHeight - marginBottom, { align: 'center' });
                        }

                        addHeader(doc);

                        var table = document.getElementById('absensi-table-' + userId);
                        var rows = table.querySelectorAll('tr');
                        var headers = ['Tanggal', 'Waktu', 'Tipe', 'Latitude', 'Longitude', 'Fake GPS', 'Joki Absen'];
                        var data = [];

                        for (var i = 1; i < rows.length; i++) {
                            var cells = rows[i].querySelectorAll('td');
                            data.push([
                                cells[0].innerText.trim(),
                                cells[1].innerText.trim(),
                                cells[2].innerText.trim(),
                                cells[3].innerText.trim(),
                                cells[4].innerText.trim(),
                                cells[5].innerText.trim(),
                                cells[6].innerText.trim()
                            ]);
                        }

                        doc.autoTable({
                            head: [headers],
                            body: data,
                            startY: marginTop + 20,
                            theme: 'grid',
                            styles: {
                                fontSize: 8,
                                cellPadding: 2,
                                overflow: 'linebreak',
                                lineColor: [0, 0, 0],
                                lineWidth: 0.2,
                                textColor: [0, 0, 0],
                                halign: 'left',
                                valign: 'middle'
                            },
                            headStyles: {
                                fillColor: [255, 255, 255],
                                textColor: [0, 0, 0],
                                fontSize: 8,
                                fontStyle: 'bold',
                                halign: 'center',
                                lineColor: [0, 0, 0],
                                lineWidth: 0.2
                            },
                            margin: { left: marginLeft, right: marginRight },
                            pageBreak: 'auto',
                            rowPageBreak: 'avoid',
                            didDrawPage: function(data) {
                                addHeader(doc);
                                data.settings.startY = marginTop + 20;
                            },
                            didDrawCell: function(data) {
                                doc.setDrawColor(0, 0, 0);
                                doc.setLineWidth(0.2);
                                doc.rect(data.cell.x, data.cell.y, data.cell.width, data.cell.height);
                            }
                        });

                        addFooter(doc);
                        doc.save('rekap_absensi_' + username + '_' + date + '.pdf');
                    } catch (error) {
                        console.error('Error generating PDF:', error);
                        alert('Terjadi kesalahan saat membuat PDF: ' + error.message);
                    }
                }
            </script>
        <?php } else { ?>
            <div class="auth-card" style="margin-top:20px;">
                <div class="card-header"><h3 class="card-title">Absensi</h3></div>
                <?php
                $today = date('Y-m-d');
                $query = "SELECT COUNT(*) as count FROM attendance WHERE user_id = " . intval($user_id) . " AND absen_date = '$today'";
                $result = $conn->query($query);
                if (!$result) {
                    error_log("Query absen count gagal: " . $conn->error);
                    die("Query absen count gagal: " . $conn->error);
                }
                $row = $result->fetch_assoc();
                $absen_count = isset($row['count']) ? $row['count'] : 0;
                $result->free();

                if ($absen_count >= 2) {
                    echo "<div class='alert alert-danger'>Anda sudah absen 2 kali hari ini!</div>";
                } else {
                    echo "<p class='small-note'>Sisa absen hari ini: " . (2 - $absen_count) . "</p>";
                    ?>
                    <div id="location-info" class="small-note" style="margin-bottom:15px;">Memuat lokasi...</div>
                    <div id="map"></div>
                    <form id="absenForm" method="post" action="absen.php" class="form-horizontal">
                        <input type="hidden" name="lat" id="latitude">
                        <input type="hidden" name="lng" id="longitude">
                        <input type="hidden" name="accuracy" id="accuracy">
                        <input type="hidden" name="type" id="type">
                        <div class="form-group">
                            <div class="col-sm-12">
                                <button type="button" onclick="getLocation('masuk')" class="btn btn-success btn-soft btn-block">Absen Masuk</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-12">
                                <button type="button" onclick="getLocation('keluar')" class="btn btn-warning btn-soft btn-block">Absen Keluar</button>
                            </div>
                        </div>
                    </form>
                    <?php
                }
                ?>
                <h3 class="card-title" style="margin-top:30px;">Riwayat Absensi Anda</h3>
                <div class="table-responsive">
                    <table id="absensi-table-user" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Waktu</th>
                                <th>Tipe</th>
                                <th>Latitude</th>
                                <th>Longitude</th>
                                <th>Fake GPS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = "SELECT * FROM attendance WHERE user_id = " . intval($user_id) . " ORDER BY absen_date DESC, absen_time DESC";
                            $result = $conn->query($query);
                            if (!$result) {
                                error_log("Query riwayat absensi gagal: " . $conn->error);
                                die("Query riwayat absensi gagal: " . $conn->error);
                            }
                            while ($row = $result->fetch_assoc()) {
                                $fake_gps = isset($row['fake_gps']) && $row['fake_gps'] ? 'Ya' : 'Tidak';
                                $absen_date = isset($row['absen_date']) ? $row['absen_date'] : '';
                                $absen_time = isset($row['absen_time']) ? $row['absen_time'] : '';
                                $type = isset($row['type']) ? $row['type'] : '';
                                $latitude = isset($row['latitude']) ? (string)$row['latitude'] : '';
                                $longitude = isset($row['longitude']) ? (string)$row['longitude'] : '';
                                echo "<tr>
                                    <td>" . htmlspecialchars($absen_date) . "</td>
                                    <td>" . htmlspecialchars($absen_time) . "</td>
                                    <td>" . htmlspecialchars($type) . "</td>
                                    <td>" . htmlspecialchars($latitude) . "</td>
                                    <td>" . htmlspecialchars($longitude) . "</td>
                                    <td>" . htmlspecialchars($fake_gps) . "</td>
                                </tr>";
                            }
                            $result->free();
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php } ?>
    </div>
</body>
</html>
<?php
if (isset($conn) && is_a($conn, 'mysqli')) {
    $conn->close();
}
?>