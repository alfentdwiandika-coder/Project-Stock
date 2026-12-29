<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();
$error = "";
$sukses = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if (!csrf_valid()) {
        $error = "Token tidak valid. Muat ulang halaman.";

    } elseif ($aksi === "tambah") {
        $nama = trim($_POST["nama_kategori"] ?? "");

        if ($nama === "") {
            $error = "Nama kategori wajib diisi.";
        } else {
            $cek = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? AND id_user = ?");
            mysqli_stmt_bind_param($cek, "si", $nama, $uid);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                $error = "Kategori sudah ada.";
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO kategori (id_user, nama_kategori) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, "is", $uid, $nama);
                mysqli_stmt_execute($stmt);
                $sukses = "Kategori ditambahkan.";
            }
        }

    } elseif ($aksi === "hapus") {
        $id = (int)($_POST["id"] ?? 0);

        // kategori yang masih dipakai barang tidak boleh dihapus
        $cek = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM barang WHERE id_kategori = ? AND id_user = ?");
        mysqli_stmt_bind_param($cek, "ii", $id, $uid);
        mysqli_stmt_execute($cek);
        $jumlah = mysqli_fetch_assoc(mysqli_stmt_get_result($cek))["total"];

        if ($jumlah > 0) {
            $error = "Kategori masih dipakai $jumlah barang. Pindahkan atau hapus barangnya dulu.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE id = ? AND id_user = ?");
            mysqli_stmt_bind_param($stmt, "ii", $id, $uid);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $sukses = "Kategori dihapus.";
            } else {
                $error = "Kategori tidak ditemukan.";
            }
        }
    }
}

// daftar kategori milik akun yang login (dijalankan di setiap permintaan, bukan hanya saat POST)
$stmtDaftar = mysqli_prepare($conn,
    "SELECT k.id, k.nama_kategori, COUNT(b.id) AS jumlah
     FROM kategori k
     LEFT JOIN barang b ON b.id_kategori = k.id AND b.id_user = k.id_user
     WHERE k.id_user = ?
     GROUP BY k.id, k.nama_kategori
     ORDER BY k.nama_kategori");
mysqli_stmt_bind_param($stmtDaftar, "i", $uid);
mysqli_stmt_execute($stmtDaftar);
$daftar = mysqli_stmt_get_result($stmtDaftar);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>
<body>
<?php include "../config/header.php"; ?>

<main>
    <section>
        <h2>Kategori Barang</h2>
        <?php if ($error): ?><p class="pesan-error"><?= e($error) ?></p><?php endif; ?>
        <?php if ($sukses): ?><p class="pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

        <form method="post" class="form-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah">
            <input type="text" name="nama_kategori" placeholder="Nama kategori baru" required>
            <button type="submit">Tambah</button>
        </form>
    </section>

    <section>
        <div class="tabel-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kategori</th>
                        <th>Jumlah barang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($k = mysqli_fetch_assoc($daftar)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($k["nama_kategori"]) ?></td>
                        <td><?= (int)$k["jumlah"] ?></td>
                        <td class="aksi">
                            <a href="edit_kategori.php?id=<?= (int)$k["id"] ?>">Edit</a>
                            <button type="button" class="btn-hapus"
                                data-id="<?= (int)$k["id"] ?>"
                                data-nama="<?= e($k["nama_kategori"]) ?>"
                                data-jumlah="<?= (int)$k["jumlah"] ?>">Hapus</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<dialog id="dialogHapus">
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="id" id="hapusId">
        <h2 id="hapusJudul">Hapus kategori?</h2>
        <p>Kategori <strong id="hapusNama"></strong></p>
        <p id="hapusTeks"></p>
        <div class="dialog-aksi">
            <button type="button" class="btn-batal" id="hapusBatal">Batal</button>
            <button type="submit" class="btn-bahaya" id="hapusYa">Ya, hapus</button>
        </div>
    </form>
</dialog>

<script>
const dialog = document.getElementById("dialogHapus");
const tombolYa = document.getElementById("hapusYa");
const tombolBatal = document.getElementById("hapusBatal");

document.querySelectorAll(".btn-hapus").forEach(function (btn) {
    btn.addEventListener("click", function () {
        const jumlah = parseInt(btn.dataset.jumlah, 10) || 0;

        document.getElementById("hapusId").value = btn.dataset.id;
        document.getElementById("hapusNama").textContent = btn.dataset.nama;

        if (jumlah > 0) {
            document.getElementById("hapusJudul").textContent = "Belum bisa dihapus";
            document.getElementById("hapusTeks").textContent =
                "Kategori ini masih dipakai " + jumlah + " barang. Pindahkan atau hapus barangnya dulu.";
            tombolYa.hidden = true;
            tombolBatal.textContent = "Tutup";
        } else {
            document.getElementById("hapusJudul").textContent = "Hapus kategori?";
            document.getElementById("hapusTeks").textContent = "Kategori akan dihapus permanen.";
            tombolYa.hidden = false;
            tombolBatal.textContent = "Batal";
        }
        dialog.showModal();
    });
});

tombolBatal.addEventListener("click", function () {
    dialog.close();
});

dialog.addEventListener("click", function (e) {
    if (e.target === dialog) dialog.close();
});
</script>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>