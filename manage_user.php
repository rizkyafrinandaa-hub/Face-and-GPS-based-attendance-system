<?php
session_start();
include 'db.php'; // Ensure this file establishes a valid MySQLi connection

// Redirect to login if user is not authenticated or not admin
if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin')) {
    header('Location: index.php');
    exit;
}

// Handle user deletion
if (isset($_GET['del'])) {
    $id = intval($_GET['del']); // Sanitize input
    $query = "DELETE FROM users WHERE id = " . $id;
    if (!$conn->query($query)) {
        error_log("Delete user gagal: " . $conn->error);
        die("Delete user gagal: " . $conn->error);
    }
    header('Location: manage_user.php');
    exit;
}

// Fetch users
$query = "SELECT id, nama, username, role FROM users ORDER BY id DESC";
$users = $conn->query($query);
if (!$users) {
    error_log("Query users gagal: " . $conn->error);
    die("Query users gagal: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kelola User</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: #0b2a4a;
            background: radial-gradient(900px 480px at 10% 10%, #1a73e8 0%, #0b2a4a 50%, #071a2b 100%);
            color: #e9eef6;
            font-family: Arial, sans-serif;
            padding-top: 24px;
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
        .btn-danger { background-color: #dc3545; border-color: #dc3545; }
        .btn-danger:hover { background-color: #c82333; border-color: #c82333; }
        .btn-default { background-color: #6c757d; border-color: #6c757d; }
        .btn-default:hover { background-color: #5a6268; border-color: #5a6268; }
        .container { max-width: 1200px; }
    </style>
</head>
<body class="container">
    <h3>Kelola User</h3>
    <a href="dashboard.php" class="btn btn-default btn-soft">Kembali</a>
    <div class="table-responsive" style="margin-top:10px;">
        <table class="table table-bordered table-striped">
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
                if ($users && $users->num_rows > 0) {
                    while ($u = $users->fetch_assoc()) {
                        $id = isset($u['id']) ? $u['id'] : '';
                        $nama = isset($u['nama']) ? $u['nama'] : '';
                        $username = isset($u['username']) ? $u['username'] : '';
                        $role = isset($u['role']) ? $u['role'] : '';
                        echo "<tr>
                            <td>" . htmlspecialchars($id) . "</td>
                            <td>" . htmlspecialchars($nama) . "</td>
                            <td>" . htmlspecialchars($username) . "</td>
                            <td>" . htmlspecialchars($role) . "</td>
                            <td><a class='btn btn-xs btn-danger btn-soft' href='?del=" . htmlspecialchars($id) . "' onclick='return confirm(\"Hapus user ini?\")'>Hapus</a></td>
                        </tr>";
                    }
                    $users->free();
                } else {
                    echo "<tr><td colspan='5' class='text-center'>Tidak ada data pengguna.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php
if (isset($conn) && is_a($conn, 'mysqli')) {
    $conn->close();
}
?>