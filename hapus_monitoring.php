<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];

// Ambil ID dari GET
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: monitoring.php");
    exit;
}

// Ambil data untuk mendapatkan nama file foto
$stmt = mysqli_prepare($conn, "SELECT foto_bukti FROM monitoring WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    $_SESSION['msg']  = '❌ Data tidak ditemukan atau bukan milik Anda.';
    $_SESSION['type'] = 'danger';
    header("Location: monitoring.php");
    exit;
}

// Hapus file foto jika ada
if (!empty($data['foto_bukti']) && file_exists('uploads/' . $data['foto_bukti'])) {
    unlink('uploads/' . $data['foto_bukti']);
}

// Hapus data dari DB
$stmt_del = mysqli_prepare($conn, "DELETE FROM monitoring WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt_del, 'ii', $id, $uid);

if (mysqli_stmt_execute($stmt_del)) {
    $_SESSION['msg']  = '🗑️ Data monitoring berhasil dihapus.';
    $_SESSION['type'] = 'success';
} else {
    $_SESSION['msg']  = '❌ Gagal menghapus data.';
    $_SESSION['type'] = 'danger';
}
mysqli_stmt_close($stmt_del);

header("Location: monitoring.php");
exit;
?>
