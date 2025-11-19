<?php
include 'db.php';
$date = isset($_GET['joki_date']) && $_GET['joki_date']!='' ? $_GET['joki_date'] : date('Y-m-d');

header("Content-Type: application/pdf");
header("Content-Disposition: attachment; filename=joki_absen_" . $date . ".pdf");

function pdf_header($title) {
    return "%PDF-1.3
1 0 obj <</Type /Catalog /Pages 2 0 R>> endobj
2 0 obj <</Type /Pages /Kids [3 0 R] /Count 1>> endobj
3 0 obj <</Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources <</Font <</F1 5 0 R>>>>>> endobj
4 0 obj <</Length %d>> stream
BT /F1 12 Tf 50 750 Td (%s) Tj ET
BT /F1 12 Tf 50 730 Td (Tanggal: %s) Tj ET
%s
endstream endobj
5 0 obj <</Type /Font /Subtype /Type1 /BaseFont /Helvetica>> endobj
xref
0 6
0000000000 65535 f 
0000000010 00000 n 
0000000060 00000 n 
0000000115 00000 n 
0000000270 00000 n 
0000000000 00000 n 
trailer <</Size 6/Root 1 0 R>>
startxref
%d
%%%%EOF";
}

$rows = "";
$y = 710;
$query = "SELECT ip_address, COUNT(DISTINCT a.user_id) as jumlah, GROUP_CONCAT(DISTINCT u.username SEPARATOR ', ') as nama
          FROM attendance a
          JOIN users u ON a.user_id=u.id
          WHERE DATE(a.absen_date) = '$date' AND a.type='masuk' AND a.is_joki=1
          GROUP BY ip_address
          HAVING COUNT(DISTINCT a.user_id) > 1";
$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) > 0){
    while($row = mysqli_fetch_assoc($result)){
        $line = sprintf("BT /F1 10 Tf 50 %d Td (IP: %s | Jumlah: %s | Nama: %s) Tj ET\n",
            $y, $row['ip_address'], $row['jumlah'], str_replace(array('(',')'), '', $row['nama']));
        $rows .= $line;
        $y -= 20;
    }
} else {
    $rows .= sprintf("BT /F1 10 Tf 50 %d Td (Tidak ada indikasi joki absen) Tj ET\n", $y);
}

$content = sprintf(pdf_header("Laporan Joki Absen"), strlen("dummy"), "Laporan Joki Absen", $date, $rows, 9999);
$content = sprintf($content, strlen($rows)+100, "Laporan Joki Absen", $date, $rows, 400+strlen($rows));
echo $content;
?>