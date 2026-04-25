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

// Ambil data milik user ini
$stmt_sel = mysqli_prepare($conn, "SELECT * FROM monitoring WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt_sel, 'ii', $id, $uid);
mysqli_stmt_execute($stmt_sel);
$result = mysqli_stmt_get_result($stmt_sel);
$data   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_sel);

if (!$data) {
    $_SESSION['msg']  = '❌ Data tidak ditemukan.';
    $_SESSION['type'] = 'danger';
    header("Location: monitoring.php");
    exit;
}

$errors = [];

function tentukanStatus(float $tinggi): string {
    if ($tinggi <= 50)  return 'aman';
    if ($tinggi <= 100) return 'waspada';
    return 'bahaya';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi    = trim($_POST['lokasi_sungai']    ?? '');
    $waktu     = trim($_POST['waktu_pengukuran'] ?? '');
    $tinggi    = trim($_POST['tinggi_air']        ?? '');
    $deskripsi = trim($_POST['deskripsi']         ?? '');

    // Validasi
    if (empty($lokasi))                             $errors[] = 'Lokasi sungai wajib diisi.';
    if (empty($waktu))                              $errors[] = 'Waktu pengukuran wajib diisi.';
    if ($tinggi === '')                             $errors[] = 'Tinggi air wajib diisi.';
    if ($tinggi !== '' && !is_numeric($tinggi))     $errors[] = 'Tinggi air harus berupa angka.';
    if (is_numeric($tinggi) && (float)$tinggi < 0) $errors[] = 'Tinggi air tidak boleh negatif.';

    // Upload file baru (opsional — jika tidak upload, pakai file lama)
    $nama_file = $data['foto_bukti'];

    if (!empty($_FILES['foto_bukti']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext     = strtolower(pathinfo($_FILES['foto_bukti']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $errors[] = 'Format file harus JPG, JPEG, atau PNG.';
        } elseif ($_FILES['foto_bukti']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 5 MB.';
        } elseif ($_FILES['foto_bukti']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Terjadi kesalahan saat upload file.';
        } else {
            $nama_baru = uniqid('flood_') . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_bukti']['tmp_name'], 'uploads/' . $nama_baru)) {
                // Hapus file lama jika ada
                if (!empty($data['foto_bukti']) && file_exists('uploads/' . $data['foto_bukti'])) {
                    unlink('uploads/' . $data['foto_bukti']);
                }
                $nama_file = $nama_baru;
            } else {
                $errors[] = 'Gagal menyimpan file baru.';
            }
        }
    }

    // Update DB
    if (empty($errors)) {
        $tinggi_f = (float)$tinggi;
        $status   = tentukanStatus($tinggi_f);

        $stmt_upd = mysqli_prepare($conn,
            "UPDATE monitoring
             SET lokasi_sungai = ?, waktu_pengukuran = ?, tinggi_air = ?,
                 status_banjir = ?, deskripsi = ?, foto_bukti = ?
             WHERE id = ? AND user_id = ?"
        );
        // s,s,d,s,s,s,i,i
        mysqli_stmt_bind_param($stmt_upd, 'ssdsssii',
            $lokasi, $waktu, $tinggi_f, $status, $deskripsi, $nama_file, $id, $uid
        );

        if (mysqli_stmt_execute($stmt_upd)) {
            $_SESSION['msg']  = '✅ Data monitoring berhasil diperbarui.';
            $_SESSION['type'] = 'success';
            mysqli_stmt_close($stmt_upd);
            header("Location: monitoring.php");
            exit;
        } else {
            $errors[] = 'Gagal memperbarui data: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt_upd);
    }

    // Update preview data untuk form
    $data['lokasi_sungai']    = $lokasi;
    $data['waktu_pengukuran'] = $waktu;
    $data['tinggi_air']       = $tinggi;
    $data['deskripsi']        = $deskripsi;
    $data['foto_bukti']       = $nama_file;
}

$waktu_val = date('Y-m-d\TH:i', strtotime($data['waktu_pengukuran']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Monitoring — SmartFlood Sensor</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="page-wrapper">
<div class="container" style="max-width:760px;">

    <div class="page-header">
        <h1 class="page-title">✏️ Edit Data Monitoring <span>#<?= $id ?></span></h1>
        <a href="monitoring.php" class="btn btn-outline btn-sm">← Kembali</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <div>
                <strong>⚠️ Terdapat kesalahan:</strong><br>
                <?php foreach ($errors as $e): ?>
                    • <?= htmlspecialchars($e) ?><br>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="edit_monitoring.php?id=<?= $id ?>" enctype="multipart/form-data" novalidate>

            <div class="form-grid">
                <div class="form-group">
                    <label for="lokasi_sungai">Lokasi Sungai / Titik *</label>
                    <input type="text" id="lokasi_sungai" name="lokasi_sungai"
                        class="form-control"
                        placeholder="cth: Sungai Citarum"
                        value="<?= htmlspecialchars($data['lokasi_sungai']) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="waktu_pengukuran">Waktu Pengukuran *</label>
                    <input type="datetime-local" id="waktu_pengukuran" name="waktu_pengukuran"
                        class="form-control"
                        value="<?= $waktu_val ?>"
                        required>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="tinggi_air">Tinggi Air (cm) *</label>
                    <input type="number" id="tinggi_air" name="tinggi_air"
                        class="form-control"
                        min="0" step="0.01"
                        value="<?= htmlspecialchars($data['tinggi_air']) ?>"
                        oninput="updateStatusPreview(this.value)"
                        required>
                    <p class="form-hint">Aman: 0–50 cm | Waspada: 51–100 cm | Bahaya: &gt;100 cm</p>
                </div>

                <div class="form-group">
                    <label>Status (Otomatis)</label>
                    <div id="status-preview" style="padding:10px 14px;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:var(--radius-sm);min-height:42px;display:flex;align-items:center;"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Situasi</label>
                <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4"
                    placeholder="Deskripsikan kondisi lapangan..."><?= htmlspecialchars($data['deskripsi'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="foto_bukti">Foto Bukti (Biarkan kosong jika tidak mengubah)</label>

                <?php if (!empty($data['foto_bukti']) && file_exists('uploads/' . $data['foto_bukti'])): ?>
                    <div class="file-preview" style="margin-bottom:10px;">
                        <p class="form-hint" style="margin-bottom:4px;">📷 Foto saat ini:</p>
                        <a href="uploads/<?= htmlspecialchars($data['foto_bukti']) ?>" target="_blank">
                            <img src="uploads/<?= htmlspecialchars($data['foto_bukti']) ?>"
                                alt="Foto bukti"
                                style="max-width:160px;border:1px solid var(--border);border-radius:6px;">
                        </a>
                    </div>
                <?php endif; ?>

                <div class="file-input-wrapper">
                    <input type="file" id="foto_bukti" name="foto_bukti"
                        accept=".jpg,.jpeg,.png"
                        onchange="previewImage(this)">
                </div>
                <p class="form-hint">Format: JPG, JPEG, PNG. Maks: 5 MB.</p>
                <div id="img-preview" class="file-preview"></div>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="btn btn-warning">💾 Perbarui Data</button>
                <a href="monitoring.php" class="btn btn-outline">Batal</a>
            </div>

        </form>
    </div>

</div>
</div>

<?php require 'footer.php'; ?>

<script>
function updateStatusPreview(val) {
    const el = document.getElementById('status-preview');
    const v  = parseFloat(val);
    if (isNaN(v) || val === '') {
        el.innerHTML = '<span style="color:var(--gray-500);">Masukkan tinggi air...</span>';
        return;
    }
    if (v <= 50) {
        el.innerHTML = '<strong style="color:var(--green);font-family:var(--font-mono);">✅ AMAN</strong>';
    } else if (v <= 100) {
        el.innerHTML = '<strong style="color:var(--amber);font-family:var(--font-mono);">⚠️ WASPADA</strong>';
    } else {
        el.innerHTML = '<strong style="color:var(--red);font-family:var(--font-mono);">🚨 BAHAYA</strong>';
    }
}

function previewImage(input) {
    const div = document.getElementById('img-preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            div.innerHTML = `<img src="${e.target.result}" alt="Preview" style="max-width:200px;margin-top:8px;">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateStatusPreview(document.getElementById('tinggi_air').value);
});
</script>
</body>
</html>
