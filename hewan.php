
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
    die("Koneksi database tidak ditemukan.");
}

$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_hewan = null;

// Ambil daftar pemilik untuk pilihan Foreign Key
$pemilik_list = [];
$res_pemilik = $koneksi->query(
    "SELECT id_pemilik, nama_pemilik FROM tbl_pemilik_030 ORDER BY id_pemilik ASC"
);

if ($res_pemilik) {
    while ($p = $res_pemilik->fetch_assoc()) {
        $pemilik_list[] = $p;
    }
}

// PROSES TAMBAH, EDIT, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        // TAMBAH DATA
        if ($aksi === 'create' || $aksi === 'update') {

            $id_hewan = trim($_POST['id_hewan'] ?? '');
            $id_pemilik = trim($_POST['id_pemilik'] ?? '');
            $nama_hewan = trim($_POST['nama_hewan'] ?? '');
            $jenis_hewan = trim($_POST['jenis_hewan'] ?? '');
            $ras = trim($_POST['ras'] ?? '');
            $umur = trim($_POST['umur'] ?? '');

            if (
                $id_hewan === '' ||
                $id_pemilik === '' ||
                $nama_hewan === '' ||
                $jenis_hewan === '' ||
                $ras === '' ||
                $umur === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (!ctype_digit($umur)) {
                $message = "Umur harus berupa angka!";
            } else {

                // Cek ID Pemilik
                $cek_fk = $koneksi->prepare(
                    "SELECT id_pemilik FROM tbl_pemilik_030 WHERE id_pemilik = ?"
                );
                $cek_fk->bind_param("s", $id_pemilik);
                $cek_fk->execute();
                $cek_fk->store_result();

                if ($cek_fk->num_rows === 0) {
                    $message = "ID Pemilik tidak ditemukan!";
                    $cek_fk->close();

                } else {
                    $cek_fk->close();

                    if ($aksi === 'create') {

                        // Cek ID Hewan
                        $cek = $koneksi->prepare(
                            "SELECT id_hewan FROM tbl_hewan_030 WHERE id_hewan = ?"
                        );
                        $cek->bind_param("s", $id_hewan);
                        $cek->execute();
                        $cek->store_result();

                        if ($cek->num_rows > 0) {
                            $message = "ID Hewan sudah terdaftar!";
                            $cek->close();
                        } else {
                            $cek->close();

                            $stmt = $koneksi->prepare(
                                "INSERT INTO tbl_hewan_030
                                (id_hewan, id_pemilik, nama_hewan, jenis_hewan, ras, umur)
                                VALUES (?, ?, ?, ?, ?, ?)"
                            );

                            $stmt->bind_param(
                                "ssssss",
                                $id_hewan,
                                $id_pemilik,
                                $nama_hewan,
                                $jenis_hewan,
                                $ras,
                                $umur
                            );

                            $stmt->execute();
                            $stmt->close();

                            header("Location: hewan.php?success=1");
                            exit();
                        }

                    } else {

                        // UPDATE DATA
                        $stmt = $koneksi->prepare(
                            "UPDATE tbl_hewan_030
                            SET id_pemilik = ?, nama_hewan = ?,
                                jenis_hewan = ?, ras = ?, umur = ?
                            WHERE id_hewan = ?"
                        );

                        $stmt->bind_param(
                            "ssssss",
                            $id_pemilik,
                            $nama_hewan,
                            $jenis_hewan,
                            $ras,
                            $umur,
                            $id_hewan
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: hewan.php?success=2");
                        exit();
                    }
                }
            }
        }

        // HAPUS DATA
        if ($aksi === 'delete') {

            $id_hewan = trim($_POST['id_hewan'] ?? '');

            if ($id_hewan !== '') {
                $stmt = $koneksi->prepare(
                    "DELETE FROM tbl_hewan_030 WHERE id_hewan = ?"
                );

                $stmt->bind_param("s", $id_hewan);
                $stmt->execute();
                $stmt->close();
            }

            header("Location: hewan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1451) {
            $message = "Data hewan tidak dapat dihapus karena masih digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID Pemilik tidak valid!";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Hewan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa struktur tabel.";
        }
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit']) && $_GET['edit'] !== '') {

    $id_edit = trim($_GET['edit']);

    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_hewan_030 WHERE id_hewan = ?"
    );

    $stmt->bind_param("s", $id_edit);
    $stmt->execute();

    $result_edit = $stmt->get_result();
    $edit_hewan = $result_edit->fetch_assoc();

    $stmt->close();

    if (!$edit_hewan) {
        $message = "Data hewan tidak ditemukan!";
    }
}

// TAMPILKAN DAFTAR HEWAN
$result = $koneksi->query(
    "SELECT h.id_hewan, h.id_pemilik, h.nama_hewan,
            h.jenis_hewan, h.ras, h.umur,
            p.nama_pemilik
     FROM tbl_hewan_030 h
     LEFT JOIN tbl_pemilik_030 p
     ON h.id_pemilik = p.id_pemilik
     ORDER BY h.id_hewan ASC"
);

$theme = $theme ?? 'default';
$theme = preg_replace('/[^a-zA-Z0-9_-]/', '', $theme);

$pesan_sukses = [
    '1' => 'Data hewan berhasil ditambahkan!',
    '2' => 'Data hewan berhasil diperbarui!',
    '3' => 'Data hewan berhasil dihapus!'
];

$success = $_GET['success'] ?? '';

$selected_pemilik = $_POST['id_pemilik'] ?? ($edit_hewan['id_pemilik'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Hewan - Petshop</title>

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
            <li><a href="layanan.php">Data Layanan</a></li>
            <li><a href="detail_layanan.php">Detail Layanan</a></li>
            <li><a href="pembayaran.php">Data Pembayaran</a></li>
        </ul>
    </nav>
</header>

<div class="sidebar">
    <h2>PETSHOP</h2>

    <a href="index.php">🏠 Dashboard</a>
    <a href="pemilik.php">👤 Data Pemilik</a>
    <a href="hewan.php" class="active">🐶 Data Hewan</a>
    <a href="kandang.php">🏠 Data Kandang</a>
    <a href="penitipan.php">📋 Data Penitipan</a>
    <a href="layanan.php">✂️ Data Layanan</a>
    <a href="detail_layanan.php">📑 Detail Layanan</a>
    <a href="pembayaran.php">💳 Data Pembayaran</a>
</div>

<div class="container">

    <h2>Data Hewan Peliharaan</h2>

    <?php if ($message !== ''): ?>
        <div class="alert error"><?= aman($message); ?></div>
    <?php endif; ?>

    <?php if (isset($pesan_sukses[$success])): ?>
        <div class="alert success">
            <?= aman($pesan_sukses[$success]); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="hewan.php">

        <h3><?= $edit_hewan ? "Edit Data Hewan" : "Tambah Data Hewan"; ?></h3>

        <input type="hidden" name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="aksi"
               value="<?= $edit_hewan ? 'update' : 'create'; ?>">

        <label>ID Hewan:</label>
        <input type="text"
               name="id_hewan"
               placeholder="Contoh: HW06"
               value="<?= aman($_POST['id_hewan'] ?? ($edit_hewan['id_hewan'] ?? '')); ?>"
               <?= $edit_hewan ? 'readonly' : ''; ?>
               required>

        <label>ID Pemilik:</label>
        <select name="id_pemilik" required>
            <option value="">-- Pilih Pemilik --</option>

            <?php foreach ($pemilik_list as $p): ?>
                <option value="<?= aman($p['id_pemilik']); ?>"
                    <?= (string)$selected_pemilik === (string)$p['id_pemilik'] ? 'selected' : ''; ?>>
                    <?= aman($p['id_pemilik']); ?> - <?= aman($p['nama_pemilik']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Nama Hewan:</label>
        <input type="text"
               name="nama_hewan"
               placeholder="Contoh: Kucing"
               value="<?= aman($_POST['nama_hewan'] ?? ($edit_hewan['nama_hewan'] ?? '')); ?>"
               required>

        <label>Jenis Hewan:</label>
        <input type="text"
               name="jenis_hewan"
               placeholder="Contoh: Kucing_persia"
               value="<?= aman($_POST['jenis_hewan'] ?? ($edit_hewan['jenis_hewan'] ?? '')); ?>"
               required>

        <label>Ras:</label>
        <input type="text"
               name="ras"
               placeholder="Contoh: Persia"
               value="<?= aman($_POST['ras'] ?? ($edit_hewan['ras'] ?? '')); ?>"
               required>

        <label>Umur:</label>
        <input type="number"
               name="umur"
               min="0"
               placeholder="Contoh: 2"
               value="<?= aman($_POST['umur'] ?? ($edit_hewan['umur'] ?? '')); ?>"
               required>

        <button type="submit">
            <?= $edit_hewan ? "Update" : "Tambah"; ?>
        </button>

        <?php if ($edit_hewan): ?>
            <a href="hewan.php" class="btn-cancel">Batal</a>
        <?php endif; ?>

    </form>

    <h3>Daftar Hewan Peliharaan</h3>

    <table>
        <thead>
            <tr>
                <th>ID Hewan</th>
                <th>ID Pemilik</th>
                <th>Nama Hewan</th>
                <th>Jenis Hewan</th>
                <th>Ras</th>
                <th>Umur</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>
                    <td><?= aman($row['id_hewan']); ?></td>
                    <td><?= aman($row['id_pemilik']); ?></td>
                    <td><?= aman($row['nama_hewan']); ?></td>
                    <td><?= aman($row['jenis_hewan']); ?></td>
                    <td><?= aman($row['ras']); ?></td>
                    <td><?= aman($row['umur']); ?> tahun</td>

                    <td>
                        <a href="hewan.php?edit=<?= urlencode($row['id_hewan']); ?>"
                           class="btn-edit">Edit</a>

                        <form method="POST"
                              action="hewan.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data hewan ini?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="aksi" value="delete">

                            <input type="hidden" name="id_hewan"
                                   value="<?= aman($row['id_hewan']); ?>">

                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="7" style="text-align:center;">
                    Belum ada data hewan.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>

    <a href="index.php" class="btn-back">
        Kembali ke Dashboard
    </a>

</div>

<footer>
    <p>2026 My Website. All rights reserved.</p>
    <p>
        <a href="#" target="_blank">Instagram</a>
        <a href="#" target="_blank">Tiktok</a>
        <a href="#" target="_blank">YouTube</a>
    </p>
    <p>
        Contact:
        <a href="mailto:indryjulia897@gmail.com">indryjulia897@gmail.com</a>
    </p>
</footer>

</body>
</html>
