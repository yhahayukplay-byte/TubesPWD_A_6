<?php
require_once 'config/config.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: index.xhtml");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.xhtml");
    exit();
}

$error = "";

verify_csrf();

$nama       = trim($_POST['nama'] ?? '');
$username   = trim($_POST['username'] ?? '');
$email      = strtolower(trim($_POST['email'] ?? ''));
$password   = $_POST['password'] ?? '';
$konfirmasi = $_POST['konfirmasi_password'] ?? '';

if ($nama == "" || $username == "" || $email == "" || $password == "" || $konfirmasi == "") {
    $error = "Semua kolom wajib diisi.";

} elseif (!preg_match('/^[a-zA-Z0-9_.]{4,30}$/', $username)) {
    $error = "Username harus 4-30 karakter (huruf, angka, titik, underscore).";

} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Format email tidak valid.";

} elseif (strlen($password) < 8) {
    $error = "Password minimal 8 karakter.";

} elseif ($password !== $konfirmasi) {
    $error = "Konfirmasi password tidak sama.";

} else {
    $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ?");
    mysqli_stmt_bind_param($cek, "ss", $username, $email);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        $error = "Username atau email sudah digunakan.";
    }
    mysqli_stmt_close($cek);

    if ($error == "") {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (nama, username, email, password) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $email, $hash);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: login.xhtml?daftar=sukses");
            exit();
        } else {
            $error = "Registrasi gagal.";
        }
        mysqli_stmt_close($stmt);
    }
}

$_SESSION['flash_form'] = array(
    'error' => $error,
    'old'   => array(
        'nama'     => (string)($_POST['nama'] ?? ''),
        'username' => (string)($_POST['username'] ?? ''),
        'email'    => (string)($_POST['email'] ?? ''),
    ),
);
header("Location: register.xhtml");
exit();
?>
