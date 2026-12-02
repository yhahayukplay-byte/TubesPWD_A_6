<?php
require_once 'includes/auth.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.xhtml");
    exit();
}

verify_csrf();

try {

$jk_valid = array('Laki-laki', 'Perempuan');

function validasi_tujuan($conn, $tujuan_id) {
    if ($tujuan_id <= 0) return null;
    $s = mysqli_prepare($conn, "SELECT id FROM tujuan WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $tujuan_id);
    mysqli_stmt_execute($s);
    $ada = mysqli_num_rows(mysqli_stmt_get_result($s)) > 0;
    mysqli_stmt_close($s);
    return $ada ? $tujuan_id : null;
}

function boleh_ubah($conn, $id, $current_user) {
    $s = mysqli_prepare($conn, "SELECT user_id FROM pengunjung WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $id);
    mysqli_stmt_execute($s);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);
    if (!$row) return false;
    return $current_user['role'] === 'admin' || (int)$row['user_id'] === (int)$current_user['id'];
}

if (isset($_POST['simpan'])) {
    $nama      = trim($_POST['nama'] ?? '');
    $jk        = $_POST['jenis_kelamin'] ?? '';
    $instansi  = trim($_POST['instansi'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $tujuan_id = validasi_tujuan($conn, (int)($_POST['tujuan_id'] ?? 0));


    if ($nama === '' || $instansi === '' || $keperluan === '' ||
        !in_array($jk, $jk_valid, true) || !preg_match('/^[0-9+]{8,15}$/', $no_hp)) {
        header("Location: index.xhtml?status=gagal");
        exit();
    }

    $uid = (int)$current_user['id'];
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO pengunjung
         (user_id, tujuan_id, nama, jenis_kelamin, instansi, no_hp, keperluan)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "iisssss",
        $uid, $tujuan_id, $nama, $jk, $instansi, $no_hp, $keperluan);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.xhtml?status=simpan");
    exit();
}

if (isset($_POST['update'])) {
    $id        = (int)($_POST['id'] ?? 0);
    $nama      = trim($_POST['nama'] ?? '');
    $jk        = $_POST['jenis_kelamin'] ?? '';
    $instansi  = trim($_POST['instansi'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $keperluan = trim($_POST['keperluan'] ?? '');
    $tujuan_id = validasi_tujuan($conn, (int)($_POST['tujuan_id'] ?? 0));

    if (!boleh_ubah($conn, $id, $current_user)) {
        header("Location: index.xhtml?status=dilarang");
        exit();
    }

    if ($nama === '' || $instansi === '' || $keperluan === '' ||
        !in_array($jk, $jk_valid, true) || !preg_match('/^[0-9+]{8,15}$/', $no_hp)) {
        header("Location: edit.xhtml?id=" . $id . "&error=1");
        exit();
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE pengunjung
         SET nama = ?, jenis_kelamin = ?, instansi = ?, no_hp = ?, keperluan = ?, tujuan_id = ?
         WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "sssssii",
        $nama, $jk, $instansi, $no_hp, $keperluan, $tujuan_id, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.xhtml?status=update");
    exit();
}

if (isset($_POST['hapus'])) {
    $id = (int)($_POST['id'] ?? 0);

    if (!boleh_ubah($conn, $id, $current_user)) {
        header("Location: index.xhtml?status=dilarang");
        exit();
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM pengunjung WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.xhtml?status=hapus");
    exit();
}

header("Location: index.xhtml");
exit();

} catch (Throwable $err) {
    $_SESSION['flash_error'] = "Gagal memproses data: " . $err->getMessage();
    header("Location: index.xhtml");
    exit();
}
?>
