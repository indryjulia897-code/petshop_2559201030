<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}
if (!isset($koneksi) && isset($mysqli)) {
    $koneksi = $mysqli;
}
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}
$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_pembayaran = null;

// Ambil daftar id_penitipan untuk Foreign Key
$penitipan_list = [];
$res_penitipan = $koneksi->query(
    "SELECT id_penitipan FROM tbl_penitipan_030 ORDER BY id_penitipan ASC"
);
if ($res_penitipan) {
    while ($p = $res_penitipan->fetch_assoc()) {
        $penitipan_list[] = $p['id_penitipan'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_pembayaran     = trim($_POST['id_pembayaran'] ?? '');
            $id_penitipan      = trim($_POST['id_penitipan'] ?? '');
            $tgl_pembayaran    = trim($_POST['tgl_pembayaran'] ?? '');
            $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? '');
            $status_pembayaran = trim($_POST['status_pembayaran'] ?? '');

            if (
                $id_pembayaran === '' ||
                $id_penitipan === '' ||
                $tgl_pembayaran === '' ||
                $metode_pembayaran === '' ||
                $status_pembayaran === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_pembayaran)) {
                $message = "Format tanggal pembayaran tidak valid!";
            } elseif (
                mb_strlen($id_pembayaran) > 10 ||
                mb_strlen($id_penitipan) > 10 ||
                mb_strlen($metode_pembayaran) > 30 ||
                mb_strlen($status_pembayaran) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $cek_fk = $koneksi->prepare("SELECT id_penitipan FROM tbl_penitipan_030 WHERE id_penitipan = ?");
                $cek_fk->bind_param("s", $id_penitipan);
                $cek_fk->execute();
                $cek_fk->store_result();

                if ($cek_fk->num_rows === 0) {
                    $message = "ID Penitipan tidak ditemukan di tbl_penitipan_030!";
                    $cek_fk->close();
                } else {
                    $cek_fk->close();

                    $cek = $koneksi->prepare("SELECT id_pembayaran FROM tbl_pembayaran_030 WHERE id_pembayaran = ?");
                    $cek->bind_param("s", $id_pembayaran);
                    $cek->execute();
                    $cek->store_result();

                    if ($cek->num_rows > 0) {
                        $message = "ID Pembayaran sudah terdaftar!";
                        $cek->close();
                    } else {
                        $cek->close();
                        $stmt = $koneksi->prepare(
                            "INSERT INTO tbl_pembayaran_030 (id_pembayaran, id_penitipan, tgl_pembayaran, metode_pembayaran, status_pembayaran) VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param("sssss", $id_pembayaran, $id_penitipan, $tgl_pembayaran, $metode_pembayaran, $status_pembayaran);
                        $stmt->execute();
                        $stmt->close();

                        header("Location: pembayaran.php?success=1");
                        exit();
                    }
                }
            }
        }

        if ($aksi === 'update') {
            $id_pembayaran     = trim($_POST['id_pembayaran'] ?? '');
            $id_penitipan      = trim($_POST['id_penitipan'] ?? '');
            $tgl_pembayaran    = trim($_POST['tgl_pembayaran'] ?? '');
            $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? '');
            $status_pembayaran = trim($_POST['status_pembayaran'] ?? '');

            if (
                $id_pembayaran === '' ||
                $id_penitipan === '' ||
                $tgl_pembayaran === '' ||
                $metode_pembayaran === '' ||
                $status_pembayaran === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_pembayaran)) {
                $message = "Format tanggal pembayaran tidak valid!";
            } elseif (
                mb_strlen($id_pembayaran) > 10 ||
                mb_strlen($id_penitipan) > 10 ||
                mb_strlen($metode_pembayaran) > 30 ||
                mb_strlen($status_pembayaran) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $cek_fk = $koneksi->prepare("SELECT id_penitipan FROM tbl_penitipan_030 WHERE id_penitipan = ?");
                $cek_fk->bind_param("s", $id_penitipan);
                $cek_fk->execute();
                $cek_fk->store_result();

                if ($cek_fk->num_rows === 0) {
                    $message = "ID Penitipan tidak ditemukan di tbl_penitipan_030!";
                    $cek_fk->close();
                } else {
                    $cek_fk->close();
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_pembayaran_030 SET id_penitipan = ?, tgl_pembayaran = ?, metode_pembayaran = ?, status_pembayaran = ? WHERE id_pembayaran = ?"
                    );
                    $stmt->bind_param("sssss", $id_penitipan, $tgl_pembayaran, $metode_pembayaran, $status_pembayaran, $id_pembayaran);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: pembayaran.php?success=2");
                    exit();
                }
            }
        }

        if ($aksi === 'delete') {
            $id_pembayaran = trim($_POST['id_pembayaran'] ?? '');
            if ($id_pembayaran !== '') {
                $stmt = $koneksi->prepare("DELETE FROM tbl_pembayaran_030 WHERE id_pembayaran = ?");
                $stmt->bind_param("s", $id_pembayaran);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: pembayaran.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID Penitipan tidak valid (Foreign Key gagal).";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Pembayaran sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $id_edit = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT id_pembayaran, id_penitipan, tgl_pembayaran, metode_pembayaran, status_pembayaran FROM tbl_pembayaran_030 WHERE id_pembayaran = ?"
    );
    $stmt->bind_param("s", $id_edit);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_pembayaran = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_pembayaran) {
        $message = "Data pembayaran tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT p.id_pembayaran, p.id_penitipan, p.tgl_pembayaran, p.metode_pembayaran, p.status_pembayaran
     FROM tbl_pembayaran_030 p
     LEFT JOIN tbl_penitipan_030 t ON p.id_penitipan = t.id_penitipan
     ORDER BY p.id_pembayaran ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data pembayaran berhasil ditambahkan!',
    '2' => 'Data pembayaran berhasil diperbarui!',
    '3' => 'Data pembayaran berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
$selected_penitipan = $_POST['id_penitipan'] ?? ($edit_pembayaran['id_penitipan'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran - Petshop</title>
    <link rel="stylesheet" href="css/style_theme-<?= aman($theme); ?>.css">
    <link rel="stylesheet" href="styleibu.css">
</head>
<body>
    <header>
        <h1>INDRY PETCARE</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="pemilik.php">Data Pemilik</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hewan.php">Data Peliharaan</a></li>
                <li><a href="kandang.php">Data Kandang</a></li>
                <li><a href="penitipan.php">Data Penitipan</a></li>
                <li><a href="pelayanan.php">Data Layanan</a></li>
                <li><a href="detail_layanan.php">Detail Layanan</a></li>
                <li><a href="pembayaran.php">Data Pembayaran</a></li>
            </ul>
        </nav>
    </header>

    <div class="sidebar">
        <h2>PETSHOP</h2>
      
    <a href="index.php">🏠 Dashboard</a>
    <a href="pemilik.php">👤 Data Pemilik</a>
    <a href="hewan.php" >🐶 Data Hewan</a>
    <a href="kandang.php">🏠 Data Kandang</a>
    <a href="penitipan.php">📋 Data Penitipan</a>
    <a href="layanan.php">✂️ Data Layanan</a>
    <a href="detail_layanan.php">📑 Detail Layanan</a>
    <a href="pembayaran.php" class="active">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>Data Pembayaran</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="pembayaran.php">
            <h3><?= $edit_pembayaran ? "Edit Data Pembayaran" : "Tambah Data Pembayaran"; ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_pembayaran ? 'update' : 'create'; ?>">

            <label>ID Pembayaran:</label>
            <input type="text"
                   name="id_pembayaran"
                   maxlength="10"
                   placeholder="Contoh: BY06"
                   value="<?= aman($_POST['id_pembayaran'] ?? ($edit_pembayaran['id_pembayaran'] ?? '')); ?>"
                   <?= $edit_pembayaran ? 'readonly' : ''; ?>
                   required>

            <label>ID Penitipan:</label>
            <select name="id_penitipan" required>
                <option value="">-- Pilih ID Penitipan --</option>
                <?php foreach ($penitipan_list as $id_p): ?>
                    <option value="<?= aman($id_p); ?>" <?= $selected_penitipan === $id_p ? 'selected' : ''; ?>>
                        <?= aman($id_p); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Tanggal Pembayaran:</label>
            <input type="date"
                   name="tgl_pembayaran"
                   value="<?= aman($_POST['tgl_pembayaran'] ?? ($edit_pembayaran['tgl_pembayaran'] ?? '')); ?>"
                   required>

            <label>Metode Pembayaran:</label>
            <input type="text"
                   name="metode_pembayaran"
                   maxlength="30"
                   placeholder="Contoh: qris / debit / tunai / e_wallet"
                   value="<?= aman($_POST['metode_pembayaran'] ?? ($edit_pembayaran['metode_pembayaran'] ?? '')); ?>"
                   required>

            <label>Status Pembayaran:</label>
            <input type="text"
                   name="status_pembayaran"
                   maxlength="30"
                   placeholder="Contoh: sukses"
                   value="<?= aman($_POST['status_pembayaran'] ?? ($edit_pembayaran['status_pembayaran'] ?? '')); ?>"
                   required>

            <button type="submit"><?= $edit_pembayaran ? "Update" : "Tambah"; ?></button>
            <?php if ($edit_pembayaran): ?>
                <a href="pembayaran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>Daftar Pembayaran</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Pembayaran</th>
                    <th>ID Penitipan</th>
                    <th>Tanggal Pembayaran</th>
                    <th>Metode Pembayaran</th>
                    <th>Status Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_pembayaran']); ?></td>
                        <td><?= aman($row['id_penitipan']); ?></td>
                        <td><?= aman($row['tgl_pembayaran']); ?></td>
                        <td><?= aman($row['metode_pembayaran']); ?></td>
                        <td><?= aman($row['status_pembayaran']); ?></td>
                        <td>
                            <a href="pembayaran.php?edit=<?= urlencode($row['id_pembayaran']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="pembayaran.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_pembayaran" value="<?= aman($row['id_pembayaran']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Belum ada data pembayaran.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>

    <footer>
        <p>2026 My Website. All rights reserved.</p>
        <p>
            <a href="#" target="_blank">Instagram</a>
            <a href="#" target="_blank">Tiktok</a>
            <a href="#" target="_blank">youtube</a>
        </p>
        <p>Contact: <a href="mailto:indryjulia897@gmail.com">indryjulia897@gmail.com</a></p>
    </footer>
</body>
</html>