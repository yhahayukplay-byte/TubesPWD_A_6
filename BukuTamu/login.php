<?php
require_once 'config/config.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: index.xhtml");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.xhtml");
    exit();
}

verify_csrf();

$identitas = trim($_POST['identitas'] ?? '');
$password  = $_POST['password'] ?? '';

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, password FROM users
     WHERE username = ? OR email = ? LIMIT 1"
);
$identitas_email = strtolower($identitas);
mysqli_stmt_bind_param($stmt, "ss", $identitas, $identitas_email);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($akun && password_verify($password, $akun['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $akun['id'];
    $_SESSION['user_nama'] = $akun['nama'];

    header("Location: index.xhtml");
    exit();
}

$_SESSION['flash_form'] = array('error' => "Username/email atau password salah.");
header("Location: login.xhtml");
exit();
?>
