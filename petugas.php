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
$edit_petugas = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_petugas   = trim($_POST['id_petugas'] ?? '');
            $nama_petugas = trim($_POST['nama_petugas'] ?? '');
            $no_hp        = trim($_POST['no_hp'] ?? '');
            $alamat       = trim($_POST['alamat'] ?? '');

            if ($id_petugas === '' || $nama_petugas === '' || $no_hp === '' || $alamat === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_petugas) > 4 ||
                mb_strlen($nama_petugas) > 25 ||
                mb_strlen($no_hp) > 13 ||
                mb_strlen($alamat) > 35
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $cek = $koneksi->prepare("SELECT id_petugas FROM tbl_petugas_030 WHERE id_petugas = ?");
                $cek->bind_param("s", $id_petugas);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Petugas sudah terdaftar!";
                    $cek->close();
                } else {
                    $cek->close();
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_petugas_030 (id_petugas, nama_petugas, no_hp, alamat) VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param("ssss", $id_petugas, $nama_petugas, $no_hp, $alamat);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: petugas.php?success=1");
                    exit();
                }
            }
        }

        if ($aksi === 'update') {
            $id_petugas   = trim($_POST['id_petugas'] ?? '');
            $nama_petugas = trim($_POST['nama_petugas'] ?? '');
            $no_hp        = trim($_POST['no_hp'] ?? '');
            $alamat       = trim($_POST['alamat'] ?? '');

            if ($id_petugas === '' || $nama_petugas === '' || $no_hp === '' || $alamat === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_petugas) > 4 ||
                mb_strlen($nama_petugas) > 25 ||
                mb_strlen($no_hp) > 13 ||
                mb_strlen($alamat) > 35
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_petugas_030 SET nama_petugas = ?, no_hp = ?, alamat = ? WHERE id_petugas = ?"
                );
                $stmt->bind_param("ssss", $nama_petugas, $no_hp, $alamat, $id_petugas);
                $stmt->execute();
                $stmt->close();

                header("Location: petugas.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_petugas = trim($_POST['id_petugas'] ?? '');
            if ($id_petugas !== '') {
                $stmt = $koneksi->prepare("DELETE FROM tbl_petugas_030 WHERE id_petugas = ?");
                $stmt->bind_param("s", $id_petugas);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: petugas.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Petugas sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $id_edit = trim($_GET['edit']);
    $stmt = $koneksi->prepare("SELECT id_petugas, nama_petugas, no_hp, alamat FROM tbl_petugas_030 WHERE id_petugas = ?");
    $stmt->bind_param("s", $id_edit);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_petugas = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_petugas) {
        $message = "Data petugas tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_petugas, nama_petugas, no_hp, alamat FROM tbl_petugas_030 ORDER BY id_petugas ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data petugas berhasil ditambahkan!',
    '2' => 'Data petugas berhasil diperbarui!',
    '3' => 'Data petugas berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas - Petshop</title>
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
        <a href="petugas.php" class="active">🧑‍⚕️ Data Petugas</a>
        <a href="hewan.php">🐶 Data Hewan</a>
        <a href="kandang.php">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>🧑‍⚕️ Data Petugas</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="petugas.php">
            <h3><?= $edit_petugas ? "✏️ Edit Data Petugas" : "➕ Tambah Data Petugas"; ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_petugas ? 'update' : 'create'; ?>">

            <label>ID Petugas:</label>
            <input type="text"
                   name="id_petugas"
                   maxlength="4"
                   placeholder="Contoh: PT01"
                   value="<?= aman($edit_petugas['id_petugas'] ?? ''); ?>"
                   <?= $edit_petugas ? 'readonly' : ''; ?>
                   required>

            <label>Nama Petugas:</label>
            <input type="text"
                   name="nama_petugas"
                   maxlength="25"
                   placeholder="Masukkan Nama Petugas"
                   value="<?= aman($edit_petugas['nama_petugas'] ?? ''); ?>"
                   required>

            <label>No HP:</label>
            <input type="text"
                   name="no_hp"
                   maxlength="13"
                   placeholder="Contoh: 081234567890"
                   value="<?= aman($edit_petugas['no_hp'] ?? ''); ?>"
                   required>

            <label>Alamat:</label>
            <input type="text"
                   name="alamat"
                   maxlength="35"
                   placeholder="Masukkan Alamat"
                   value="<?= aman($edit_petugas['alamat'] ?? ''); ?>"
                   required>

            <button type="submit"><?= $edit_petugas ? "💾 Update" : "✅ Tambah"; ?></button>
            <?php if ($edit_petugas): ?>
                <a href="petugas.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Petugas</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Petugas</th>
                    <th>Nama Petugas</th>
                    <th>No HP</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_petugas']); ?></td>
                        <td><?= aman($row['nama_petugas']); ?></td>
                        <td><?= aman($row['no_hp']); ?></td>
                        <td><?= aman($row['alamat']); ?></td>
                        <td>
                            <a href="petugas.php?edit=<?= urlencode($row['id_petugas']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="petugas.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data petugas ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_petugas" value="<?= aman($row['id_petugas']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Belum ada data petugas.</td>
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