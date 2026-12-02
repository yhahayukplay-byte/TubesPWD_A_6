<?php
require_once 'config/config.php';

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$hasil = array(
    'login'      => false,
    'user'       => null,
    'csrf_token' => '',
    'alert'      => null,
    'form'       => array('error' => '', 'sukses' => '', 'old' => array()),
);

/* Data user yang sedang login */
if (!empty($_SESSION['user_id'])) {
    $id_user = (int)$_SESSION['user_id'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nama, username, email, foto, role
         FROM users WHERE id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($user) {
        $user['foto_url'] = url_foto($user['foto']);
        unset($user['foto']);
        $hasil['login'] = true;
        $hasil['user']  = $user;
    } else {
        unset($_SESSION['user_id'], $_SESSION['user_nama']);
    }
}

$hasil['csrf_token'] = csrf_token();

$pesan_toast = (isset($_GET['status']) && is_string($_GET['status'])) ? pesan_status($_GET['status']) : null;
$alert = $pesan_toast ? $pesan_toast : null;
if (!empty($_SESSION['flash_error'])) {
    $alert = array($_SESSION['flash_error'], 'error');
    unset($_SESSION['flash_error']);
}
$hasil['alert'] = $alert;

if (!empty($_SESSION['flash_form']) && is_array($_SESSION['flash_form'])) {
    $hasil['form'] = array_merge($hasil['form'], $_SESSION['flash_form']);
    unset($_SESSION['flash_form']);
}

echo json_encode($hasil);
?>
