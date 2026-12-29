<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();
$error = "";
$sukses = isset($_GET["ok"]) ? "Transaksi berhasil dicatat." : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idBarang = (int)($_POST["id_barang"] ?? 0);
    $jenis = $_POST["jenis"] ?? "";
    $jumlah = (int)($_POST["jumlah"] ?? 0);
    $tanggal = $_POST["tanggal"] ?? "";
    $ket = trim($_POST["keterangan"] ?? "");

    $dt = DateTime::createFromFormat("Y-m-d", $tanggal);
    $tglValid = $dt && $dt->format("Y-m-d") === $tanggal;

    if (!csrf_valid()) {
        $error = "Token tidak valid. Muat ulang halaman.";
    } elseif ($idBarang <= 0 || !in_array($jenis, ["masuk", "keluar"], true)) {
        $error = "Pilih barang dan jenis transaksi.";
    } elseif ($jumlah <= 0) {
        $error = "Jumlah harus lebih dari 0.";
    } elseif (!$tglValid) {
        $error = "Tanggal tidak valid.";
    } elseif (mb_strlen($ket) > 255) {
        $error = "Keterangan maksimal 255 karakter.";
    } else {
        try {
            mysqli_begin_transaction($conn);

            // kunci baris barang agar stok tidak bentrok; hanya barang milik akun ini yang ditemukan
            $s = mysqli_prepare($conn, "SELECT stok FROM barang WHERE id = ? AND id_user = ? FOR UPDATE");
            mysqli_stmt_bind_param($s, "ii", $idBarang, $uid);
            mysqli_stmt_execute($s);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($s));

            if (!$row) {
                throw new RuntimeException("Barang tidak ditemukan.");
            }
            if ($jenis === "keluar" && $jumlah > (int)$row["stok"]) {
                throw new RuntimeException("Stok tidak cukup. Stok tersedia: " . (int)$row["stok"]);
            }

            $ins = mysqli_prepare($conn,
                "INSERT INTO transaksi (id_barang, jenis, jumlah, tanggal, keterangan) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, "isiss", $idBarang, $jenis, $jumlah, $tanggal, $ket);
            mysqli_stmt_execute($ins);

            $delta = $jenis === "masuk" ? $jumlah : -$jumlah;
            $up = mysqli_prepare($conn, "UPDATE barang SET stok = stok + ? WHERE id = ? AND id_user = ?");
            mysqli_stmt_bind_param($up, "iii", $delta, $idBarang, $uid);
            mysqli_stmt_execute($up);

            mysqli_commit($conn);
            header("Location: transaksi.php?ok=1");
            exit;
        } catch (RuntimeException $ex) {
            mysqli_rollback($conn);
            $error = $ex->getMessage();
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            $error = "Terjadi kesalahan, coba lagi.";
        }
    }
}

// barang milik akun ini untuk dropdown form (diambil setelah proses, jadi stok terbaru)
$stDaftar = mysqli_prepare($conn, "SELECT id, nama_barang, stok FROM barang WHERE id_user = ? ORDER BY nama_barang");
mysqli_stmt_bind_param($stDaftar, "i", $uid);
mysqli_stmt_execute($stDaftar);
$daftarBarang = mysqli_stmt_get_result($stDaftar);

// barang milik akun ini untuk dropdown filter
$stFilter = mysqli_prepare($conn, "SELECT id, nama_barang FROM barang WHERE id_user = ? ORDER BY nama_barang");
mysqli_stmt_bind_param($stFilter, "i", $uid);
mysqli_stmt_execute($stFilter);
$barangFilter = mysqli_stmt_get_result($stFilter);

// filter riwayat
$fJenis = $_GET["jenis"] ?? "";
$fDari = $_GET["dari"] ?? "";
$fSampai = $_GET["sampai"] ?? "";
$fBarang = (int)($_GET["barang"] ?? 0);
$polaTanggal = '/^\d{4}-\d{2}-\d{2}$/';

// syarat pertama selalu: barang milik akun ini
$where = ["b.id_user = ?"];
$tipe = "i";
$param = [$uid];

