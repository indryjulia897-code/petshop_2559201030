
<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'koneksi.php';
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v)
{
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

function satu($db, $sql, $id)
{
    $s = $db->prepare($sql);
    $s->bind_param('s', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$edit = false;

$input = [
    'id_pembayaran'     => '',
    'id_penitipan'      => '',
    'tgl_pembayaran'    => '',
    'metode_pembayaran' => '',
    'status_pembayaran' => ''
];

$metode = ['qris', 'debit', 'tunai', 'e_wallet'];
$status = ['sukses', 'gagal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_pembayaran'] ?? $_POST['id_bayar'] ?? ''));
    $tx = false;

    try {

        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || strlen($id) > 4) {
            throw new RuntimeException('ID Pembayaran atau aksi tidak valid (maksimal 4 karakter).');
        }

        $edit = ($aksi === 'update');

        if ($aksi !== 'delete') {

            $input['id_pembayaran'] = $id;
            $input['id_penitipan'] = trim((string)($_POST['id_penitipan'] ?? ''));
            $input['tgl_pembayaran'] = trim((string)($_POST['tgl_pembayaran'] ?? $_POST['tanggal_bayar'] ?? ''));
            $input['metode_pembayaran'] = trim((string)($_POST['metode_pembayaran'] ?? $_POST['metode_bayar'] ?? ''));
            $input['status_pembayaran'] = trim((string)($_POST['status_pembayaran'] ?? $_POST['status_bayar'] ?? ''));

            $pn = $input['id_penitipan'];
            $m = $input['metode_pembayaran'];
            $st = $input['status_pembayaran'];

            $raw_tgl = substr($input['tgl_pembayaran'], 0, 10);
            $dt = DateTime::createFromFormat('!Y-m-d', $raw_tgl);

            if (
                !$dt ||
                $dt->format('Y-m-d') !== $raw_tgl ||
                !in_array($m, $metode, true) ||
                !in_array($st, $status, true) ||
                $pn === '' ||
                strlen($pn) > 4
            ) {
                throw new RuntimeException('Lengkapi data pembayaran dengan benar.');
            }

            $tanggal = $dt->format('Y-m-d');

        } else {

            $lama = satu(
                $koneksi,
                'SELECT id_penitipan FROM tbl_pembayaran_030 WHERE id_pembayaran = ?',
                $id
            );

            if (!$lama) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }

            $pn = $lama['id_penitipan'];
        }

        $koneksi->begin_transaction();
        $tx = true;

        $induk = satu(
            $koneksi,
            'SELECT id_penitipan FROM tbl_penitipan_030 WHERE id_penitipan = ? FOR UPDATE',
            $pn
        );

        if (!$induk) {
            throw new RuntimeException('Data penitipan tidak ditemukan.');
        }

        $lama = satu(
            $koneksi,
            'SELECT * FROM tbl_pembayaran_030 WHERE id_pembayaran = ? FOR UPDATE',
            $id
        );

        if ($aksi !== 'create' && (!$lama || $lama['id_penitipan'] !== $pn)) {
            throw new RuntimeException('Data pembayaran tidak ditemukan atau penitipan tidak boleh diganti.');
        }

        if ($aksi === 'delete') {

            $s = $koneksi->prepare(
                'DELETE FROM tbl_pembayaran_030 WHERE id_pembayaran = ?'
            );

            $s->bind_param('s', $id);

        } elseif ($aksi === 'create') {

            $s = $koneksi->prepare(
                'INSERT INTO tbl_pembayaran_030
                (id_pembayaran, id_penitipan, tgl_pembayaran, metode_pembayaran, status_pembayaran)
                VALUES (?, ?, ?, ?, ?)'
            );

            $s->bind_param('sssss', $id, $pn, $tanggal, $m, $st);

        } else {

            $s = $koneksi->prepare(
                'UPDATE tbl_pembayaran_030
                SET tgl_pembayaran = ?, metode_pembayaran = ?, status_pembayaran = ?
                WHERE id_pembayaran = ?'
            );

            $s->bind_param('ssss', $tanggal, $m, $st, $id);
        }

        $s->execute();
        $s->close();

        $koneksi->commit();
        $tx = false;

        header('Location: pembayaran.php?success=' . ($aksi === 'delete' ? '3' : ($edit ? '2' : '1')));
        exit;

    } catch (Throwable $e) {

        if ($tx) {
            $koneksi->rollback();
        }

        if ($e instanceof mysqli_sql_exception) {

            error_log($e->getMessage());

            $message = match ($e->getCode()) {
                1062 => 'ID Pembayaran sudah terdaftar!',
                1452 => 'Data penitipan tidak valid.',
                1451 => 'Data pembayaran tidak dapat dihapus karena masih digunakan.',
                default => 'Operasi database gagal: ' . $e->getMessage()
            };

        } else {

            $message = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Operasi gagal.';
        }
    }
}

