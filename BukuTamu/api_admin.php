<?php
require_once 'includes/auth.php';

header("Content-Type: application/json; charset=utf-8");

if ($current_user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(array('error' => 'Akses ditolak'));
    exit();
}

$users = array();
$q = mysqli_query($conn, "SELECT id, nama, username, email, foto, role, created_at FROM users ORDER BY id ASC");
while ($r = mysqli_fetch_assoc($q)) {
    $r['foto_url'] = url_foto($r['foto']);
    unset($r['foto']);
    $users[] = $r;
}

$jml_pengunjung = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pengunjung"))[0];
$jml_tujuan     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tujuan"))[0];

echo json_encode(array(
    'users'      => $users,
    'pengunjung' => (int)$jml_pengunjung,
    'tujuan'     => (int)$jml_tujuan,
));
?>
