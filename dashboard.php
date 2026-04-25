<?php
session_start();
require 'koneksi.php';

// ── Proteksi halaman ──────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];

// ── Statistik ─────────────────────────────────────────────────
$q_total   = mysqli_query($conn, "SELECT COUNT(*) AS c FROM monitoring WHERE user_id = $uid");
$q_aman    = mysqli_query($conn, "SELECT COUNT(*) AS c FROM monitoring WHERE user_id = $uid AND status_banjir = 'aman'");
$q_waspada = mysqli_query($conn, "SELECT COUNT(*) AS c FROM monitoring WHERE user_id = $uid AND status_banjir = 'waspada'");
$q_bahaya  = mysqli_query($conn, "SELECT COUNT(*) AS c FROM monitoring WHERE user_id = $uid AND status_banjir = 'bahaya'");

$total   = mysqli_fetch_assoc($q_total)['c'];
$aman    = mysqli_fetch_assoc($q_aman)['c'];
$waspada = mysqli_fetch_assoc($q_waspada)['c'];
$bahaya  = mysqli_fetch_assoc($q_bahaya)['c'];

// ── 5 Data terbaru ─────────────────────────────────────────────
$q_terbaru = mysqli_query($conn,
    "SELECT * FROM monitoring WHERE user_id = $uid ORDER BY waktu_pengukuran DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SmartFlood Sensor</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="page-wrapper">
<div class="container">

    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">
            🏠 Dashboard
            <span>Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</span>
        </h1>
        <a href="tambah_monitoring.php" class="btn btn-primary">➕ Tambah Data</a>
    </div>

    <!-- Stat Cards -->
    <div class="stat-grid">
        <div class="stat-card total">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <div class="stat-value"><?= $total ?></div>
                <div class="stat-label">Total Monitoring</div>
            </div>
        </div>
        <div class="stat-card aman">
            <div class="stat-icon">✅</div>
            <div class="stat-info">
                <div class="stat-value"><?= $aman ?></div>
                <div class="stat-label">Status Aman</div>
            </div>
        </div>
        <div class="stat-card waspada">
            <div class="stat-icon">⚠️</div>
            <div class="stat-info">
                <div class="stat-value"><?= $waspada ?></div>
                <div class="stat-label">Status Waspada</div>
            </div>
        </div>
        <div class="stat-card bahaya">
            <div class="stat-icon">🚨</div>
            <div class="stat-info">
                <div class="stat-value"><?= $bahaya ?></div>
                <div class="stat-label">Status Bahaya</div>
            </div>
        </div>
    </div>

    <!-- Tabel Data Terbaru -->
    <div class="card">
        <div class="page-header" style="margin-bottom:16px;">
            <h2 style="font-size:1rem; color:var(--cyan);">📋 Data Monitoring Terbaru</h2>
            <a href="monitoring.php" class="btn btn-outline btn-sm">Lihat Semua →</a>
        </div>

        <?php if (mysqli_num_rows($q_terbaru) === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">🌊</div>
                <p>Belum ada data monitoring.</p>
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
                        <th>Waktu</th>
                        <th>Tinggi Air</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($q_terbaru)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['lokasi_sungai']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($row['waktu_pengukuran'])) ?></td>
                        <td>
                            <?php $pct = min(100, round(($row['tinggi_air'] / 150) * 100)); ?>
                            <div class="water-bar-wrapper">
                                <span style="font-family:var(--font-mono);font-size:.82rem;"><?= $row['tinggi_air'] ?> cm</span>
                                <div class="water-bar">
                                    <div class="water-bar-fill <?= $row['status_banjir'] ?>" style="width:<?= $pct ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $s = $row['status_banjir'];
                            $icon = $s === 'aman' ? '✅' : ($s === 'waspada' ? '⚠️' : '🚨');
                            ?>
                            <span class="badge badge-<?= $s ?>"><?= $icon ?> <?= ucfirst($s) ?></span>
                        </td>
                        <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            <?= htmlspecialchars($row['deskripsi'] ?? '-') ?>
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