if (in_array($fJenis, ["masuk", "keluar"], true)) {
    $where[] = "t.jenis = ?";
    $tipe .= "s";
    $param[] = $fJenis;
}
if (preg_match($polaTanggal, $fDari)) {
    $where[] = "t.tanggal >= ?";
    $tipe .= "s";
    $param[] = $fDari;
}
if (preg_match($polaTanggal, $fSampai)) {
    $where[] = "t.tanggal <= ?";
    $tipe .= "s";
    $param[] = $fSampai;
}
if ($fBarang > 0) {
    $where[] = "t.id_barang = ?";
    $tipe .= "i";
    $param[] = $fBarang;
}

$sql = "SELECT t.id, t.tanggal, t.jenis, t.jumlah, t.keterangan, b.nama_barang
        FROM transaksi t
        JOIN barang b ON t.id_barang = b.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY t.tanggal DESC, t.id DESC LIMIT 100";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $tipe, ...$param);
mysqli_stmt_execute($stmt);
$riwayat = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Stok</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>
<body>
<?php include "../config/header.php"; ?>

<main>
    <section>
        <h2>Catat Stok Masuk / Keluar</h2>
        <?php if ($error): ?><p class="pesan-error"><?= e($error) ?></p><?php endif; ?>
        <?php if ($sukses): ?><p class="pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

        <?php if (mysqli_num_rows($daftarBarang) === 0): ?>
            <p class="pesan-error">Belum ada barang. <a href="tambah.php">Tambah barang dulu</a>.</p>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Barang
                <select name="id_barang" required>
                    <option value="">Pilih barang</option>
                    <?php while ($b = mysqli_fetch_assoc($daftarBarang)): ?>
                        <option value="<?= (int)$b["id"] ?>">
                            <?= e($b["nama_barang"]) ?> (stok: <?= (int)$b["stok"] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Jenis
                <select name="jenis" required>
                    <option value="masuk">Masuk</option>
                    <option value="keluar">Keluar</option>
                </select>
            </label>
            <label>Jumlah
                <input type="number" name="jumlah" min="1" required>
            </label>
            <label>Tanggal transaksi
                <input type="date" name="tanggal" value="<?= date("Y-m-d") ?>" required>
            </label>
            <label>Keterangan (opsional)
                <input type="text" name="keterangan" maxlength="255">
            </label>
            <button type="submit">Simpan</button>
        </form>
    </section>

    <section>
        <h2>Riwayat Transaksi</h2>
        <form method="get" class="filter">
            <label>Barang
                <select name="barang">
                    <option value="0">Semua barang</option>
                    <?php while ($b = mysqli_fetch_assoc($barangFilter)): ?>
                        <option value="<?= (int)$b["id"] ?>" <?= $fBarang === (int)$b["id"] ? "selected" : "" ?>>
                            <?= e($b["nama_barang"]) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Jenis
                <select name="jenis">
                    <option value="">Semua jenis</option>
                    <option value="masuk" <?= $fJenis === "masuk" ? "selected" : "" ?>>Masuk</option>
                    <option value="keluar" <?= $fJenis === "keluar" ? "selected" : "" ?>>Keluar</option>
                </select>
            </label>
            <label>Dari tanggal
                <input type="date" name="dari" value="<?= e($fDari) ?>">
            </label>
            <label>Sampai tanggal
                <input type="date" name="sampai" value="<?= e($fSampai) ?>">
            </label>
            <button type="submit">Filter</button>
            <a href="transaksi.php">Reset</a>
        </form>

        <div class="tabel-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($riwayat) === 0): ?>
                    <tr><td colspan="5">Belum ada transaksi.</td></tr>
                <?php endif; ?>
                <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= e(date("d-m-Y", strtotime($r["tanggal"]))) ?></td>
                        <td><?= e($r["nama_barang"]) ?></td>
                        <td><span class="badge <?= e($r["jenis"]) ?>"><?= e(ucfirst($r["jenis"])) ?></span></td>
                        <td><?= (int)$r["jumlah"] ?></td>
                        <td><?= e($r["keterangan"]) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>
