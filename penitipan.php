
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
$edit_penitipan = null;

// AMBIL DATA FOREIGN KEY
$kandang_list = [];
$hewan_list = [];
$petugas_list = [];

$res = $koneksi->query(
    "SELECT id_kandang FROM tbl_kandang_030 ORDER BY id_kandang ASC"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $kandang_list[] = $row;
    }
}

$res = $koneksi->query(
    "SELECT id_hewan, nama_hewan FROM tbl_hewan_030 ORDER BY id_hewan ASC"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $hewan_list[] = $row;
    }
}

$res = $koneksi->query(
    "SELECT id_petugas FROM tbl_petugas_030 ORDER BY id_petugas ASC"
);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $petugas_list[] = $row;
    }
}

// PROSES TAMBAH, EDIT, HAPUS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        // TAMBAH DAN UPDATE DATA
        if ($aksi === 'create' || $aksi === 'update') {

            $id_penitipan = trim($_POST['id_penitipan'] ?? '');
            $id_kandang = trim($_POST['id_kandang'] ?? '');
            $id_hewan = trim($_POST['id_hewan'] ?? '');
            $id_petugas = trim($_POST['id_petugas'] ?? '');
            $tgl_masuk = trim($_POST['tgl_masuk'] ?? '');
            $tgl_keluar_actual = trim($_POST['tgl_keluar_actual'] ?? '');

            if (
                $id_penitipan === '' ||
                $id_kandang === '' ||
                $id_hewan === '' ||
                $id_petugas === '' ||
                $tgl_masuk === '' ||
                $tgl_keluar_actual === ''
            ) {
                $message = "Semua field wajib diisi!";

            } elseif (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_masuk) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_keluar_actual)
            ) {
                $message = "Format tanggal tidak valid!";

            } elseif ($tgl_keluar_actual < $tgl_masuk) {
                $message = "Tanggal keluar tidak boleh sebelum tanggal masuk!";

            } else {

                // CEK ID KANDANG
                $cek = $koneksi->prepare(
                    "SELECT id_kandang FROM tbl_kandang_030 WHERE id_kandang = ?"
                );
                $cek->bind_param("s", $id_kandang);
                $cek->execute();
                $cek->store_result();
                $valid_kandang = $cek->num_rows > 0;
                $cek->close();

                // CEK ID HEWAN
                $cek = $koneksi->prepare(
                    "SELECT id_hewan FROM tbl_hewan_030 WHERE id_hewan = ?"
                );
                $cek->bind_param("s", $id_hewan);
                $cek->execute();
                $cek->store_result();
                $valid_hewan = $cek->num_rows > 0;
                $cek->close();

                // CEK ID PETUGAS
                $cek = $koneksi->prepare(
                    "SELECT id_petugas FROM tbl_petugas_030 WHERE id_petugas = ?"
                );
                $cek->bind_param("s", $id_petugas);
                $cek->execute();
                $cek->store_result();
                $valid_petugas = $cek->num_rows > 0;
                $cek->close();

                if (!$valid_kandang || !$valid_hewan || !$valid_petugas) {
                    $message = "Data kandang, hewan, atau petugas tidak ditemukan!";

                } elseif ($aksi === 'create') {

                    // CEK ID PENITIPAN
                    $cek = $koneksi->prepare(
                        "SELECT id_penitipan FROM tbl_penitipan_030 WHERE id_penitipan = ?"
                    );
                    $cek->bind_param("s", $id_penitipan);
                    $cek->execute();
                    $cek->store_result();

                    if ($cek->num_rows > 0) {
                        $message = "ID Penitipan sudah terdaftar!";
                        $cek->close();

                    } else {
                        $cek->close();

                        $stmt = $koneksi->prepare(
                            "INSERT INTO tbl_penitipan_030
                            (id_penitipan, id_kandang, `id-hewan`,
                             id_petugas, tgl_masuk, tgl_keluar_actual)
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "ssssss",
                            $id_penitipan,
                            $id_kandang,
                            $id_hewan,
                            $id_petugas,
                            $tgl_masuk,
                            $tgl_keluar_actual
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: penitipan.php?success=1");
                        exit();
                    }

                } else {

                    // UPDATE DATA
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_penitipan_030
                         SET id_kandang = ?,
                             `id-hewan` = ?,
                             id_petugas = ?,
                             tgl_masuk = ?,
                             tgl_keluar_actual = ?
                         WHERE id_penitipan = ?"
                    );

                    $stmt->bind_param(
                        "ssssss",
                        $id_kandang,
                        $id_hewan,
                        $id_petugas,
                        $tgl_masuk,
                        $tgl_keluar_actual,
                        $id_penitipan
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: penitipan.php?success=2");
                    exit();
                }
            }
        }

        // HAPUS DATA
        if ($aksi === 'delete') {

            $id_penitipan = trim($_POST['id_penitipan'] ?? '');

            if ($id_penitipan !== '') {
                $stmt = $koneksi->prepare(
                    "DELETE FROM tbl_penitipan_030 WHERE id_penitipan = ?"
                );

                $stmt->bind_param("s", $id_penitipan);
                $stmt->execute();
                $stmt->close();
            }

            header("Location: penitipan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1451) {
            $message = "Data penitipan tidak dapat dihapus karena masih digunakan tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "Data Foreign Key tidak valid!";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Penitipan atau ID Hewan sudah terdaftar!";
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
        "SELECT id_penitipan, id_kandang,
                `id-hewan` AS id_hewan,
                id_petugas, tgl_masuk, tgl_keluar_actual
         FROM tbl_penitipan_030
         WHERE id_penitipan = ?"
    );

    $stmt->bind_param("s", $id_edit);
    $stmt->execute();

    $edit_penitipan = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$edit_penitipan) {
        $message = "Data penitipan tidak ditemukan!";
    }
}

