<?php
define('MODE_API', true);
require_once 'includes/auth.php';

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$daftar_tujuan = mysqli_query($conn, "SELECT id, nama_tujuan FROM tujuan ORDER BY nama_tujuan ASC");
$tujuan = array();
while ($t = mysqli_fetch_assoc($daftar_tujuan)) {
    $tujuan[] = array('id' => (int)$t['id'], 'nama_tujuan' => $t['nama_tujuan']);
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM pengunjung WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$data || (!is_admin() && (int)$data['user_id'] !== (int)$current_user['id'])) {
        tolak_api(403, 'dilarang');
    }

    echo json_encode(array(
        'data' => array(
            'id'            => (int)$data['id'],
            'nama'          => $data['nama'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'instansi'      => $data['instansi'],
            'no_hp'         => $data['no_hp'],
            'tujuan_id'     => $data['tujuan_id'] === null ? null : (int)$data['tujuan_id'],
            'keperluan'     => $data['keperluan'],
        ),
        'tujuan' => $tujuan,
    ));
    exit();
}

$keyword = trim($_GET['cari'] ?? '');

$sql = "SELECT p.*, t.nama_tujuan
        FROM pengunjung p
        LEFT JOIN tujuan t ON p.tujuan_id = t.id
        WHERE 1=1";
$tipe = "";
$param = array();

if (!is_admin()) {
    $sql .= " AND p.user_id = ?";
    $tipe .= "i";
    $param[] = $current_user['id'];
}

if ($keyword !== "") {
    $sql .= " AND (p.nama LIKE ? OR p.jenis_kelamin LIKE ? OR p.instansi LIKE ?
                   OR p.no_hp LIKE ? OR t.nama_tujuan LIKE ?)";
    $like = "%" . $keyword . "%";
    $tipe .= "sssss";
    array_push($param, $like, $like, $like, $like, $like);
}

$sql .= " ORDER BY p.id ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($tipe !== "") {
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$pengunjung = array();
while ($row = mysqli_fetch_assoc($result)) {
    $pengunjung[] = array(
        'id'            => (int)$row['id'],
        'nama'          => $row['nama'],
        'jenis_kelamin' => $row['jenis_kelamin'],
        'instansi'      => $row['instansi'],
        'no_hp'         => $row['no_hp'],
        'nama_tujuan'   => $row['nama_tujuan'],
        'keperluan'     => $row['keperluan'],
        'waktu'         => date('d-m-Y H:i', strtotime($row['waktu_kunjungan'])),
    );
}
mysqli_stmt_close($stmt);

echo json_encode(array(
    'is_admin'   => is_admin(),
    'cari'       => $keyword,
    'pengunjung' => $pengunjung,
    'tujuan'     => $tujuan,
));
?>
