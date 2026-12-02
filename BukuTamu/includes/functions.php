<?php
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Permintaan tidak valid (CSRF).");
    }
}

function tolak_api($kode, $pesan) {
    http_response_code($kode);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(array('error' => $pesan));
    exit();
}

function wajib_login() {
    if (empty($_SESSION['user_id'])) {
        if (defined('MODE_API')) { tolak_api(401, 'Belum login'); }
        header("Location: login.xhtml");
        exit();
    }
}

function wajib_admin() {
    global $current_user;
    if (empty($current_user) || $current_user['role'] !== 'admin') {
        if (defined('MODE_API')) { tolak_api(403, 'Akses ditolak'); }
        header("Location: index.xhtml");
        exit();
    }
}

function is_admin() {
    global $current_user;
    return !empty($current_user) && $current_user['role'] === 'admin';
}

function url_foto($foto) {
    if (!empty($foto) && file_exists(__DIR__ . '/../uploads/' . $foto)) {
        return 'uploads/' . $foto;
    }
    return 'assets/images/default.svg';
}

function pesan_status($kode) {
    $daftar = array(
        'simpan'      => array('Data kehadiran berhasil disimpan!', 'sukses'),
        'update'      => array('Data berhasil diperbarui.', 'sukses'),
        'hapus'       => array('Data berhasil dihapus.', 'sukses'),
        'gagal'       => array('Data tidak valid. Periksa kembali isian Anda.', 'error'),
        'dilarang'    => array('Anda tidak berhak mengubah data ini.', 'error'),
        'tujuan_ok'   => array('Data tujuan berhasil disimpan.', 'sukses'),
        'tujuan_hapus'=> array('Data tujuan berhasil dihapus.', 'sukses'),
    );
    return isset($daftar[$kode]) ? $daftar[$kode] : null;
}
?>
