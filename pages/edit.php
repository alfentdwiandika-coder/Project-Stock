<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();
$id = (int)($_GET["id"] ?? $_POST["id"] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT id, nama_barang, id_kategori, stok, harga, gambar FROM barang WHERE id = ? AND id_user = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $uid);
mysqli_stmt_execute($stmt);
$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$barang) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$stmtKat = mysqli_prepare($conn, "SELECT id, nama_kategori FROM kategori WHERE id_user = ? ORDER BY nama_kategori");
mysqli_stmt_bind_param($stmtKat, "i", $uid);
mysqli_stmt_execute($stmtKat);
$daftarKategori = mysqli_stmt_get_result($stmtKat);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_barang"] ?? "");
    $idKategori = (int)($_POST["id_kategori"] ?? 0);
    $harga = (int)preg_replace('/\D/', '', $_POST["harga"] ?? "");

    $barang["nama_barang"] = $nama;
    $barang["id_kategori"] = $idKategori;
    $barang["harga"] = $harga;

    if (!csrf_valid()) {
        $error = "Token tidak valid. Muat ulang halaman.";
    } elseif ($nama === "" || $idKategori <= 0) {
        $error = "Nama barang dan kategori wajib diisi.";
    } elseif (!kategori_milik($conn, $idKategori, $uid)) {
        $error = "Kategori tidak valid.";
    } elseif ($harga < 0) {
        $error = "Harga tidak boleh negatif.";
    } elseif ($harga > 2147483647) {
        $error = "Harga terlalu besar.";
    } else {
        [$gambarBaru, $errUpload] = upload_gambar($_FILES["gambar"], "../assets/upload/");

        if ($errUpload) {
            $error = $errUpload;
        } else {
            $gambarLama = $barang["gambar"];
            $gambarSimpan = $gambarBaru ?? $gambarLama;

            $up = mysqli_prepare($conn,
                "UPDATE barang SET nama_barang = ?, id_kategori = ?, harga = ?, gambar = ? WHERE id = ? AND id_user = ?"
            );
            mysqli_stmt_bind_param($up, "siisii", $nama, $idKategori, $harga, $gambarSimpan, $id, $uid);
            mysqli_stmt_execute($up);

            if ($gambarBaru && $gambarLama) {
                $path = "../assets/upload/" . basename($gambarLama);
                if (is_file($path)) {
                    unlink($path);
                }
            }
            header("Location: dashboard.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>

<body>
<?php include "../config/header.php"; ?>

<main>
    <section>
        <h2>Edit Barang</h2>
        <?php if ($error): ?><p class="pesan-error"><?= e($error) ?></p><?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$barang["id"] ?>">
            <label>Nama barang
                <input type="text" name="nama_barang" value="<?= e($barang["nama_barang"]) ?>" required>
            </label>
            <label>Kategori
                <select name="id_kategori" required>
                    <?php while ($k = mysqli_fetch_assoc($daftarKategori)): ?>
                        <option value="<?= (int)$k["id"] ?>" <?= (int)$barang["id_kategori"] === (int)$k["id"] ? "selected" : "" ?>>
                            <?= e($k["nama_kategori"]) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <p>Stok saat ini: <strong><?= (int)$barang["stok"] ?></strong>
            (ubah lewat menu <a href="transaksi.php">Transaksi</a>)</p>
            <label>Harga (Rp)
            <input type="text" inputmode="numeric" class="input-rupiah" name="harga"
            placeholder="0" autocomplete="off"
            value="<?= (int)$barang["harga"] ?>" required>
            </label>
            <?php if ($barang["gambar"]): ?>
                <p>Foto saat ini:</p>
                <img src="../assets/upload/<?= e($barang["gambar"]) ?>" alt="<?= e($barang["nama_barang"]) ?>" width="120">
            <?php endif; ?>
            <label>Ganti foto (kosongkan jika tidak diganti)
                <input type="file" name="gambar" accept="image/*">
            </label>

            <button type="submit">Simpan Perubahan</button>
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