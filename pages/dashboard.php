<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

$uid = uid();

// ---- statistik: hanya barang dan transaksi milik akun yang login ----
$awalBulan = date("Y-m-01");
$awalBulanDepan = date("Y-m-01", strtotime("+1 month", strtotime($awalBulan)));
$awalEnam = date("Y-m-01", strtotime("-5 months", strtotime($awalBulan)));
$namaBulan = [1 => "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

// ringkasan barang
$stRingkas = mysqli_prepare($conn,
    "SELECT COUNT(*) AS jenis,
            COALESCE(SUM(stok), 0) AS total_stok,
            COALESCE(SUM(stok = 0), 0) AS habis,
            COALESCE(SUM(stok BETWEEN 1 AND 5), 0) AS menipis
     FROM barang
     WHERE id_user = ?");
mysqli_stmt_bind_param($stRingkas, "i", $uid);
mysqli_stmt_execute($stRingkas);
$ringkas = mysqli_fetch_assoc(mysqli_stmt_get_result($stRingkas));

// masuk dan keluar bulan ini
$stBulan = mysqli_prepare($conn,
    "SELECT COALESCE(SUM(CASE WHEN t.jenis = 'masuk' THEN t.jumlah END), 0) AS masuk,
            COALESCE(SUM(CASE WHEN t.jenis = 'keluar' THEN t.jumlah END), 0) AS keluar
     FROM transaksi t
     JOIN barang b ON t.id_barang = b.id
     WHERE b.id_user = ? AND t.tanggal >= ? AND t.tanggal < ?");
mysqli_stmt_bind_param($stBulan, "iss", $uid, $awalBulan, $awalBulanDepan);
mysqli_stmt_execute($stBulan);
$bulanIni = mysqli_fetch_assoc(mysqli_stmt_get_result($stBulan));

// grafik 6 bulan terakhir
$grafik = [];
for ($i = 0; $i < 6; $i++) {
    $ts = strtotime("+$i months", strtotime($awalEnam));
    $grafik[date("Y-m", $ts)] = [
        "label" => $namaBulan[(int)date("n", $ts)],
        "masuk" => 0,
        "keluar" => 0,
    ];
}

$stGrafik = mysqli_prepare($conn,
    "SELECT DATE_FORMAT(t.tanggal, '%Y-%m') AS bln, t.jenis, SUM(t.jumlah) AS total
     FROM transaksi t
     JOIN barang b ON t.id_barang = b.id
     WHERE b.id_user = ? AND t.tanggal >= ? AND t.tanggal < ?
     GROUP BY bln, t.jenis");
mysqli_stmt_bind_param($stGrafik, "iss", $uid, $awalEnam, $awalBulanDepan);
mysqli_stmt_execute($stGrafik);
$resGrafik = mysqli_stmt_get_result($stGrafik);
while ($g = mysqli_fetch_assoc($resGrafik)) {
    if (isset($grafik[$g["bln"]])) {
        $grafik[$g["bln"]][$g["jenis"]] = (int)$g["total"];
    }
}

$maks = 1;
foreach ($grafik as $g) {
    $maks = max($maks, $g["masuk"], $g["keluar"]);
}

// ---- daftar barang milik akun yang login, dengan pencarian dan filter ----
$cari = trim($_GET["cari"] ?? "");
$kat = (int)($_GET["kategori"] ?? 0);

$stKat = mysqli_prepare($conn, "SELECT id, nama_kategori FROM kategori WHERE id_user = ? ORDER BY nama_kategori");
mysqli_stmt_bind_param($stKat, "i", $uid);
mysqli_stmt_execute($stKat);
$daftarKategori = mysqli_stmt_get_result($stKat);

$sql = "SELECT b.id, b.nama_barang, b.stok, b.harga, b.gambar, k.nama_kategori
        FROM barang b
        JOIN kategori k ON b.id_kategori = k.id
        WHERE b.id_user = ? AND b.nama_barang LIKE ?";
$like = "%" . $cari . "%";

if ($kat > 0) {
    $sql .= " AND b.id_kategori = ? ORDER BY b.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isi", $uid, $like, $kat);
} else {
    $sql .= " ORDER BY b.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "is", $uid, $like);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

function status_stok($stok) {
    if ($stok <= 0) return ["Habis", "habis"];
    if ($stok <= 5) return ["Menipis", "menipis"];
    return ["Tersedia", "tersedia"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Stok</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>
<body>
<?php include "../config/header.php"; ?>

<main>
    <section class="statistik">
        <h2>Ringkasan</h2>

        <div class="stat-grid">
            <article class="stat">
                <span class="stat-label">Jenis barang</span>
                <strong><?= (int)$ringkas["jenis"] ?></strong>
            </article>
            <article class="stat">
                <span class="stat-label">Total stok</span>
                <strong><?= (int)$ringkas["total_stok"] ?></strong>
            </article>
            <article class="stat masuk">
                <span class="stat-label">Masuk bulan ini</span>
                <strong><?= (int)$bulanIni["masuk"] ?></strong>
            </article>
            <article class="stat keluar">
                <span class="stat-label">Keluar bulan ini</span>
                <strong><?= (int)$bulanIni["keluar"] ?></strong>
            </article>
            <article class="stat menipis">
                <span class="stat-label">Stok menipis</span>
                <strong><?= (int)$ringkas["menipis"] ?></strong>
            </article>
            <article class="stat habis">
                <span class="stat-label">Stok habis</span>
                <strong><?= (int)$ringkas["habis"] ?></strong>
            </article>
        </div>

        <h3>Masuk dan keluar, 6 bulan terakhir</h3>
        <div class="legend">
            <span class="dot masuk"></span> Masuk
            <span class="dot keluar"></span> Keluar
        </div>
        <div class="grafik">
            <?php foreach ($grafik as $g): ?>
                <div class="grafik-bulan">
                    <div class="batang-wrap">
                        <div class="batang masuk"
                             style="height: <?= round($g["masuk"] / $maks * 100) ?>%"
                             title="Masuk: <?= (int)$g["masuk"] ?>">
                            <small><?= (int)$g["masuk"] ?></small>
                        </div>
                        <div class="batang keluar"
                             style="height: <?= round($g["keluar"] / $maks * 100) ?>%"
                             title="Keluar: <?= (int)$g["keluar"] ?>">
                            <small><?= (int)$g["keluar"] ?></small>
                        </div>
                    </div>
                    <span class="grafik-label"><?= e($g["label"]) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="filter">
        <form method="get">
            <input type="text" name="cari" placeholder="Cari nama barang" value="<?= e($cari) ?>">
            <select name="kategori">
                <option value="0">Semua kategori</option>
                <?php while ($k = mysqli_fetch_assoc($daftarKategori)): ?>
                    <option value="<?= (int)$k["id"] ?>" <?= $kat === (int)$k["id"] ? "selected" : "" ?>>
                        <?= e($k["nama_kategori"]) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Cari</button>
        </form>
    </section>

    <section class="daftar">
        <?php if (mysqli_num_rows($hasil) === 0): ?>
            <p>Tidak ada barang ditemukan. <a href="tambah.php">Tambah barang</a></p>
        <?php else: ?>
        <div class="tabel-wrap">
            <table class="tabel-stack">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Barang</th>
                        <th>Kategori</th>
                        <th class="angka">Stok</th>
                        <th class="angka">Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
                    <?php [$label, $kelas] = status_stok((int)$row["stok"]); ?>
                    <tr>
                        <td data-label="Foto">
                            <?php if ($row["gambar"]): ?>
                                <img class="thumb" src="../assets/upload/<?= e($row["gambar"]) ?>" alt="<?= e($row["nama_barang"]) ?>">
                            <?php else: ?>
                                <span class="thumb thumb-kosong" aria-label="Tanpa foto"></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Barang"><span class="nama"><?= e($row["nama_barang"]) ?></span></td>
                        <td data-label="Kategori"><?= e($row["nama_kategori"]) ?></td>
                        <td data-label="Stok" class="angka"><?= (int)$row["stok"] ?></td>
                        <td data-label="Harga" class="angka">Rp <?= number_format((int)$row["harga"], 0, ",", ".") ?></td>
                        <td data-label="Status"><span class="status <?= e($kelas) ?>"><?= e($label) ?></span></td>
                        <td class="aksi">
                            <a href="edit.php?id=<?= (int)$row["id"] ?>">Edit</a>
                            <button type="button" class="btn-hapus"
                                    data-id="<?= (int)$row["id"] ?>"
                                    data-nama="<?= e($row["nama_barang"]) ?>">Hapus</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</main>

<dialog id="dialogHapus">
    <form method="post" action="hapus.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="hapusId">
        <h2>Hapus barang?</h2>
        <p>Barang <strong id="hapusNama"></strong> beserta riwayat transaksinya akan dihapus permanen.</p>
        <div class="dialog-aksi">
            <button type="button" class="btn-batal" id="hapusBatal">Batal</button>
            <button type="submit" class="btn-bahaya">Ya, hapus</button>
        </div>
    </form>
</dialog>

<script>
const dialog = document.getElementById("dialogHapus");

document.querySelectorAll(".btn-hapus").forEach(function (btn) {
    btn.addEventListener("click", function () {
        document.getElementById("hapusId").value = btn.dataset.id;
        document.getElementById("hapusNama").textContent = btn.dataset.nama;
        dialog.showModal();
    });
});

document.getElementById("hapusBatal").addEventListener("click", function () {
    dialog.close();
});

// klik area gelap di luar kotak = tutup
dialog.addEventListener("click", function (e) {
    if (e.target === dialog) dialog.close();
});
</script>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>
