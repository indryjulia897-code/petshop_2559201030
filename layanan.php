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
$edit_layanan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $tarif_raw    = trim($_POST['tarif'] ?? '');

            if ($id_layanan === '' || $nama_layanan === '' || $tarif_raw === '') {
                $message = "Semua field wajib diisi!";
            } elseif (!is_numeric($tarif_raw) || (float)$tarif_raw < 0) {
                $message = "Tarif harus berupa angka valid!";
            } elseif (mb_strlen($id_layanan) > 10 || mb_strlen($nama_layanan) > 50) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $tarif = (float)$tarif_raw;

                $cek = $koneksi->prepare("SELECT id_layanan FROM tbl_layanan_030 WHERE id_layanan = ?");
                $cek->bind_param("s", $id_layanan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Layanan sudah terdaftar!";
                    $cek->close();
                } else {
                    $cek->close();
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_layanan_030 (id_layanan, `nama-layanan`, tarif) VALUES (?, ?, ?)"
                    );
                    $stmt->bind_param("ssd", $id_layanan, $nama_layanan, $tarif);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: layanan.php?success=1");
                    exit();
                }
            }
        }

        if ($aksi === 'update') {
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $tarif_raw    = trim($_POST['tarif'] ?? '');

            if ($id_layanan === '' || $nama_layanan === '' || $tarif_raw === '') {
                $message = "Semua field wajib diisi!";
            } elseif (!is_numeric($tarif_raw) || (float)$tarif_raw < 0) {
                $message = "Tarif harus berupa angka valid!";
            } elseif (mb_strlen($id_layanan) > 10 || mb_strlen($nama_layanan) > 50) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $tarif = (float)$tarif_raw;

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_layanan_030 SET `nama-layanan` = ?, tarif = ? WHERE id_layanan = ?"
                );
                $stmt->bind_param("sds", $nama_layanan, $tarif, $id_layanan);
                $stmt->execute();
                $stmt->close();

                header("Location: layanan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_layanan = trim($_POST['id_layanan'] ?? '');
            if ($id_layanan !== '') {
                $stmt = $koneksi->prepare("DELETE FROM tbl_layanan_030 WHERE id_layanan = ?");
                $stmt->bind_param("s", $id_layanan);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: layanan.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Layanan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $id_edit = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT id_layanan, `nama-layanan` AS nama_layanan, tarif FROM tbl_layanan_030 WHERE id_layanan = ?"
    );
    $stmt->bind_param("s", $id_edit);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_layanan = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_layanan) {
        $message = "Data layanan tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_layanan, `nama-layanan` AS nama_layanan, tarif FROM tbl_layanan_030 ORDER BY id_layanan ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data layanan berhasil ditambahkan!',
    '2' => 'Data layanan berhasil diperbarui!',
    '3' => 'Data layanan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Layanan - Petshop</title>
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
        <h2>🐾 PETSHOP</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="pemilik.php">👤 Data Pemilik</a>
        <a href="petugas.php">🧑‍⚕️ Data Petugas</a>
        <a href="hewan.php">🐶 Data Hewan</a>
        <a href="kandang.php">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php" class="active">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>✂️ Data Layanan</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="layanan.php">
            <h3><?= $edit_layanan ? "✏️ Edit Data Layanan" : "➕ Tambah Data Layanan"; ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_layanan ? 'update' : 'create'; ?>">

            <label>ID Layanan:</label>
            <input type="text"
                   name="id_layanan"
                   maxlength="10"
                   placeholder="Contoh: LY01"
                   value="<?= aman($edit_layanan['id_layanan'] ?? ''); ?>"
                   <?= $edit_layanan ? 'readonly' : ''; ?>
                   required>

            <label>Nama Layanan:</label>
            <input type="text"
                   name="nama_layanan"
                   maxlength="50"
                   placeholder="Contoh: Grooming_sehat/mandi"
                   value="<?= aman($edit_layanan['nama_layanan'] ?? ''); ?>"
                   required>

            <label>Tarif:</label>
            <input type="number"
                   name="tarif"
                   min="0"
                   step="any"
                   placeholder="Contoh: 45000"
                   value="<?= aman($edit_layanan['tarif'] ?? ''); ?>"
                   required>

            <button type="submit"><?= $edit_layanan ? "💾 Update" : "✅ Tambah"; ?></button>
            <?php if ($edit_layanan): ?>
                <a href="layanan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Layanan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Layanan</th>
                    <th>Nama Layanan</th>
                    <th>Tarif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_layanan']); ?></td>
                        <td><?= aman($row['nama_layanan']); ?></td>
                        <td>Rp <?= number_format((float)$row['tarif'], 0, ',', '.'); ?></td>
                        <td>
                            <a href="layanan.php?edit=<?= urlencode($row['id_layanan']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="layanan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data layanan ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_layanan" value="<?= aman($row['id_layanan']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">Belum ada data layanan.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <footer>
        <p>© 2026 My Website. All rights reserved.</p>
        <p>
            <a href="#" target="_blank">Instagram</a>
            <a href="#" target="_blank">Tiktok</a>
            <a href="#" target="_blank">youtube</a>
        </p>
        <p>Contact: <a href="mailto:indryjulia897@gmail.com">indryjulia897@gmail.com</a></p>
    </footer>
</body>
</html>