<?php
define('MODE_API', true);
require_once 'includes/auth.php';

wajib_admin();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

/* edit */
$edit = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $s = mysqli_prepare($conn, "SELECT * FROM tujuan WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $eid);
    mysqli_stmt_execute($s);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);

    if ($edit && !is_admin() && (int)$edit['user_id'] !== (int)$current_user['id']) {
        tolak_api(403, 'dilarang');
    }
}

$result = mysqli_query(
    $conn,
    "SELECT t.*, u.nama AS pembuat,
            (SELECT COUNT(*) FROM pengunjung p WHERE p.tujuan_id = t.id) AS jumlah_tamu
     FROM tujuan t JOIN users u ON t.user_id = u.id
     ORDER BY t.id ASC"
);

$daftar = array();
while ($row = mysqli_fetch_assoc($result)) {
    $daftar[] = array(
        'id'          => (int)$row['id'],
        'nama_tujuan' => $row['nama_tujuan'],
        'keterangan'  => $row['keterangan'],
        'pembuat'     => $row['pembuat'],
        'jumlah_tamu' => (int)$row['jumlah_tamu'],
        'boleh'       => is_admin() || (int)$row['user_id'] === (int)$current_user['id'],
    );
}

echo json_encode(array(
    'edit' => $edit ? array(
        'id'          => (int)$edit['id'],
        'nama_tujuan' => $edit['nama_tujuan'],
        'keterangan'  => $edit['keterangan'],
    ) : null,
    'tujuan' => $daftar,
));
?>
