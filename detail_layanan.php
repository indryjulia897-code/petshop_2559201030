
<?php
session_start();
require_once 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset('utf8mb4');

// Fungsi keamanan
function aman($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// Format rupiah
function rupiah($v) {
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

// Token keamanan
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Data input
$input = [
    'id_detail_layanan' => '',
    'id_penitipan' => '',
    'id_layanan' => '',
    'jumlah' => '1'
];

$message = '';
$edit = false;

// Proses tambah, edit, hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        (string)($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_detail_layanan'] ?? ''));

    try {

        // Hapus data
        if ($aksi === 'delete') {

            if ($id === '') {
                throw new RuntimeException('ID detail layanan tidak valid.');
            }

            $stmt = $koneksi->prepare(
                'DELETE FROM tbl_detail_layanan_030
                 WHERE id_detail_layanan=?'
            );

            $stmt->bind_param('s', $id);
            $stmt->execute();

            header('Location: detail_layanan.php?success=3');
            exit;
        }

        if (!in_array($aksi, ['create', 'update'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        $edit = ($aksi === 'update');

        foreach ($input as $k => $v) {
            $input[$k] = trim((string)($_POST[$k] ?? ''));
        }

        $id = $input['id_detail_layanan'];
        $pen = $input['id_penitipan'];
        $lay = $input['id_layanan'];

        $jumlah = filter_var($input['jumlah'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);

        if (
            $id === '' ||
            strlen($id) > 4 ||
            $pen === '' ||
            $lay === '' ||
            $jumlah === false
        ) {
            throw new RuntimeException('Lengkapi data dengan benar.');
        }

        // Mengambil tarif dari tabel layanan
        $stmt = $koneksi->prepare(
            'SELECT tarif
             FROM tbl_layanan_030
             WHERE id_layanan=?'
        );

        $stmt->bind_param('s', $lay);
        $stmt->execute();

        $master = $stmt->get_result()->fetch_assoc();

        if (!$master) {
            throw new RuntimeException('Layanan tidak ditemukan.');
        }

        $tarif = (float)$master['tarif'];

        // Mempertahankan tarif transaksi lama jika layanan tidak berubah
        if ($edit) {

            $stmt = $koneksi->prepare(
                'SELECT id_layanan, tarif_saat_transaksi
                 FROM tbl_detail_layanan_030
                 WHERE id_detail_layanan=?'
            );

            $stmt->bind_param('s', $id);
            $stmt->execute();

            $lama = $stmt->get_result()->fetch_assoc();

            if (!$lama) {
                throw new RuntimeException('Detail layanan tidak ditemukan.');
            }

            if ($lama['id_layanan'] === $lay) {
                $tarif = (float)$lama['tarif_saat_transaksi'];
            }
        }

        if ($tarif < 0) {
            throw new RuntimeException('Tarif layanan tidak valid.');
        }

        // Update data
        if ($edit) {

            $stmt = $koneksi->prepare(
                'UPDATE tbl_detail_layanan_030
                 SET `id_penitipan`=?,
                     id_layanan=?,
                     jumlah=?,
                     tarif_saat_transaksi=?
                 WHERE id_detail_layanan=?'
            );

            $stmt->bind_param(
                'ssids',
                $pen,
                $lay,
                $jumlah,
                $tarif,
                $id
            );

        } else {

            // Tambah data
            $stmt = $koneksi->prepare(
                'INSERT INTO tbl_detail_layanan_030
                (
                    id_detail_layanan,
                    `id_penitipan`,
                    id_layanan,
                    jumlah,
                    tarif_saat_transaksi
                )
                VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->bind_param(
                'sssid',
                $id,
                $pen,
                $lay,
                $jumlah,
                $tarif
            );
        }

        $stmt->execute();

        header(
            'Location: detail_layanan.php?success=' .
            ($edit ? '2' : '1')
        );
        exit;

    } catch (mysqli_sql_exception $e) {

        error_log($e->getMessage());

        $message = match ($e->getCode()) {
            1062 => 'ID detail layanan sudah terdaftar.',
            1452 => 'Data penitipan atau layanan tidak ditemukan.',
            1451 => 'Data masih digunakan.',
            default => 'Operasi database gagal.'
        };

    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

// Mengambil data untuk diedit
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {

    $stmt = $koneksi->prepare(
        'SELECT
            id_detail_layanan,
            `id_penitipan` AS id_penitipan,
            id_layanan,
            jumlah
         FROM tbl_detail_layanan_030
         WHERE id_detail_layanan=?'
    );

    $id = (string)$_GET['edit'];
    $stmt->bind_param('s', $id);
    $stmt->execute();

    $data = $stmt->get_result()->fetch_assoc();

    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Detail layanan tidak ditemukan.';
    }
}

// Mengambil data penitipan
$penitipan = $koneksi->query(
    'SELECT id_penitipan
     FROM tbl_penitipan_030
     ORDER BY id_penitipan'
)->fetch_all(MYSQLI_ASSOC);

// Mengambil data layanan
$layanan = $koneksi->query(
    'SELECT
        id_layanan,
        `nama-layanan` AS nama_layanan,
        tarif AS tarif_layanan
     FROM tbl_layanan_030
     ORDER BY id_layanan'
)->fetch_all(MYSQLI_ASSOC);

// Mengambil data detail layanan
$result = $koneksi->query(
    'SELECT
        d.id_detail_layanan,
        d.`id_penitipan` AS id_penitipan,
        d.id_layanan,
        d.jumlah,
        d.tarif_saat_transaksi,
        l.`nama-layanan` AS nama_layanan,
        (d.jumlah * d.tarif_saat_transaksi) AS subtotal
     FROM tbl_detail_layanan_030 d
     LEFT JOIN tbl_layanan_030 l
        ON l.id_layanan = d.id_layanan
     ORDER BY d.id_detail_layanan'
);

// Pesan berhasil
$success = $_GET['success'] ?? '';

$pesan_sukses = [
    '1' => 'Data berhasil ditambahkan!',
    '2' => 'Data berhasil diperbarui!',
    '3' => 'Data berhasil dihapus!'
];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Layanan - PETCARE SWEETY HOUSE</title>

    <link rel="stylesheet" href="style.css">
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

    <h2>🐾 PETCARE</h2>

    <a href="index.php">🏠 Dashboard</a>
    <a href="pemilik.php">👤 Data Pemilik</a>
    <a href="hewan.php">🐶 Data Hewan</a>
    <a href="kandang.php">🏠 Data Kandang</a>
    <a href="penitipan.php">📋 Data Penitipan</a>
    <a href="layanan.php">✂️ Data Layanan</a>
    <a href="detail_layanan.php" class="active">📑 Detail Layanan</a>
    <a href="pembayaran.php">💳 Data Pembayaran</a>

</div>

<div class="container">

    <h2>📑 Detail Layanan</h2>

    <?php if ($message !== ''): ?>
        <div class="alert error">
            <?= aman($message) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($pesan_sukses[$success])): ?>
        <div class="alert success">
            <?= aman($pesan_sukses[$success]) ?>
        </div>
    <?php endif; ?>

    <?php if (!$penitipan || !$layanan): ?>
        <div class="alert error">
            Isi data penitipan dan layanan terlebih dahulu.
        </div>
    <?php endif; ?>

    <form method="POST" action="detail_layanan.php">

        <h3>
            <?= $edit ? '✏️ Edit Detail Layanan' : '➕ Tambah Detail Layanan' ?>
        </h3>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= aman($_SESSION['csrf_token']) ?>"
        >

        <input
            type="hidden"
            name="aksi"
            value="<?= $edit ? 'update' : 'create' ?>"
        >

        <label>ID Detail Layanan:</label>

        <input
            type="text"
            name="id_detail_layanan"
            maxlength="4"
            placeholder="D001"
            value="<?= aman($input['id_detail_layanan']) ?>"
            <?= $edit ? 'readonly' : '' ?>
            required
        >

        <label>Penitipan:</label>

        <select name="id_penitipan" required>

            <option value="">-- Pilih Penitipan --</option>

            <?php foreach ($penitipan as $p): ?>

                <option
                    value="<?= aman($p['id_penitipan']) ?>"
                    <?= $input['id_penitipan'] === $p['id_penitipan'] ? 'selected' : '' ?>
                >
                    <?= aman($p['id_penitipan']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Layanan:</label>

        <select name="id_layanan" id="id_layanan" required>

            <option value="">-- Pilih Layanan --</option>

            <?php foreach ($layanan as $l): ?>

                <option
                    value="<?= aman($l['id_layanan']) ?>"
                    data-tarif="<?= aman($l['tarif_layanan']) ?>"
                    <?= $input['id_layanan'] === $l['id_layanan'] ? 'selected' : '' ?>
                >
                    <?= aman($l['id_layanan'] . ' - ' . $l['nama_layanan']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Jumlah:</label>

        <input
            type="number"
            id="jumlah"
            name="jumlah"
            min="1"
            value="<?= aman($input['jumlah']) ?>"
            required
        >

        <label>Tarif Saat Transaksi (Rp):</label>

        <input type="text" id="tarif" readonly>

        <label>Subtotal (Rp):</label>

        <input type="text" id="subtotal" readonly>

        <button
            type="submit"
            <?= (!$penitipan || !$layanan) ? 'disabled' : '' ?>
        >
            <?= $edit ? '💾 Update' : '✅ Tambah' ?>
        </button>

        <?php if ($edit): ?>
            <a href="detail_layanan.php" class="btn-cancel">Batal</a>
        <?php endif; ?>

    </form>

    <h3>📋 Daftar Detail Layanan</h3>

    <table>

        <thead>
            <tr>
                <th>ID Detail</th>
                <th>ID Penitipan</th>
                <th>Layanan</th>
                <th>Jumlah</th>
                <th>Tarif Saat Transaksi</th>
                <th>Subtotal</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!$result->num_rows): ?>

                <tr>
                    <td colspan="7" style="text-align:center">
                        Belum ada data detail layanan.
                    </td>
                </tr>

            <?php endif; ?>

            <?php while ($r = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= aman($r['id_detail_layanan']) ?></td>

                    <td><?= aman($r['id_penitipan']) ?></td>

                    <td><?= aman($r['nama_layanan'] ?? '-') ?></td>

                    <td><?= aman($r['jumlah']) ?></td>

                    <td><?= rupiah($r['tarif_saat_transaksi']) ?></td>

                    <td><?= rupiah($r['subtotal']) ?></td>

                    <td>

                        <a href="detail_layanan.php?edit=<?= urlencode($r['id_detail_layanan']) ?>">
                            ✏️ Edit
                        </a>

                        <form
                            method="POST"
                            action="detail_layanan.php"
                            onsubmit="return confirm('Yakin ingin menghapus data ini?')"
                            style="display:inline"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= aman($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="aksi"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="id_detail_layanan"
                                value="<?= aman($r['id_detail_layanan']) ?>"
                            >

                            <button type="submit">
                                🗑️ Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

</div>

<script>
function hitungSubtotal() {

    const layanan = document.getElementById('id_layanan');
    const jumlah = document.getElementById('jumlah');

    const tarifInput = document.getElementById('tarif');
    const subtotalInput = document.getElementById('subtotal');

    const selected = layanan.options[layanan.selectedIndex];

    const tarif = parseFloat(selected.dataset.tarif || 0);
    const banyak = parseInt(jumlah.value || 0);

    tarifInput.value = 'Rp ' + tarif.toLocaleString('id-ID');

    subtotalInput.value =
        'Rp ' + (tarif * banyak).toLocaleString('id-ID');
}

document.getElementById('id_layanan').addEventListener(
    'change',
    hitungSubtotal
);

document.getElementById('jumlah').addEventListener(
    'input',
    hitungSubtotal
);

hitungSubtotal();
</script>

</body>
</html>
