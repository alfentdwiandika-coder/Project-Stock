<?php
include "../config/auth.php";
include "../config/koneksi.php";
include "../config/helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_valid()) {
    header("Location: dashboard.php");
    exit;
}

$uid = uid();
$id = (int)($_POST["id"] ?? 0);

// barang milik akun lain tidak akan ditemukan di sini
$stmt = mysqli_prepare($conn, "SELECT gambar FROM barang WHERE id = ? AND id_user = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $uid);
mysqli_stmt_execute($stmt);
$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($barang) {
    $del = mysqli_prepare($conn, "DELETE FROM barang WHERE id = ? AND id_user = ?");
    mysqli_stmt_bind_param($del, "ii", $id, $uid);
    mysqli_stmt_execute($del);

    if ($barang["gambar"]) {
        $path = "../assets/upload/" . basename($barang["gambar"]);
        if (is_file($path)) {
            unlink($path);
        }
    }
}

header("Location: dashboard.php");
exit;