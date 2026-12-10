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
$edit_pemilik = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'create') {
            $id_pemilik = trim($_POST['id_pemilik'] ?? '');
            $nama_pemilik = trim($_POST['nama_pemilik'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            if ($id_pemilik === '' || $nama_pemilik === ''
                || $alamat === '' || $no_hp === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_pemilik) > 3 ||
                mb_strlen($nama_pemilik) > 25 ||
                mb_strlen($alamat) > 35 ||
                strlen($no_hp) > 13
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $cek = $koneksi->prepare(
                    "SELECT id_pemilik
                     FROM tbl_pemilik_030
                     WHERE id_pemilik = ?"
                );
                $cek->bind_param("s", $id_pemilik);
                $cek->execute();
                $cek->store_result();
                if ($cek->num_rows > 0) {
                    $message = "ID Pemilik sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pemilik_030(id_pemilik, nama_pemilik, alamat, no_hp)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssss",
                        $id_pemilik,
                        $nama_pemilik,
                        $alamat,
                        $no_hp
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: pemilik.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }
        if ($aksi === 'update') {
            $id_pemilik = trim($_POST['id_pemilik'] ?? '');
            $nama_pemilik = trim($_POST['nama_pemilik'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            if ($id_pemilik === '' || $nama_pemilik === ''
                || $alamat === '' || $no_hp === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_pemilik) > 3 ||
                mb_strlen($nama_pemilik) > 25 ||
                mb_strlen($alamat) > 35 ||
                strlen($no_hp) > 13
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_pemilik_030
                     SET nama_pemilik = ?,
                         alamat = ?,
                         no_hp = ?
                     WHERE id_pemilik = ?"
                );
                $stmt->bind_param(
                    "ssss",$nama_pemilik,$alamat,$no_hp,$id_pemilik);
                $stmt->execute();
                $stmt->close();
                header("Location: pemilik.php?success=2");
                exit();
            }
        }
        if ($aksi === 'delete') {
            $id_pemilik = trim($_POST['id_pemilik'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_pemilik_030 WHERE id_pemilik = ?");
            $stmt->bind_param("s", $id_pemilik);
            $stmt->execute();
            $stmt->close();
            header("Location: pemilik.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Pemilik sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}
if (isset($_GET['edit'])) {
    $id_pemilik = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_pemilik_030 WHERE id_pemilik = ?");
    $stmt->bind_param("s", $id_pemilik);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_pemilik = $result_edit->fetch_assoc();
    $stmt->close();
    if (!$edit_pemilik) {
        $message = "Data pemilik tidak ditemukan!";
    }
}
$result = $koneksi->query(
    "SELECT id_pemilik, nama_pemilik, alamat, no_hp
     FROM tbl_pemilik_030
     ORDER BY id_pemilik ASC"
);
$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);
$pesan_sukses = [
    '1' => 'Data pemilik berhasil ditambahkan!',
    '2' => 'Data pemilik berhasil diperbarui!',
    '3' => 'Data pemilik berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pemilik - Petshop</title>
    <link rel="stylesheet"
          href="css/style_theme-<?= aman($theme); ?>.css">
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
    <a href="pemilik.php" class="active">
        👤 Data Pemilik
    </a>
    <a href="hewan.php">🐶 Data Hewan</a>
    <a href="kandang.php">🏠 Data Kandang</a>
    <a href="penitipan.php">📋 Data Penitipan</a>
    <a href="layanan.php">✂️ Data Layanan</a>
    <a href="detail_layanan.php">📑 Detail Layanan</a>
    <a href="pembayaran.php">💳 Data Pembayaran</a>
</div>
<!-- pemilik.php (lanjutan dari baris 206) -->
<div class="container">
    <h2>👤 Data Pemilik Hewan</h2>
    <?php if ($message !== ''): ?>
        <div class="alert error">
            <?= aman($message); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($pesan_sukses[$success])): ?>
        <div class="alert success">
            <?= aman($pesan_sukses[$success]); ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="pemilik.php">
        <h3>
            <?= $edit_pemilik
                ? "✏️ Edit Data Pemilik"
                : "➕ Tambah Data Pemilik"; ?>
        </h3>
        <input type="hidden"
               name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">
        <input type="hidden"
               name="aksi"
               value="<?= $edit_pemilik ? 'update' : 'create'; ?>">
        <label>ID Pemilik:</label>
        <input type="text"
               name="id_pemilik"
               maxlength="3"
               placeholder="Contoh: P01"
               value="<?= aman($edit_pemilik['id_pemilik'] ?? ''); ?>"
               <?= $edit_pemilik ? 'readonly' : ''; ?>
               required>
        <label>Nama Pemilik:</label>
        <input type="text"
               name="nama_pemilik"
               maxlength="25"
               placeholder="Masukkan Nama Pemilik"
               value="<?= aman($edit_pemilik['nama_pemilik'] ?? ''); ?>"
               required>
        <label>Alamat:</label>
        <input type="text"
               name="alamat"
               maxlength="35"
               placeholder="Masukkan Alamat"
               value="<?= aman($edit_pemilik['alamat'] ?? ''); ?>"
               required>
        <label>No HP:</label>
        <input type="text"
               name="no_hp"
               maxlength="13"
               placeholder="Contoh: 081234567890"
               value="<?= aman($edit_pemilik['no_hp'] ?? ''); ?>"
               required>
        <button type="submit">
            <?= $edit_pemilik
                ? "💾 Update"
                : "✅ Tambah"; ?>
        </button>
        <?php if ($edit_pemilik): ?>
            <a href="pemilik.php" class="btn-cancel">
                Batal
            </a>
        <?php endif; ?>
    </form>

    <h3>📋 Daftar Pemilik Hewan</h3>
    <table>
        <thead>
            <tr>
                <th>ID Pemilik</th>
                <th>Nama Pemilik</th>
                <th>Alamat</th>
                <th>No HP</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?= aman($row['id_pemilik']); ?>
                    </td>
                    <td>
                        <?= aman($row['nama_pemilik']); ?>
                    </td>
                    <td>
                        <?= aman($row['alamat']); ?>
                    </td>
                    <td>
                        <?= aman($row['no_hp']); ?>
                    </td>
                    <td>
                        <a href="pemilik.php?edit=<?= urlencode($row['id_pemilik']); ?>"
                           class="btn-edit">
                            Edit
                        </a>
                        <form method="POST"
                              action="pemilik.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data pemilik ini?');">
                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">
                            <input type="hidden"
                                   name="aksi"
                                   value="delete">
                            <input type="hidden"
                                   name="id_pemilik"
                                   value="<?= aman($row['id_pemilik']); ?>">
                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" style="text-align:center;">
                    Belum ada data pemilik.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    <a href="index.php" class="btn-back">
        ⬅️ Kembali ke Dashboard
    </a>
</div>
    <footer>
        <p>© 2026 My Website. All rights reserved.</p>
        <p>
            <a href="#" target="_blank">Instagram</a>
            <a href="#" target="_blank">Tiktok</a>
            <a href="#" target="_blank">youtube</a>
        </p>
        <p>Contact: <a href="indryjulia897@gmail.com">indryjulia897@gmail.com</a></p>
    </footer>
</body>
</html>