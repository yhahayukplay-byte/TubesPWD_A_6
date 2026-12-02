<?php
require_once 'includes/auth.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.xhtml");
    exit();
}

$error = "";
$sukses = "";

verify_csrf();

$uid           = (int)$_SESSION['user_id'];
$nama          = trim($_POST['nama'] ?? '');
$email         = strtolower(trim($_POST['email'] ?? ''));
$password_lama = $_POST['password_lama'] ?? '';
$password_baru = $_POST['password_baru'] ?? '';
$konfirmasi    = $_POST['konfirmasi_password'] ?? '';

if ($nama == "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Nama dan email harus diisi dengan benar.";
} else {
    $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ?");
    mysqli_stmt_bind_param($cek, "si", $email, $uid);
    mysqli_stmt_execute($cek);
    if (mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0) {
        $error = "Email sudah digunakan akun lain.";
    }
    mysqli_stmt_close($cek);
}

if ($error == "" && $password_baru != "") {
    $ambil = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
    mysqli_stmt_bind_param($ambil, "i", $uid);
    mysqli_stmt_execute($ambil);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($ambil));
    mysqli_stmt_close($ambil);

    if (!$data || !password_verify($password_lama, $data['password'])) {
        $error = "Password lama tidak sesuai.";
    } elseif (strlen($password_baru) < 8) {
        $error = "Password baru minimal 8 karakter.";
    } elseif ($password_baru !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    }
}

$foto_baru = null;
if ($error == "" && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

    $f = $_FILES['foto'];
    $tipe_ok = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    );

    if ($f['error'] !== UPLOAD_ERR_OK) {
        $error = "Upload foto gagal.";
    } elseif ($f['size'] > 2 * 1024 * 1024) {
        $error = "Ukuran foto maksimal 2 MB.";
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($f['tmp_name']);

        if (!isset($tipe_ok[$mime]) || @getimagesize($f['tmp_name']) === false) {
            $error = "Format foto harus JPG, PNG, WEBP, atau GIF.";
        } else {
            $nama_file = 'user_' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $tipe_ok[$mime];
            if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $nama_file)) {
                $foto_baru = $nama_file;
            } else {
                $error = "Foto tidak dapat disimpan di server.";
            }
        }
    }
}

if ($error == "") {
    $set = "nama = ?, email = ?";
    $tipe = "ss";
    $param = array($nama, $email);

    if ($password_baru != "") {
        $set .= ", password = ?";
        $tipe .= "s";
        $param[] = password_hash($password_baru, PASSWORD_DEFAULT);
    }
    if ($foto_baru !== null) {
        $set .= ", foto = ?";
        $tipe .= "s";
        $param[] = $foto_baru;
    }

    $tipe .= "i";
    $param[] = $uid;

    $stmt = mysqli_prepare($conn, "UPDATE users SET $set WHERE id = ?");
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);

    if (mysqli_stmt_execute($stmt)) {
        if ($foto_baru !== null && !empty($current_user['foto'])) {
            $lama = __DIR__ . '/uploads/' . basename($current_user['foto']);
            if (is_file($lama)) {
                unlink($lama);
            }
        }
        $_SESSION['user_nama'] = $nama;
        $sukses = "Profil berhasil diperbarui.";
    } else {
        $error = "Profil gagal diperbarui.";
    }
    mysqli_stmt_close($stmt);
}

if ($error != "" && $foto_baru !== null) {
    @unlink(__DIR__ . '/uploads/' . $foto_baru);
}

if ($error != "") {
    $_SESSION['flash_form'] = array('error' => $error);
} else {
    $_SESSION['flash_form'] = array('sukses' => $sukses);
}
header("Location: profile.xhtml");
exit();
?>
