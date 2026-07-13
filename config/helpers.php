<?php
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount) {
    return 'Rp ' . number_format((int)$amount, 0, ',', '.');
}

function status_label($status) {
    $map = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'lunas' => 'Lunas',
        'ditolak' => 'Pembayaran Ditolak',
        'dibatalkan' => 'Dibatalkan',
        'pending' => 'Pending',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai'
    ];
    return $map[$status] ?? ucwords(str_replace('_', ' ', (string)$status));
}

function status_class($status) {
    $map = [
        'menunggu_pembayaran' => 'warning',
        'menunggu_verifikasi' => 'info',
        'lunas' => 'success',
        'ditolak' => 'danger',
        'dibatalkan' => 'danger',
        'pending' => 'warning',
        'diproses' => 'info',
        'dikirim' => 'primary',
        'selesai' => 'success',
        'belum_dikirim' => 'muted',
        'terkirim' => 'success',
        'gagal' => 'danger',
        'siap_manual' => 'warning',
        'Aktif' => 'success',
        'Nonaktif' => 'muted'
    ];
    return $map[$status] ?? 'muted';
}

function current_url_base() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $scriptDir = preg_replace('#/admin$#', '', $scriptDir);
    return $scheme . '://' . $host . $scriptDir . '/';
}

function payment_proof_is_image($path) {
    $ext = strtolower(pathinfo((string)$path, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
}

function payment_proof_filename($path) {
    $name = basename((string)$path);
    return $name !== '' ? $name : 'bukti-pembayaran';
}


function ensure_wedding_option_order_columns($conn) {
    static $done = false;
    if ($done) { return; }
    $done = true;

    $checkGroup = mysqli_query($conn, "SHOW COLUMNS FROM wedding_options LIKE 'group_order'");
    if ($checkGroup && mysqli_num_rows($checkGroup) === 0) {
        mysqli_query($conn, "ALTER TABLE wedding_options ADD COLUMN group_order INT DEFAULT 0 AFTER option_name");
    }

    $checkSort = mysqli_query($conn, "SHOW COLUMNS FROM wedding_options LIKE 'sort_order'");
    if ($checkSort && mysqli_num_rows($checkSort) === 0) {
        mysqli_query($conn, "ALTER TABLE wedding_options ADD COLUMN sort_order INT DEFAULT 0 AFTER group_order");
    }
}

?>