/* =========================================
   AMBIL DATA EDIT
========================================= */

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {

    $data = satu(
        $koneksi,
        'SELECT * FROM tbl_pembayaran_030 WHERE id_pembayaran = ?',
        (string)$_GET['edit']
    );

    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data pembayaran tidak ditemukan.';
    }
}

$asal = $edit
    ? satu($koneksi, 'SELECT * FROM tbl_pembayaran_030 WHERE id_pembayaran = ?', $input['id_pembayaran'])
    : null;

/* =========================================
   DATA PENITIPAN
========================================= */

$penitipan = $koneksi->query(
    "SELECT
        p.id_penitipan,
        k.tarif_perhari,
        GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) AS lama_penitipan,
        (
            GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk))
            * k.tarif_perhari
        ) AS biaya_penitipan,
        h.nama_hewan,
        pm.nama_pemilik,
        COALESCE(dl.biaya_layanan, 0) AS biaya_layanan,
        (
            (GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) * k.tarif_perhari)
            + COALESCE(dl.biaya_layanan, 0)
        ) AS total_tagihan,
        IF(
            COALESCE(pb.sudah_lunas, 0) > 0,
            (
                (GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) * k.tarif_perhari)
                + COALESCE(dl.biaya_layanan, 0)
            ),
            0
        ) AS total_bayar

    FROM tbl_penitipan_030 p

    JOIN tbl_kandang_030 k
        ON k.id_kandang = p.id_kandang

    JOIN tbl_hewan_030 h
        ON h.id_hewan = p.`id-hewan`

    JOIN tbl_pemilik_030 pm
        ON pm.id_pemilik = h.id_pemilik

    LEFT JOIN (
        SELECT
            d.id_penitipan,
            SUM(d.jumlah * d.tarif_saat_transaksi) AS biaya_layanan
        FROM tbl_detail_layanan_030 d
        GROUP BY d.id_penitipan
    ) dl
        ON dl.id_penitipan = p.id_penitipan

    LEFT JOIN (
        SELECT
            id_penitipan,
            COUNT(*) AS sudah_lunas
        FROM tbl_pembayaran_030
        WHERE status_pembayaran = 'sukses'
        GROUP BY id_penitipan
    ) pb
        ON pb.id_penitipan = p.id_penitipan

    ORDER BY p.id_penitipan ASC"
)->fetch_all(MYSQLI_ASSOC);

/* =========================================
   DAFTAR PEMBAYARAN
========================================= */

