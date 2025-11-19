<?php
include 'db.php';
$date = isset($_GET['joki_date']) && $_GET['joki_date']!='' ? $_GET['joki_date'] : date('Y-m-d');

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=joki_absen_" . $date . ".xls");

echo "Laporan Joki Absen\tTanggal: " . $date . "\n\n";
echo "IP Address\tJumlah User\tDaftar Nama\n";

$query = "SELECT ip_address, COUNT(DISTINCT a.user_id) as jumlah, GROUP_CONCAT(DISTINCT u.username SEPARATOR ', ') as nama
          FROM attendance a
          JOIN users u ON a.user_id=u.id
          WHERE DATE(a.absen_date) = '$date' AND a.type='masuk' AND a.is_joki=1
          GROUP BY ip_address
          HAVING COUNT(DISTINCT a.user_id) > 1";
$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) > 0){
    while($row = mysqli_fetch_assoc($result)){
        echo $row['ip_address'] . "\t" . $row['jumlah'] . "\t" . $row['nama'] . "\n";
    }
} else {
    echo "Tidak ada indikasi joki absen pada tanggal ini.\n";
}
?>