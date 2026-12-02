<?php
require_once __DIR__ . '/../config/config.php';

wajib_login();

$id_user = (int)$_SESSION['user_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, username, email, foto, role
     FROM users WHERE id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$current_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$current_user) {
    $_SESSION = array();
    session_destroy();
    if (defined('MODE_API')) { tolak_api(401, 'Belum login'); }
    header("Location: login.xhtml");
    exit();
}
?>
