<?php
session_start();
include "../config/koneksi.php";
include "../config/helpers.php";

$error = "";
$sukses = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $konfirmasi = $_POST["konfirmasi"];

    if ($username === "" || $password === "") {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Username sudah dipakai.";
        } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
try {
    mysqli_begin_transaction($conn);

    $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $username, $hash);
    mysqli_stmt_execute($stmt);
    buat_kategori_awal($conn, mysqli_insert_id($conn));

    mysqli_commit($conn);
    $sukses = "Registrasi berhasil. Silakan login.";
} catch (Throwable $ex) {
    mysqli_rollback($conn);
    $error = "Registrasi gagal, coba lagi.";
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
    <title>Register | Stok Barang</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/tema.js"></script>
</head>
<body class="halaman-auth">
<header>
    <h1><a class="brand" href="login.php">Stok Barang</a></h1>
    <button type="button" class="tema-toggle" id="temaToggle" aria-label="Ganti tema"></button>
    <nav>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </nav>
</header>

<main>
    <section class="kotak-auth">
        <h2>Register</h2>
        <?php if ($error): ?><p class="pesan-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <?php if ($sukses): ?><p class="pesan-sukses"><?= htmlspecialchars($sukses) ?></p><?php endif; ?>
        <form method="post">
            <label>Username
                <input type="text" name="username" required>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <label>Konfirmasi Password
                <input type="password" name="konfirmasi" required>
            </label>
            <button type="submit">Daftar</button>
        </form>
        <p>Sudah punya akun? <a href="login.php">Login</a></p>
    </section>
</main>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>