<?php
require_once 'includes/auth.php';
wajib_admin();  

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tujuan.xhtml");
    exit();
}

verify_csrf();

try {

function boleh_ubah_tujuan($conn, $id, $current_user) {
    $s = mysqli_prepare($conn, "SELECT user_id FROM tujuan WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $id);
    mysqli_stmt_execute($s);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);
    if (!$row) return false;
    return $current_user['role'] === 'admin' || (int)$row['user_id'] === (int)$current_user['id'];
}

$nama_tujuan = trim($_POST['nama_tujuan'] ?? '');
$keterangan  = trim($_POST['keterangan'] ?? '');
if ($keterangan === '') $keterangan = null;

if (isset($_POST['simpan'])) {
    if ($nama_tujuan === '' || mb_strlen($nama_tujuan) > 100) {
        header("Location: tujuan.xhtml?error=1");
        exit();
    }
    $uid = (int)$current_user['id'];
    $stmt = mysqli_prepare($conn, "INSERT INTO tujuan (nama_tujuan, keterangan, user_id) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssi", $nama_tujuan, $keterangan, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: tujuan.xhtml?status=tujuan_ok");
    exit();
}

if (isset($_POST['update'])) {
    $id = (int)($_POST['id'] ?? 0);

    if (!boleh_ubah_tujuan($conn, $id, $current_user)) {
        header("Location: tujuan.xhtml?status=dilarang");
        exit();
    }
    if ($nama_tujuan === '' || mb_strlen($nama_tujuan) > 100) {
        header("Location: tujuan.xhtml?edit=" . $id . "&error=1");
        exit();
    }

    $stmt = mysqli_prepare($conn, "UPDATE tujuan SET nama_tujuan = ?, keterangan = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $nama_tujuan, $keterangan, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: tujuan.xhtml?status=tujuan_ok");
    exit();
}

if (isset($_POST['hapus'])) {
    $id = (int)($_POST['id'] ?? 0);

    if (!boleh_ubah_tujuan($conn, $id, $current_user)) {
        header("Location: tujuan.xhtml?status=dilarang");
        exit();
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM tujuan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: tujuan.xhtml?status=tujuan_hapus");
    exit();
}

header("Location: tujuan.xhtml");
exit();

} catch (Throwable $err) {
    $_SESSION['flash_error'] = "Gagal memproses data: " . $err->getMessage();
    header("Location: tujuan.xhtml");
    exit();
}
?>
