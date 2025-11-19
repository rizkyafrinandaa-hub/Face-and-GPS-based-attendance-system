<?php
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

$username = isset($_GET['username']) ? trim($_GET['username']) : '';
if ($username === '') {
    echo json_encode(array('ok'=>false,'msg'=>'username kosong')); exit;
}
$stmt = $conn->prepare("SELECT id, role, face_descriptor FROM users WHERE username=? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) { echo json_encode(array('ok'=>false,'msg'=>'user tidak ditemukan')); exit; }
echo json_encode(array('ok'=>true,'role'=>$row['role'],'face_descriptor'=>$row['face_descriptor']));
