<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];

// Flash message dari operasi CRUD
$msg  = $_SESSION['msg']  ?? '';
$type = $_SESSION['type'] ?? 'info';
unset($_SESSION['msg'], $_SESSION['type']);

// Ambil semua data monitoring milik user yang login
$q = mysqli_query($conn,
    "SELECT * FROM monitoring WHERE user_id = $uid ORDER BY waktu_pengukuran DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Monitoring — SmartFlood Sensor</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <div class="page-header">
        <h1 class="page-title">📊 Data Monitoring <span>Ketinggian Air Sungai</span></h1>
        <a href="tambah_monitoring.php" class="btn btn-primary">➕ Tambah Data</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-<?= htmlspecialchars($type) ?>">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card" style="padding:0;">
        <?php if (mysqli_num_rows($q) === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">🌊</div>
                <p>Belum ada data monitoring tercatat.</p>
                <br>
                <a href="tambah_monitoring.php" class="btn btn-primary btn-sm">Tambah Data Pertama</a>
            </div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Lokasi Sungai</th>
                        <th>Waktu Pengukuran</th>
                        <th>Tinggi Air</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                        <th>Foto</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($q)): ?>
                    <?php
                    $s    = $row['status_banjir'];
                    $icon = $s === 'aman' ? '✅' : ($s === 'waspada' ? '⚠️' : '🚨');
                    $pct  = min(100, round(($row['tinggi_air'] / 150) * 100));
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <strong style="color:var(--white);"><?= htmlspecialchars($row['lokasi_sungai']) ?></strong>
                        </td>
                        <td style="font-family:var(--font-mono);font-size:.8rem;">
                            <?= date('d/m/Y', strtotime($row['waktu_pengukuran'])) ?><br>
                            <span style="color:var(--gray-500);"><?= date('H:i', strtotime($row['waktu_pengukuran'])) ?></span>
                        </td>
                        <td>
                            <div class="water-bar-wrapper">
                                <span style="font-family:var(--font-mono);font-size:.82rem;white-space:nowrap;">
                                    <?= number_format($row['tinggi_air'], 0) ?> cm
                                </span>
                                <div class="water-bar">
                                    <div class="water-bar-fill <?= $s ?>" style="width:<?= $pct ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-<?= $s ?>"><?= $icon ?> <?= ucfirst($s) ?></span>
                        </td>
                        <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--gray-500);">
                            <?= htmlspecialchars($row['deskripsi'] ?? '-') ?>
                        </td>
                        <td>
                            <?php if (!empty($row['foto_bukti']) && file_exists('uploads/' . $row['foto_bukti'])): ?>
                                <a href="uploads/<?= htmlspecialchars($row['foto_bukti']) ?>" target="_blank">
                                    <img
                                        src="uploads/<?= htmlspecialchars($row['foto_bukti']) ?>"
                                        alt="Foto"
                                        style="width:52px;height:40px;object-fit:cover;border-radius:4px;border:1px solid var(--border);"
                                    >
                                </a>
                            <?php else: ?>
                                <span style="color:var(--gray-500);font-size:.78rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="td-actions">
                                <a href="edit_monitoring.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                                <a
                                    href="hapus_monitoring.php?id=<?= $row['id'] ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Yakin ingin menghapus data ini? File foto juga akan ikut terhapus.');"
                                >🗑️ Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>
</div>

<?php require 'footer.php'; ?>
</body>
</html>