$result = $koneksi->query(
    "SELECT
        b.id_pembayaran,
        b.id_penitipan,
        b.metode_pembayaran,
        b.tgl_pembayaran,
        b.status_pembayaran,
        h.nama_hewan,
        pm.nama_pemilik,
        t.nama_petugas,
        k.tarif_perhari,

        GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) AS lama_penitipan,

        (
            GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk))
            * k.tarif_perhari
        ) AS biaya_penitipan,

        COALESCE(dl.biaya_layanan, 0) AS biaya_layanan,

        (
            (GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) * k.tarif_perhari)
            + COALESCE(dl.biaya_layanan, 0)
        ) AS total_tagihan,

        IF(
            b.status_pembayaran = 'sukses',
            (
                (GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) * k.tarif_perhari)
                + COALESCE(dl.biaya_layanan, 0)
            ),
            0
        ) AS total_dibayar,

        IF(
            b.status_pembayaran = 'sukses',
            0,
            (
                (GREATEST(1, DATEDIFF(p.tgl_keluar_actual, p.tgl_masuk)) * k.tarif_perhari)
                + COALESCE(dl.biaya_layanan, 0)
            )
        ) AS sisa_tagihan

    FROM tbl_pembayaran_030 b

    JOIN tbl_penitipan_030 p
        ON p.id_penitipan = b.id_penitipan

    JOIN tbl_kandang_030 k
        ON k.id_kandang = p.id_kandang

    JOIN tbl_hewan_030 h
        ON h.id_hewan = p.`id-hewan`

    JOIN tbl_pemilik_030 pm
        ON pm.id_pemilik = h.id_pemilik

    JOIN tbl_petugas_030 t
        ON t.id_petugas = p.id_petugas

    LEFT JOIN (
        SELECT
            d.id_penitipan,
            SUM(d.jumlah * d.tarif_saat_transaksi) AS biaya_layanan
        FROM tbl_detail_layanan_030 d
        GROUP BY d.id_penitipan
    ) dl
        ON dl.id_penitipan = p.id_penitipan

    ORDER BY b.tgl_pembayaran DESC, b.id_pembayaran ASC"
);

$pesan_sukses = [
    '1' => 'Data pembayaran berhasil ditambahkan!',
    '2' => 'Data pembayaran berhasil diperbarui!',
    '3' => 'Data pembayaran berhasil dihapus!'
];

