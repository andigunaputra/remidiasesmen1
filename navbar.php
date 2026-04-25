<?php
// navbar.php — harus di-include setelah session_start() dan cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="container">
        <a href="dashboard.php" class="navbar-brand">
            <div class="brand-icon">🌊</div>
            SmartFlood
        </a>
        <ul class="navbar-menu">
            <li>
                <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">
                    🏠 Dashboard
                </a>
            </li>
            <li>
                <a href="monitoring.php" class="<?= $current === 'monitoring.php' ? 'active' : '' ?>">
                    📊 Monitoring
                </a>
            </li>
            <li>
                <a href="tambah_monitoring.php" class="<?= $current === 'tambah_monitoring.php' ? 'active' : '' ?>">
                    ➕ Tambah Data
                </a>
            </li>
        </ul>
        <div class="navbar-user">
            <span class="user-name">👤 <span><?= htmlspecialchars($_SESSION['nama']) ?></span></span>
            <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</nav>
