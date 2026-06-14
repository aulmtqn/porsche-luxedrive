<?php
// admin-fleet.php — Panel Admin untuk manage fleet & upload gambar
session_start();
require_once __DIR__ . '/../config.php';

// Guard: harus login dulu
if (empty($_SESSION['logged_in'])) {
    header("Location: ../Login/login.php");
    exit;
}

$msg = '';
$msg_type = '';

// ── Handle Upload Gambar ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // Upload / ganti gambar
    if ($_POST['action'] === 'upload_gambar' && isset($_FILES['gambar'])) {
        $car_id = (int)$_POST['car_id'];
        $file   = $_FILES['gambar'];
        $allowed = ['image/jpeg','image/jpg','image/png','image/webp'];

        if (!in_array($file['type'], $allowed)) {
            $msg = 'Format tidak didukung. Gunakan JPG, PNG, atau WebP.';
            $msg_type = 'error';

        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $msg = 'Ukuran file terlalu besar. Maksimal 5 MB.';
            $msg_type = 'error';

        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = 'Upload gagal. Coba lagi.';
            $msg_type = 'error';

        } else {
            // Buat folder jika belum ada
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            // Hapus gambar lama kalau ada
            $old = $conn->prepare("SELECT gambar FROM fleet WHERE id = ?");
            $old->bind_param("i", $car_id);
            $old->execute();
            $old_row = $old->get_result()->fetch_assoc();
            if (!empty($old_row['gambar'])) {
                $old_path = UPLOAD_DIR . basename($old_row['gambar']);
                if (file_exists($old_path)) unlink($old_path);
            }

            // Nama file unik
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'car_' . $car_id . '_' . time() . '.' . strtolower($ext);
            $dest     = UPLOAD_DIR . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $url = UPLOAD_URL . $filename;
                $upd = $conn->prepare("UPDATE fleet SET gambar = ? WHERE id = ?");
                $upd->bind_param("si", $url, $car_id);
                $upd->execute();
                $msg = '✓ Gambar berhasil diupload.';
                $msg_type = 'success';
            } else {
                $msg = 'Gagal menyimpan file. Cek permission folder assets/cars/';
                $msg_type = 'error';
            }
        }
    }

    // Hapus gambar
    if ($_POST['action'] === 'hapus_gambar') {
        $car_id = (int)$_POST['car_id'];
        $sel = $conn->prepare("SELECT gambar FROM fleet WHERE id = ?");
        $sel->bind_param("i", $car_id);
        $sel->execute();
        $row = $sel->get_result()->fetch_assoc();
        if (!empty($row['gambar'])) {
            $path = UPLOAD_DIR . basename($row['gambar']);
            if (file_exists($path)) unlink($path);
        }
        $del = $conn->prepare("UPDATE fleet SET gambar = NULL WHERE id = ?");
        $del->bind_param("i", $car_id);
        $del->execute();
        $msg = '✓ Gambar dihapus.';
        $msg_type = 'success';
    }

    // Update status
    if ($_POST['action'] === 'update_status') {
        $car_id = (int)$_POST['car_id'];
        $status = $_POST['status'];
        $allowed_status = ['available','booked','maintenance'];
        if (in_array($status, $allowed_status)) {
            $upd = $conn->prepare("UPDATE fleet SET status = ? WHERE id = ?");
            $upd->bind_param("si", $status, $car_id);
            $upd->execute();
            $msg = '✓ Status berhasil diperbarui.';
            $msg_type = 'success';
        }
    }

    // Upload foto detail tambahan
    if ($_POST['action'] === 'upload_foto_detail' && isset($_FILES['foto_detail'])) {
        $fleet_id = (int)$_POST['fleet_id'];
        $caption = trim($_POST['caption'] ?? '');
        $file    = $_FILES['foto_detail'];
        $allowed = ['image/jpeg','image/jpg','image/png','image/webp'];

        if (!in_array($file['type'], $allowed)) {
            $msg = 'Format tidak didukung. Gunakan JPG, PNG, atau WebP.';
            $msg_type = 'error';
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $msg = 'Ukuran file terlalu besar. Maksimal 5 MB.';
            $msg_type = 'error';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = 'Upload gagal. Coba lagi.';
            $msg_type = 'error';
        } else {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'car_' . $fleet_id . '_detail_' . time() . '.' . strtolower($ext);
            $dest     = UPLOAD_DIR . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $url = UPLOAD_URL . $filename;
                // hitung urutan berikutnya
                $ord = $conn->prepare("
            SELECT COALESCE(MAX(urutan),0)+1 AS nx
            FROM fleet_photos
            WHERE fleet_id=?
        ");
        $ord->bind_param("i", $fleet_id);
        $ord->execute();
                $nx = $ord->get_result()->fetch_assoc()['nx'];
                $ins = $conn->prepare("
                INSERT INTO fleet_photos (fleet_id, foto_url, caption, urutan)
                VALUES (?,?,?,?)
            ");
            $ins->bind_param("issi", $fleet_id, $url, $caption, $nx);
                $ins->execute();
                $msg = '✓ Foto detail berhasil diupload.';
                $msg_type = 'success';
            } else {
                $msg = 'Gagal menyimpan file.';
                $msg_type = 'error';
            }
        }
    }

    // Hapus foto detail
    if ($_POST['action'] === 'hapus_foto_detail') {
        $photo_id = (int)$_POST['photo_id'];
        $sel = $conn->prepare("SELECT foto_url FROM fleet_photos WHERE id=?");
        $sel->bind_param("i", $photo_id); $sel->execute();
        $row = $sel->get_result()->fetch_assoc();
        if ($row) {
            $path = UPLOAD_DIR . basename($row['foto_url']);
            if (file_exists($path)) unlink($path);
            $del = $conn->prepare("DELETE FROM fleet_photos WHERE id=?");
            $del->bind_param("i", $photo_id); $del->execute();
            $msg = '✓ Foto dihapus.'; $msg_type = 'success';
        }
    }
}

