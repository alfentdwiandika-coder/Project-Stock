<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();
$id = (int)($_GET["id"] ?? $_POST["id"] ?? 0);

// hanya kategori milik akun yang login yang bisa ditemukan
$stmt = mysqli_prepare($conn, "SELECT id, nama_kategori FROM kategori WHERE id = ? AND id_user = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $uid);
mysqli_stmt_execute($stmt);
$kategori = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kategori) {
    header("Location: kategori.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama_kategori"] ?? "");
    $kategori["nama_kategori"] = $nama;

    if (!csrf_valid()) {
        $error = "Token tidak valid. Muat ulang halaman.";
    } elseif ($nama === "") {
        $error = "Nama kategori wajib diisi.";
    } else {
        // nama yang sama hanya dicek di antara kategori milik sendiri
        $cek = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ? AND id_user = ?");
        mysqli_stmt_bind_param($cek, "sii", $nama, $id, $uid);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Nama kategori sudah dipakai.";
        } else {
            $up = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ? WHERE id = ? AND id_user = ?");
            mysqli_stmt_bind_param($up, "sii", $nama, $id, $uid);
            mysqli_stmt_execute($up);
            header("Location: kategori.php");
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
    <title>Edit Kategori</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>
<body>
<?php include "../config/header.php"; ?>

<main>
    <section>
        <h2>Edit Kategori</h2>
        <?php if ($error): ?><p class="pesan-error"><?= e($error) ?></p><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$kategori["id"] ?>">
            <label>Nama kategori
                <input type="text" name="nama_kategori" value="<?= e($kategori["nama_kategori"]) ?>" required>
            </label>
            <button type="submit">Simpan</button>
            <a href="kategori.php">Batal</a>
        </form>
    </section>
</main>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>