// TAMPILKAN DAFTAR PENITIPAN
$result = $koneksi->query(
    "SELECT id_penitipan, id_kandang,
            `id-hewan` AS id_hewan,
            id_petugas, tgl_masuk, tgl_keluar_actual
     FROM tbl_penitipan_030
     ORDER BY id_penitipan ASC"
);

// PESAN SUKSES
$pesan_sukses = [
    '1' => 'Data penitipan berhasil ditambahkan!',
    '2' => 'Data penitipan berhasil diperbarui!',
    '3' => 'Data penitipan berhasil dihapus!'
];

$success = $_GET['success'] ?? '';

$selected_kandang = $_POST['id_kandang'] ?? ($edit_penitipan['id_kandang'] ?? '');
$selected_hewan = $_POST['id_hewan'] ?? ($edit_penitipan['id_hewan'] ?? '');
$selected_petugas = $_POST['id_petugas'] ?? ($edit_penitipan['id_petugas'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penitipan - Petshop</title>

    <link rel="stylesheet" href="css/style_theme-default.css">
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
    <a href="hewan.php" >🐶 Data Hewan</a>
    <a href="kandang.php">🏠 Data Kandang</a>
    <a href="penitipan.php"  class="active" >📋 Data Penitipan</a>
    <a href="layanan.php">✂️ Data Layanan</a>
    <a href="detail_layanan.php">📑 Detail Layanan</a>
    <a href="pembayaran.php">💳 Data Pembayaran</a>
</div>

<div class="container">

    <h2>Data Penitipan Hewan</h2>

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

    <form method="POST" action="penitipan.php">

        <h3><?= $edit_penitipan ? "Edit Data Penitipan" : "Tambah Data Penitipan"; ?></h3>

        <input type="hidden" name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="aksi"
               value="<?= $edit_penitipan ? 'update' : 'create'; ?>">

        <label>ID Penitipan:</label>
        <input type="text"
               name="id_penitipan"
               maxlength="4"
               placeholder="Contoh: TP06"
               value="<?= aman($_POST['id_penitipan'] ?? ($edit_penitipan['id_penitipan'] ?? '')); ?>"
               <?= $edit_penitipan ? 'readonly' : ''; ?>
               required>

        <label>ID Kandang:</label>
        <select name="id_kandang" required>
            <option value="">-- Pilih Kandang --</option>

            <?php foreach ($kandang_list as $k): ?>
                <option value="<?= aman($k['id_kandang']); ?>"
                    <?= (string)$selected_kandang === (string)$k['id_kandang'] ? 'selected' : ''; ?>>
                    <?= aman($k['id_kandang']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>ID Hewan:</label>
        <select name="id_hewan" required>
            <option value="">-- Pilih Hewan --</option>

            <?php foreach ($hewan_list as $h): ?>
                <option value="<?= aman($h['id_hewan']); ?>"
                    <?= (string)$selected_hewan === (string)$h['id_hewan'] ? 'selected' : ''; ?>>
                    <?= aman($h['id_hewan']); ?> - <?= aman($h['nama_hewan']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>ID Petugas:</label>
        <select name="id_petugas" required>
            <option value="">-- Pilih Petugas --</option>

            <?php foreach ($petugas_list as $p): ?>
                <option value="<?= aman($p['id_petugas']); ?>"
                    <?= (string)$selected_petugas === (string)$p['id_petugas'] ? 'selected' : ''; ?>>
                    <?= aman($p['id_petugas']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Tanggal Masuk:</label>
        <input type="date"
               name="tgl_masuk"
               value="<?= aman($_POST['tgl_masuk'] ?? ($edit_penitipan['tgl_masuk'] ?? '')); ?>"
               required>

        <label>Tanggal Keluar Aktual:</label>
        <input type="date"
               name="tgl_keluar_actual"
               value="<?= aman($_POST['tgl_keluar_actual'] ?? ($edit_penitipan['tgl_keluar_actual'] ?? '')); ?>"
               required>

        <button type="submit">
            <?= $edit_penitipan ? "Update" : "Tambah"; ?>
        </button>

        <?php if ($edit_penitipan): ?>
            <a href="penitipan.php" class="btn-cancel">Batal</a>
        <?php endif; ?>

    </form>

    <h3>Daftar Penitipan Hewan</h3>

    <table>
        <thead>
            <tr>
                <th>ID Penitipan</th>
                <th>ID Kandang</th>
                <th>ID Hewan</th>
                <th>ID Petugas</th>
                <th>Tanggal Masuk</th>
                <th>Tanggal Keluar Aktual</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= aman($row['id_penitipan']); ?></td>
                    <td><?= aman($row['id_kandang']); ?></td>
                    <td><?= aman($row['id_hewan']); ?></td>
                    <td><?= aman($row['id_petugas']); ?></td>
                    <td><?= aman($row['tgl_masuk']); ?></td>
                    <td><?= aman($row['tgl_keluar_actual']); ?></td>

                    <td>
                        <a href="penitipan.php?edit=<?= urlencode($row['id_penitipan']); ?>"
                           class="btn-edit">Edit</a>

                        <form method="POST"
                              action="penitipan.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data penitipan ini?');">

                            <input type="hidden" name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="aksi" value="delete">

                            <input type="hidden" name="id_penitipan"
                                   value="<?= aman($row['id_penitipan']); ?>">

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
                    Belum ada data penitipan.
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