// ── Ambil semua data fleet ───────────────────────────────
$result = $conn->query("SELECT * FROM fleet ORDER BY urutan ASC, id ASC");
$cars   = $result->fetch_all(MYSQLI_ASSOC);

$kategori_label = [
    'sportscar' => 'SPORTS CAR',
    'suv'       => 'SUV',
    'electric'  => 'ELECTRIC',
    'classic'   => 'CLASSIC',
];
$status_color = [
    'available'   => '#4caf50',
    'booked'      => '#ff6b6b',
    'maintenance' => '#ffb700',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Fleet — Porsche Luxe Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Oswald:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../stylecss.css">
    <style>
        /* ── Admin Layout ── */
        body { background:#000; }

        .admin-topbar {
            background:#050505;
            border-bottom:1px solid #1a1a1a;
            padding:16px 5%;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        .admin-topbar-left { display:flex; align-items:center; gap:20px; }
        .admin-badge {
            background:#1a1200;
            border:1px solid #3a2e00;
            color:#ffb700;
            font-size:0.65rem;
            font-weight:800;
            letter-spacing:2px;
            padding:4px 12px;
        }
        .admin-user {
            color:#666;
            font-size:0.75rem;
            letter-spacing:1px;
        }
        .admin-user span { color:#fff; }
        .btn-logout {
            background:transparent;
            color:#666;
            border:1px solid #222;
            padding:8px 20px;
            font-family:'Montserrat',sans-serif;
            font-size:0.7rem;
            font-weight:800;
            letter-spacing:1px;
            cursor:pointer;
            transition:all 0.2s;
            text-decoration:none;
        }
        .btn-logout:hover { border-color:#ff4444; color:#ff4444; }

        /* ── Page header ── */
        .admin-header {
            padding:50px 5% 30px;
            border-bottom:1px solid #111;
        }
        .admin-header h1 {
            font-family:'Oswald',sans-serif;
            font-size:2.5rem;
            font-style:italic;
            color:#fff;
        }
        .admin-header h1 span { color:#ffb700; }
        .admin-header p { color:#555; font-size:0.8rem; letter-spacing:1px; margin-top:8px; }

        /* ── Flash message ── */
        .flash {
            margin:20px 5%;
            padding:14px 20px;
            font-size:0.8rem;
            font-weight:700;
            letter-spacing:0.5px;
            border:1px solid;
        }
        .flash.success { background:#0a1a0a; color:#4caf50; border-color:#1e3e1e; }
        .flash.error   { background:#1a0a0a; color:#ff6b6b; border-color:#3e1e1e; }

        /* ── Cars Table/Grid ── */
        .admin-grid {
            padding:30px 5% 60px;
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:2px;
        }

        .admin-car-row {
            background:#050505;
            border:1px solid #111;
            display:flex;
            gap:0;
            overflow:hidden;
            transition:border-color 0.2s;
        }
        .admin-car-row:hover { border-color:#222; }

        /* Thumbnail kiri */
        .admin-thumb {
            width:180px;
            min-height:130px;
            flex-shrink:0;
            background:#080808;
            border-right:1px solid #111;
            position:relative;
            overflow:hidden;
            display:flex;
            align-items:center;
            justify-content:center;
        }
        .admin-thumb img {
            width:100%;
            height:100%;
            object-fit:cover;
        }
        .thumb-empty {
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            gap:8px;
            color:#2a2a2a;
            font-size:0.65rem;
            letter-spacing:1.5px;
            font-weight:700;
            text-align:center;
            padding:10px;
        }
        .thumb-empty svg { opacity:0.3; }
        .thumb-overlay {
            position:absolute;
            inset:0;
            background:rgba(0,0,0,0.6);
            display:flex;
            align-items:center;
            justify-content:center;
            opacity:0;
            transition:opacity 0.2s;
        }
        .admin-thumb:hover .thumb-overlay { opacity:1; }
        .thumb-overlay label {
            background:#ffb700;
            color:#000;
            font-size:0.65rem;
            font-weight:800;
            letter-spacing:1px;
            padding:8px 14px;
            cursor:pointer;
        }

        /* Info kanan */
        .admin-car-info {
            flex:1;
            padding:16px 18px;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            gap:10px;
        }
        .admin-car-top { display:flex; justify-content:space-between; align-items:flex-start; }
        .admin-car-name {
            font-family:'Oswald',sans-serif;
            font-size:0.95rem;
            font-style:italic;
            color:#fff;
        }
        .admin-car-year { color:#444; font-size:0.65rem; letter-spacing:2px; display:block; margin-bottom:3px; }
        .admin-kat {
            font-size:0.58rem;
            font-weight:800;
            letter-spacing:1px;
            color:#555;
            border:1px solid #1e1e1e;
            padding:2px 8px;
        }

        .admin-specs {
            display:flex;
            gap:16px;
        }
        .admin-spec { font-size:0.68rem; color:#555; }
        .admin-spec strong { color:#999; display:block; font-size:0.6rem; letter-spacing:1px; }

        .admin-actions {
            display:flex;
            gap:8px;
            align-items:center;
            flex-wrap:wrap;
        }

        /* Upload form tersembunyi */
        .upload-input { display:none; }

        .btn-admin {
            background:transparent;
            font-family:'Montserrat',sans-serif;
            font-size:0.65rem;
            font-weight:800;
            letter-spacing:1px;
            padding:7px 14px;
            cursor:pointer;
            transition:all 0.2s;
            border:1px solid #222;
            color:#666;
        }
        .btn-admin:hover { border-color:#fff; color:#fff; }
        .btn-upload-label {
            display:inline-block;
            background:#ffb700;
            color:#000;
            font-family:'Montserrat',sans-serif;
            font-size:0.65rem;
            font-weight:800;
            letter-spacing:1px;
            padding:7px 14px;
            cursor:pointer;
            border:none;
            transition:background 0.2s;
        }
        .btn-upload-label:hover { background:#e6a500; }
        .btn-hapus {
            background:transparent;
            color:#ff4444;
            border:1px solid #3e0000;
            font-family:'Montserrat',sans-serif;
            font-size:0.65rem;
            font-weight:800;
            letter-spacing:1px;
            padding:7px 14px;
            cursor:pointer;
            transition:all 0.2s;
        }
        .btn-hapus:hover { background:#1a0000; }

        /* Status select */
        .status-select {
            background:#0a0a0a;
            border:1px solid #1e1e1e;
            color:#888;
            font-family:'Montserrat',sans-serif;
            font-size:0.65rem;
            font-weight:700;
            letter-spacing:1px;
            padding:7px 10px;
            cursor:pointer;
            outline:none;
        }
        .status-dot {
            display:inline-block;
            width:6px; height:6px;
            border-radius:50%;
            margin-right:5px;
        }

        /* Progress bar upload */
        .upload-progress {
            display:none;
            height:2px;
            background:#1a1a1a;
            position:absolute;
            bottom:0;
            left:0;
            right:0;
        }
        .upload-progress-bar {
            height:100%;
            background:#ffb700;
            width:0;
            transition:width 0.3s;
        }

        .car-id-label {
            color:#222;
            font-size:0.6rem;
            letter-spacing:1px;
        }

        .link-fleet {
            display:inline-flex;
            align-items:center;
            gap:8px;
            color:#444;
            text-decoration:none;
            font-size:0.7rem;
            font-weight:700;
            letter-spacing:1px;
            border:1px solid #1a1a1a;
            padding:8px 18px;
            transition:all 0.2s;
        }
        .link-fleet:hover { color:#fff; border-color:#333; }

        /* ── Detail Photos ── */
        .detail-photos-section { border-top: 1px solid #111; margin-top: 14px; padding-top: 14px; }
        .detail-photos-title { font-size: 0.58rem; font-weight: 800; letter-spacing: 2px; color: #444; margin-bottom: 10px; }
        .detail-photos-grid { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-start; }

        .detail-photo-thumb {
            position: relative;
            width: 90px;
            aspect-ratio: 5 / 6;
            background: #0a0a0a;
            border: 1px solid #1a1a1a;
            overflow: hidden;
            flex-shrink: 0;
        }
        .detail-photo-thumb img {
            width: 100%; height: 100%; object-fit: cover; display: block;
        }
        .detail-photo-overlay {
            position: absolute; inset: 0;
            background: rgba(0,0,0,0.6);
            display: flex; align-items: flex-start; justify-content: flex-end;
            opacity: 0; transition: opacity 0.2s;
            padding: 5px;
        }
        .detail-photo-thumb:hover .detail-photo-overlay { opacity: 1; }
        .detail-photo-del {
            background: #ff4444; color: #fff; border: none;
            width: 22px; height: 22px; font-size: 0.65rem;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            font-weight: 800; line-height: 1;
        }
        .detail-photo-del:hover { background: #cc0000; }
        .detail-photo-caption {
            position: absolute; bottom: 0; left: 0; right: 0;
            background: rgba(0,0,0,0.75);
            font-size: 0.55rem; color: #aaa; padding: 3px 5px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .detail-photo-add-form {
            display: flex; flex-direction: column; gap: 6px; align-items: center;
        }
        .detail-photo-add-btn {
            width: 90px;
            aspect-ratio: 5 / 6;
            background: #0a0a0a;
            border: 1px dashed #252525;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 6px; cursor: pointer;
            color: #333;
            font-size: 0.55rem; font-weight: 800; letter-spacing: 1.5px;
            text-align: center; transition: border-color 0.2s, color 0.2s;
        }
        .detail-photo-add-btn:hover { border-color: #ffb700; color: #ffb700; }
        .detail-photo-caption-input {
            width: 90px;
            background: transparent;
            border: 1px solid #1a1a1a;
            color: #888;
            padding: 5px 7px;
            font-size: 0.58rem;
            font-family: 'Montserrat', sans-serif;
            outline: none;
        }
        .detail-photo-caption-input:focus { border-color: #ffb700; }
        .detail-photo-caption-input::placeholder { color: #2a2a2a; }
        .detail-photo-item { position: relative; width: 90px; flex-shrink: 0; }
        .detail-photo-item img { width: 90px; height: 60px; object-fit: cover; display: block; border: 1px solid #1a1a1a; }
        .photo-caption { display: block; font-size: 0.52rem; color: #555; letter-spacing: 1px; margin-top: 3px; text-align: center; }
        .photo-delete-form { position: absolute; top: 3px; right: 3px; }
        .btn-photo-delete { background: #1a0000; border: 1px solid #3e0000; color: #ff4444; font-size: 0.6rem; font-weight: 800; width: 20px; height: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; line-height: 1; }
        .btn-photo-delete:hover { background: #3e0000; }
        .detail-photo-upload { display: flex; }
        .detail-photo-add { width: 90px; height: 60px; border: 1px dashed #222; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; cursor: pointer; color: #333; font-size: 0.52rem; letter-spacing: 1.5px; font-weight: 700; transition: all 0.2s; }
        .detail-photo-add:hover { border-color: #ffb700; color: #ffb700; }
    </style>
    <link rel="stylesheet" href="../responsive.css">
</head>
<body>

<!-- TOP BAR ADMIN -->
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <img src="../assets/webLogo.png" alt="Logo" style="height:32px;width:auto;">
        <span class="admin-badge">ADMIN PANEL</span>
        <span class="admin-user">Logged in as <span><?php echo htmlspecialchars($_SESSION['admin_email'] ?? 'Admin'); ?></span></span>
    </div>
    <div style="display:flex;gap:12px;align-items:center;">
        <a href="../Fleet/fleet.php" class="link-fleet">← VIEW FLEET</a>
        <a href="admin-orders.php" class="link-fleet">VIEW ORDERS</a>
        <a href="../Login/logout.php" class="btn-logout">LOGOUT</a>
    </div>
</div>

<!-- PAGE HEADER -->
<div class="admin-header">
    <h1>MANAGE <span>FLEET</span></h1>
    <p>Upload, replace, or remove images for each vehicle in the stable. Changes are reflected immediately on the public fleet page.</p>
</div>

<!-- FLASH MESSAGE -->
<?php if ($msg): ?>
<div class="flash <?php echo $msg_type; ?>"><?php echo $msg; ?></div>
<?php endif; ?>

<!-- CARS GRID -->
<div class="admin-grid">
<?php foreach ($cars as $car): ?>
    <div class="admin-car-row">

        <!-- THUMBNAIL -->
        <form method="POST" enctype="multipart/form-data" class="admin-upload-form" style="position:relative;">
            <input type="hidden" name="action" value="upload_gambar">
            <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
            <input type="file" name="gambar" id="file_<?php echo $car['id']; ?>"
                   class="upload-input" accept="image/jpeg,image/png,image/webp"
                   onchange="this.form.submit()">

            <div class="admin-thumb">
                <?php if (!empty($car['gambar']) && app_file_exists($car['gambar'])): ?>
                    <img src="<?php echo htmlspecialchars(app_asset($car['gambar'])); ?>?t=<?php echo time(); ?>"
                         alt="<?php echo htmlspecialchars($car['nama']); ?>">
                <?php else: ?>
                    <div class="thumb-empty">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <path d="M21 15l-5-5L5 21"/>
                        </svg>
                        NO IMAGE
                    </div>
                <?php endif; ?>

                <div class="thumb-overlay">
                    <label for="file_<?php echo $car['id']; ?>" class="thumb-overlay-label">
                        <?php echo !empty($car['gambar']) ? 'REPLACE' : 'UPLOAD'; ?>
                    </label>
                </div>

                <div class="upload-progress" id="prog_<?php echo $car['id']; ?>">
                    <div class="upload-progress-bar"></div>
                </div>
            </div>
        </form>

        <!-- INFO -->
        <div class="admin-car-info">
            <div class="admin-car-top">
                <div>
                    <span class="admin-car-year"><?php echo $car['tahun']; ?></span>
                    <div class="admin-car-name"><?php echo htmlspecialchars($car['nama']); ?></div>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:5px;">
                    <span class="admin-kat"><?php echo $kategori_label[$car['kategori']] ?? $car['kategori']; ?></span>
                    <span class="car-id-label">#<?php echo str_pad($car['id'],3,'0',STR_PAD_LEFT); ?></span>
                </div>
            </div>

            <div class="admin-specs">
                <div class="admin-spec"><strong>POWER</strong><?php echo htmlspecialchars($car['tenaga']); ?></div>
                <div class="admin-spec"><strong>0-100</strong><?php echo htmlspecialchars($car['akselerasi']); ?></div>
                <div class="admin-spec"><strong>PRICE</strong>IDR <?php echo number_format($car['harga_hari'],0,',','.'); ?>/day</div>
            </div>

            <!-- ACTIONS ROW -->
            <div class="admin-actions">
                <!-- Upload button -->
                <label for="file_<?php echo $car['id']; ?>" class="btn-upload-label">
                    <?php echo !empty($car['gambar']) ? '↑ REPLACE IMG' : '↑ UPLOAD IMG'; ?>
                </label>

                <!-- Hapus gambar -->
                <?php if (!empty($car['gambar'])): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus gambar ini?')">
                    <input type="hidden" name="action" value="hapus_gambar">
                    <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                    <button type="submit" class="btn-hapus">✕ HAPUS</button>
                </form>
                <?php endif; ?>

                <!-- Status -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                    <select name="status" class="status-select" onchange="this.form.submit()">
                        <option value="available"    <?php echo $car['status']==='available'    ? 'selected':''; ?>>● AVAILABLE</option>
                        <option value="booked"       <?php echo $car['status']==='booked'       ? 'selected':''; ?>>● ON BOOKING</option>
                        <option value="maintenance"  <?php echo $car['status']==='maintenance'  ? 'selected':''; ?>>● MAINTENANCE</option>
                    </select>
                </form>
            </div>

            <!-- ══ DETAIL PHOTOS ══ -->
            <div class="detail-photos-section">
                <p class="detail-photos-title">■ DETAIL PHOTOS (GALLERY)</p>

                <!-- Existing photos -->
                <?php
                $ph = $conn->prepare("SELECT * FROM fleet_photos WHERE fleet_id = ? ORDER BY urutan ASC");
                $ph->bind_param("i", $car['id']); $ph->execute();
                $photos = $ph->get_result()->fetch_all(MYSQLI_ASSOC);
                ?>
                <div class="detail-photos-grid">
                    <?php foreach ($photos as $ph_row): ?>
                    <div class="detail-photo-thumb">
                        <?php if (app_file_exists($ph_row['foto_url'])): ?>
                        <img src="<?php echo htmlspecialchars(app_asset($ph_row['foto_url'])); ?>?t=<?php echo time(); ?>" alt="Detail photo">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#333;font-size:0.55rem;">MISSING</div>
                        <?php endif; ?>
                        <div class="detail-photo-overlay">
                            <form method="POST" style="margin:0;" onsubmit="return confirm('Hapus foto ini?')">
                                <input type="hidden" name="action" value="hapus_foto_detail">
                                <input type="hidden" name="photo_id" value="<?php echo $ph_row['id']; ?>">
                                <button type="submit" class="detail-photo-del">✕</button>
                            </form>
                        </div>
                        <?php if (!empty($ph_row['caption'])): ?>
                        <div class="detail-photo-caption"><?php echo htmlspecialchars($ph_row['caption']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>

                    <!-- Add new photo slot -->
                    <form method="POST" enctype="multipart/form-data" class="detail-photo-add-form">
                        <input type="hidden" name="action" value="upload_foto_detail">
                        <input type="hidden" name="fleet_id" value="<?php echo $car['id']; ?>">
                        <input type="file" name="foto_detail" id="dphoto_<?php echo $car['id']; ?>"
                               class="upload-input" accept="image/jpeg,image/png,image/webp"
                               onchange="this.form.submit()">
                        <input type="text" name="caption" placeholder="Caption (optional)"
                               class="detail-photo-caption-input" id="dpcap_<?php echo $car['id']; ?>">
                        <label for="dphoto_<?php echo $car['id']; ?>" class="detail-photo-add-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            ADD PHOTO
                        </label>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
</div>

</body>
</html>