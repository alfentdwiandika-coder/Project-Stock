<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();
$error = "";
$nama = "";
$idKategori = 0;
$stok = 0;
$harga = 0;

$stmtKat = mysqli_prepare($conn, "SELECT id, nama_kategori FROM kategori WHERE id_user = ? ORDER BY nama_kategori");
mysqli_stmt_bind_param($stmtKat, "i", $uid);
mysqli_stmt_execute($stmtKat);
$daftarKategori = mysqli_stmt_get_result($stmtKat);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_barang"] ?? "");
    $idKategori = (int)($_POST["id_kategori"] ?? 0);
    $stok = (int)($_POST["stok"] ?? 0);
    $harga = (int)preg_replace('/\D/', '', $_POST["harga"] ?? "");

    if (!csrf_valid()) {
        $error = "Token tidak valid. Muat ulang halaman.";
    } elseif ($nama === "" || $idKategori <= 0) {
        $error = "Nama barang dan kategori wajib diisi.";
    } elseif (!kategori_milik($conn, $idKategori, $uid)) {
        $error = "Kategori tidak valid.";
    } elseif ($stok < 0 || $harga < 0) {
        $error = "Stok dan harga tidak boleh negatif.";
    } elseif ($stok > 2147483647 || $harga > 2147483647) {
        $error = "Stok atau harga terlalu besar.";
    } else {
        [$gambar, $errUpload] = upload_gambar($_FILES["gambar"], "../assets/upload/");

        if ($errUpload) {
            $error = $errUpload;
        } else {
            try {
                mysqli_begin_transaction($conn);

                $stmt = mysqli_prepare($conn,
                "INSERT INTO barang (id_user, nama_barang, id_kategori, stok, harga, gambar) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isiiis", $uid, $nama, $idKategori, $stok, $harga, $gambar);
                mysqli_stmt_execute($stmt);
                $idBaru = mysqli_insert_id($conn);

                if ($stok > 0) {
                    $tgl = date("Y-m-d");
                    $ket = "Stok awal";
                    $tr = mysqli_prepare($conn,
                        "INSERT INTO transaksi (id_barang, jenis, jumlah, tanggal, keterangan) VALUES (?, 'masuk', ?, ?, ?)");
                    mysqli_stmt_bind_param($tr, "iiss", $idBaru, $stok, $tgl, $ket);
                    mysqli_stmt_execute($tr);
                }

                mysqli_commit($conn);
                header("Location: dashboard.php");
                exit;
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                if ($gambar && is_file("../assets/upload/" . $gambar)) {
                    unlink("../assets/upload/" . $gambar);
                }
                $error = "Gagal menyimpan barang.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>

<body>
<?php include "../config/header.php"; ?>

<main>
    <section>
        <h2>Tambah Barang</h2>
        <?php if ($error): ?><p class="pesan-error"><?= e($error) ?></p><?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label>Nama barang
                <input type="text" name="nama_barang" value="<?= e($nama) ?>" required>
            </label>
            <label>Kategori
                <select name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php while ($k = mysqli_fetch_assoc($daftarKategori)): ?>
                        <option value="<?= (int)$k["id"] ?>" <?= $idKategori === (int)$k["id"] ? "selected" : "" ?>>
                            <?= e($k["nama_kategori"]) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Stok awal
                <input type="number" name="stok" min="0" placeholder="0"
            value="<?= $stok > 0 ? (int)$stok : "" ?>">
            </label>
            <label>Harga (Rp)
            <input type="text" inputmode="numeric" class="input-rupiah" name="harga"
            placeholder="0" autocomplete="off"
            value="<?= $harga > 0 ? (int)$harga : "" ?>" required>
            </label>
            <label>Foto (jpg, png, gif, maks 2 MB)
                <input type="file" name="gambar" accept="image/*">
            </label>
            <button type="submit">Simpan</button>
            <a href="dashboard.php">Batal</a>
        </form>
    </section>
</main>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
<script src="../assets/rupiah.js"></script>
</body>
</html>