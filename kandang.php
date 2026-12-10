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
$edit_kandang = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_kandang    = trim($_POST['id_kandang'] ?? '');
            $kode_kandang  = trim($_POST['kode_kandang'] ?? '');
            $kategori      = trim($_POST['kategori'] ?? '');
            $kapasitas_raw = trim($_POST['kapasitas'] ?? '');
            $tarif_raw     = trim($_POST['tarif_perhari'] ?? '');

            if (
                $id_kandang === '' ||
                $kode_kandang === '' ||
                $kategori === '' ||
                $kapasitas_raw === '' ||
                $tarif_raw === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                !ctype_digit($kapasitas_raw) ||
                (int)$kapasitas_raw <= 0 ||
                !is_numeric($tarif_raw) ||
                (float)$tarif_raw < 0
            ) {
                $message = "Kapasitas harus berupa angka bulat positif dan tarif perhari harus berupa angka valid!";
            } elseif (
                mb_strlen($id_kandang) > 10 ||
                mb_strlen($kode_kandang) > 10 ||
                mb_strlen($kategori) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $kapasitas = (int)$kapasitas_raw;
                $tarif_perhari = (float)$tarif_raw;

                $cek = $koneksi->prepare("SELECT id_kandang FROM tbl_kandang_030 WHERE id_kandang = ?");
                $cek->bind_param("s", $id_kandang);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Kandang sudah terdaftar!";
                    $cek->close();
                } else {
                    $cek->close();
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_kandang_030 (id_kandang, kode_kandang, kategori, kapasitas, tarif_perhari) VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("sssid", $id_kandang, $kode_kandang, $kategori, $kapasitas, $tarif_perhari);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: kandang.php?success=1");
                    exit();
                }
            }
        }

        if ($aksi === 'update') {
            $id_kandang    = trim($_POST['id_kandang'] ?? '');
            $kode_kandang  = trim($_POST['kode_kandang'] ?? '');
            $kategori      = trim($_POST['kategori'] ?? '');
            $kapasitas_raw = trim($_POST['kapasitas'] ?? '');
            $tarif_raw     = trim($_POST['tarif_perhari'] ?? '');

            if (
                $id_kandang === '' ||
                $kode_kandang === '' ||
                $kategori === '' ||
                $kapasitas_raw === '' ||
                $tarif_raw === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                !ctype_digit($kapasitas_raw) ||
                (int)$kapasitas_raw <= 0 ||
                !is_numeric($tarif_raw) ||
                (float)$tarif_raw < 0
            ) {
                $message = "Kapasitas harus berupa angka bulat positif dan tarif perhari harus berupa angka valid!";
            } elseif (
                mb_strlen($id_kandang) > 10 ||
                mb_strlen($kode_kandang) > 10 ||
                mb_strlen($kategori) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $kapasitas = (int)$kapasitas_raw;
                $tarif_perhari = (float)$tarif_raw;

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_kandang_030 SET kode_kandang = ?, kategori = ?, kapasitas = ?, tarif_perhari = ? WHERE id_kandang = ?"
                );
                $stmt->bind_param("ssids", $kode_kandang, $kategori, $kapasitas, $tarif_perhari, $id_kandang);
                $stmt->execute();
                $stmt->close();

                header("Location: kandang.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_kandang = trim($_POST['id_kandang'] ?? '');
            if ($id_kandang !== '') {
                $stmt = $koneksi->prepare("DELETE FROM tbl_kandang_030 WHERE id_kandang = ?");
                $stmt->bind_param("s", $id_kandang);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: kandang.php?success=3");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Kandang sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $id_edit = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT id_kandang, kode_kandang, kategori, kapasitas, tarif_perhari FROM tbl_kandang_030 WHERE id_kandang = ?"
    );
    $stmt->bind_param("s", $id_edit);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_kandang = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_kandang) {
        $message = "Data kandang tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_kandang, kode_kandang, kategori, kapasitas, tarif_perhari FROM tbl_kandang_030 ORDER BY id_kandang ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data kandang berhasil ditambahkan!',
    '2' => 'Data kandang berhasil diperbarui!',
    '3' => 'Data kandang berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kandang - Petshop</title>
    <link rel="stylesheet" href="css/style_theme-<?= aman($theme); ?>.css">
    <link rel="stylesheet" href="styleibu.css">
</head>
<body>
    <header>
        <h1>INDRY PETCARE</h1>
        <nav>
            <ul>
                <li><a href="index.php">🏠Home</a></li>
                <li><a href="pemilik.php">👤Data Pemilik</a></li>
                <li><a href="petugas.php">🧑‍⚕️Data Petugas</a></li>
                <li><a href="hewan.php">🐶Data Peliharaan</a></li>
                <li><a href="kandang.php">🏠Data Kandang</a></li>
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
        <a href="kandang.php" class="active">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>🏠 Data Kandang</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="kandang.php">
            <h3><?= $edit_kandang ? "✏️ Edit Data Kandang" : "➕ Tambah Data Kandang"; ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit_kandang ? 'update' : 'create'; ?>">

            <label>ID Kandang:</label>
            <input type="text"
                   name="id_kandang"
                   maxlength="10"
                   placeholder="Contoh: KD01"
                   value="<?= aman($edit_kandang['id_kandang'] ?? ''); ?>"
                   <?= $edit_kandang ? 'readonly' : ''; ?>
                   required>

            <label>Kode Kandang:</label>
            <input type="text"
                   name="kode_kandang"
                   maxlength="10"
                   placeholder="Contoh: KC02"
                   value="<?= aman($edit_kandang['kode_kandang'] ?? ''); ?>"
                   required>

            <label>Kategori:</label>
            <input type="text"
                   name="kategori"
                   maxlength="30"
                   placeholder="Contoh: Kandang_kucing"
                   value="<?= aman($edit_kandang['kategori'] ?? ''); ?>"
                   required>

            <label>Kapasitas:</label>
            <input type="number"
                   name="kapasitas"
                   min="1"
                   step="1"
                   placeholder="Contoh: 2"
                   value="<?= aman($edit_kandang['kapasitas'] ?? ''); ?>"
                   required>

            <label>Tarif Perhari:</label>
            <input type="number"
                   name="tarif_perhari"
                   min="0"
                   step="any"
                   placeholder="Contoh: 50000"
                   value="<?= aman($edit_kandang['tarif_perhari'] ?? ''); ?>"
                   required>

            <button type="submit"><?= $edit_kandang ? "💾 Update" : "✅ Tambah"; ?></button>
            <?php if ($edit_kandang): ?>
                <a href="kandang.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Kandang</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Kandang</th>
                    <th>Kode Kandang</th>
                    <th>Kategori</th>
                    <th>Kapasitas</th>
                    <th>Tarif Perhari</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_kandang']); ?></td>
                        <td><?= aman($row['kode_kandang']); ?></td>
                        <td><?= aman($row['kategori']); ?></td>
                        <td><?= aman($row['kapasitas']); ?></td>
                        <td>Rp <?= number_format((float)$row['tarif_perhari'], 0, ',', '.'); ?></td>
                        <td>
                            <a href="kandang.php?edit=<?= urlencode($row['id_kandang']); ?>" class="btn-edit">Edit</a>
                            <form method="POST"
                                  action="kandang.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data kandang ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_kandang" value="<?= aman($row['id_kandang']); ?>">
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Belum ada data kandang.</td>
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
            <a href="#" target="_blank">Facebook</a>
            <a href="#" target="_blank">Tiktok</a>
            <a href="#" target="_blank">youtube</a>
        </p>
        <p>Contact: <a href="mailto:indryjulia897@gmail.com">indryjulia897@gmail.com</a></p>
    </footer>
</body>
</html>