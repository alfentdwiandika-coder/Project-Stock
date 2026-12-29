<?php
session_start();
include "../config/koneksi.php";

if (isset($_SESSION["user_id"])) {
    header("Location: ../pages/dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        header("Location: ../pages/dashboard.php");
        exit;
    }
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Stok Barang</title>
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
        <h2>Login</h2>
        <?php if ($error): ?><p class="pesan-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <form method="post">
            <label>Username
                <input type="text" name="username" required>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button type="submit">Masuk</button>
        </form>
        <p>Belum punya akun? <a href="register.php">Register</a></p>
    </section>
</main>

<footer>
    <p>&copy; <?= date("Y") ?> Stok Barang</p>
</footer>
</body>
</html>