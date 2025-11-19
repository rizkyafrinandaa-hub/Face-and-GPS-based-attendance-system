<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
include 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die('Unauthorized'); }

// Sederhana: output HTML tabel yang bisa disave as PDF via print browser
$rows = $conn->query("SELECT a.id, u.nama, a.absen_date, a.absen_time, a.type, a.latitude, a.longitude
                      FROM attendance a LEFT JOIN users u ON a.user_id=u.id
                      ORDER BY a.absen_date DESC, a.absen_time DESC LIMIT 500");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Absensi</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
@media print {.no-print{display:none}}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px}
</style>
</head>
<body>
<h3>Laporan Absensi</h3>
<button class="no-print" onclick="window.print()">Print / Save as PDF</button>
<table>
<thead><tr><th>ID</th><th>Nama</th><th>Tanggal</th><th>Jam</th><th>Jenis</th><th>Lat</th><th>Lng</th></tr></thead>
<tbody>
<?php while ($r = $rows->fetch_assoc()): ?>
<tr>
  <td><?php echo (int)$r['id']; ?></td>
  <td><?php echo htmlspecialchars($r['nama']); ?></td>
  <td><?php echo htmlspecialchars($r['absen_date']); ?></td>
  <td><?php echo htmlspecialchars($r['absen_time']); ?></td>
  <td><?php echo htmlspecialchars($r['type']); ?></td>
  <td><?php echo htmlspecialchars($r['latitude']); ?></td>
  <td><?php echo htmlspecialchars($r['longitude']); ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</body>
</html>