$success = (string)($_GET['success'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pembayaran - Happy Paws</title>

    <link rel="stylesheet" href="style.css">

    <style>
        /* MENU SAMPING */
        .sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 235px !important;
            height: 100vh !important;
            overflow-y: auto !important;
            box-sizing: border-box !important;
            padding: 24px 16px !important;
            background: #235336 !important;
            z-index: 1000 !important;
        }

        .sidebar h2 {
            color: #fff !important;
            text-align: center !important;
            margin: 4px 0 28px !important;
        }

        .sidebar a {
            display: block !important;
            color: #fff !important;
            text-decoration: none !important;
            padding: 12px 14px !important;
            margin: 6px 0 !important;
            border-radius: 9px !important;
            font-size: 14px !important;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #48a868 !important;
            color: #fff !important;
        }

        body > header {
            margin-left: 235px !important;
            width: calc(100% - 235px) !important;
            box-sizing: border-box !important;
        }

        .container {
            margin-left: 255px !important;
            margin-right: 20px !important;
            width: auto !important;
            max-width: none !important;
            box-sizing: border-box !important;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
            }

            body > header {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .container {
                margin: 20px !important;
                width: auto !important;
            }
        }
    </style>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

    <!-- HEADER DAN NAVBAR -->

    <header>

        <h1>INDRY PETCARE</h1>

        <nav>
            <ul>
                <li><a href="index_project1_pbd.php">Home</a></li>
                <li><a href="pemilik.php">Data Pemilik</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hewan.php">Data Hewan</a></li>
                <li><a href="kandang.php">Data Kandang</a></li>
                <li><a href="penitipan.php">Data Penitipan</a></li>
                <li><a href="layanan.php">Data Layanan</a></li>
                <li><a href="detail_layanan.php"> Detail Layanan</a></li>
                <li><a href="pembayaran.php" class="active"> Data Pembayaran</a></li>
            </ul>
        </nav>

    </header>

    <!-- MENU SAMPING -->

    <aside class="sidebar">

        <h2>🐾 PETCARE</h2>

        <a href="index_project1_pbd.php">🏠 Dashboard</a>
        <a href="pemilik.php">👤 Data Pemilik</a>
        <a href="petugas.php">🧑‍💼 Data Petugas</a>
        <a href="hewan.php">🐶 Data Hewan</a>
        <a href="kandang.php">🏠 Data Kandang</a>
        <a href="penitipan.php">📋 Data Penitipan</a>
        <a href="layanan.php">✂️ Data Layanan</a>
        <a href="detail_layanan.php">📑 Detail Layanan</a>
        <a href="pembayaran.php" class="active">💳 Data Pembayaran</a>

    </aside>

    <!-- KONTEN UTAMA -->

    <div class="container">

        <h2>💳 Data Pembayaran</h2>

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

        <?php if (!$penitipan): ?>
            <div class="alert error">
                Isi data penitipan terlebih dahulu.
            </div>
        <?php endif; ?>

        <!-- FORM PEMBAYARAN -->

        <form method="POST" action="pembayaran.php">

            <h3>
                <?= $edit ? '✏️ Edit Data Pembayaran' : '➕ Tambah Data Pembayaran' ?>
            </h3>

            <input type="hidden" name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="aksi"
                   value="<?= $edit ? 'update' : 'create' ?>">

            <label for="id_pembayaran">ID Pembayaran:</label>

            <input
                type="text"
                id="id_pembayaran"
                name="id_pembayaran"
                maxlength="4"
                placeholder="Contoh: B001"
                value="<?= aman($input['id_pembayaran']) ?>"
                <?= $edit ? 'readonly' : '' ?>
                required
            >

            <label for="id_penitipan">Penitipan Hewan:</label>

            <select
                id="id_penitipan"
                name="id_penitipan"
                <?= $edit ? 'disabled' : '' ?>
                required
            >

                <option value="">-- Pilih Penitipan --</option>

                <?php foreach ($penitipan as $p): ?>

                    <?php
                    $selected = $p['id_penitipan'] ===
                        ($asal['id_penitipan'] ?? $input['id_penitipan']);
                    ?>

                    <option
                        value="<?= aman($p['id_penitipan']) ?>"
                        data-lama="<?= aman($p['lama_penitipan']) ?>"
                        data-biaya="<?= aman($p['biaya_penitipan']) ?>"
                        data-layanan="<?= aman($p['biaya_layanan']) ?>"
                        data-tagihan="<?= aman($p['total_tagihan']) ?>"
                        data-bayar="<?= aman($p['total_bayar']) ?>"
                        <?= $selected ? 'selected' : '' ?>
                    >

                        <?= aman(
                            $p['id_penitipan'] . ' - ' .
                            $p['nama_hewan'] . ' (' .
                            $p['nama_pemilik'] . ')'
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <?php if ($edit): ?>
                <input
                    type="hidden"
                    name="id_penitipan"
                    value="<?= aman($asal['id_penitipan'] ?? $input['id_penitipan']) ?>"
                >
            <?php endif; ?>

            <label for="lama">Lama Penitipan (hari):</label>
            <input type="text" id="lama" readonly>

            <label for="biaya">Biaya Penitipan:</label>
            <input type="text" id="biaya" readonly>

            <label for="layanan">Biaya Layanan Selesai:</label>
            <input type="text" id="layanan" readonly>

            <label for="tagihan">Total Tagihan:</label>
            <input type="text" id="tagihan" readonly>

            <label for="dibayar">Total Bayar Sebelumnya:</label>
            <input type="text" id="dibayar" readonly>

            <label for="sisa">Sisa Tagihan:</label>
            <input type="text" id="sisa" readonly>

            <label for="tgl_pembayaran">Tanggal Pembayaran:</label>

            <input
                type="date"
                id="tgl_pembayaran"
                name="tgl_pembayaran"
                value="<?= aman(substr($input['tgl_pembayaran'], 0, 10)) ?>"
                required
            >

            <label for="metode_pembayaran">Metode Pembayaran:</label>

            <select id="metode_pembayaran" name="metode_pembayaran" required>

                <option value="">-- Pilih Metode --</option>

                <?php foreach ($metode as $m): ?>

                    <option
                        value="<?= aman($m) ?>"
                        <?= $input['metode_pembayaran'] === $m ? 'selected' : '' ?>
                    >
                        <?= aman($m) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="status_pembayaran">Status Pembayaran:</label>

            <select id="status_pembayaran" name="status_pembayaran" required>

                <option value="">-- Pilih Status --</option>

                <?php foreach ($status as $st): ?>

                    <option
                        value="<?= aman($st) ?>"
                        <?= $input['status_pembayaran'] === $st ? 'selected' : '' ?>
                    >
                        <?= aman($st) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <br><br>

            <button type="submit" <?= !$penitipan ? 'disabled' : '' ?>>
                <?= $edit ? '💾 Update Data' : '✅ Tambah Data' ?>
            </button>

            <?php if ($edit): ?>

                <a class="btn-cancel" href="pembayaran.php">
                    Batal
                </a>

            <?php endif; ?>

        </form>

        <!-- TABEL PEMBAYARAN -->

        <h3>📋 Daftar Pembayaran</h3>

        <div style="width:100%; overflow-x:auto;">

            <table>

                <thead>
                    <tr>
                        <th>ID Pembayaran</th>
                        <th>Penitipan</th>
                        <th>Hewan</th>
                        <th>Pemilik</th>
                        <th>Petugas</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Biaya Penitipan</th>
                        <th>Biaya Layanan</th>
                        <th>Total Tagihan</th>
                        <th>Total Dibayar</th>
                        <th>Sisa Tagihan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$result->num_rows): ?>

                        <tr>
                            <td colspan="14" style="text-align:center;">
                                Belum ada data pembayaran.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <?php while ($r = $result->fetch_assoc()): ?>

                        <tr>

                            <td><?= aman($r['id_pembayaran']) ?></td>
                            <td><?= aman($r['id_penitipan']) ?></td>
                            <td><?= aman($r['nama_hewan']) ?></td>
                            <td><?= aman($r['nama_pemilik']) ?></td>
                            <td><?= aman($r['nama_petugas']) ?></td>
                            <td><?= aman($r['tgl_pembayaran']) ?></td>
                            <td><?= aman($r['metode_pembayaran']) ?></td>
                            <td><?= aman(rp($r['biaya_penitipan'])) ?></td>
                            <td><?= aman(rp($r['biaya_layanan'])) ?></td>
                            <td><?= aman(rp($r['total_tagihan'])) ?></td>
                            <td><?= aman(rp($r['total_dibayar'])) ?></td>
                            <td><?= aman(rp($r['sisa_tagihan'])) ?></td>
                            <td><?= aman($r['status_pembayaran']) ?></td>

                            <td>

                                <a
                                    class="btn-edit"
                                    href="pembayaran.php?edit=<?= urlencode($r['id_pembayaran']) ?>"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="pembayaran.php"
                                    style="display:inline;"
                                    onsubmit="return confirm('Yakin ingin menghapus data pembayaran ini?');"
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
                                        name="id_pembayaran"
                                        value="<?= aman($r['id_pembayaran']) ?>"
                                    >

                                    <button type="submit" class="btn-delete">
                                        Hapus
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        </div>

        <br>

        <a href="index_project1_pbd.php" class="btn-back">
            ⬅️ Kembali ke Dashboard
        </a>

    </div>

    <!-- JAVASCRIPT PERHITUNGAN PEMBAYARAN -->

    <script>

        const pn = document.getElementById('id_penitipan');

        const rupiah = n =>
            'Rp ' + n.toLocaleString('id-ID');

        function hitung() {

            const o = pn.selectedOptions[0];
            const d = o?.dataset || {};

            const tag = Number(d.tagihan || 0);
            const bayar = Number(d.bayar || 0);
            const sisa = Math.max(0, tag - bayar);

            const rincian = {
                lama: d.lama || 0,
                biaya: rupiah(Number(d.biaya || 0)),
                layanan: rupiah(Number(d.layanan || 0)),
                tagihan: rupiah(tag),
                dibayar: rupiah(bayar),
                sisa: rupiah(sisa)
            };

            for (const [id, v] of Object.entries(rincian)) {
                document.getElementById(id).value = v;
            }
        }

        pn.addEventListener('change', hitung);
        hitung();

    </script>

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
