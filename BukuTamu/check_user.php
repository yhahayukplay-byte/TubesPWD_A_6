<?php
require_once 'config/config.php';

header("Content-Type: application/json; charset=utf-8");

$field = $_GET['field'] ?? '';
$nilai = trim($_GET['nilai'] ?? '');

if (!in_array($field, array('username', 'email'), true) || $nilai === '') {
    echo json_encode(array('tersedia' => true));
    exit();
}

if ($field === 'email') {
    $nilai = strtolower($nilai);
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
} else {
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
}

mysqli_stmt_bind_param($stmt, "s", $nilai);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$ada = mysqli_num_rows($hasil) > 0;
mysqli_stmt_close($stmt);

echo json_encode(array('tersedia' => !$ada));
?>
