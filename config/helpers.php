<?php
// Escape output, cegah XSS
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, "UTF-8");
}

// Token CSRF untuk form POST
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid() {
    return isset($_POST["csrf"], $_SESSION["csrf"])
        && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}

// Validasi dan simpan gambar. Return [nama_file, pesan_error]
function upload_gambar($file, $folder) {
    if ($file["error"] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return [null, "Upload gagal."];
    }
    if ($file["size"] > 2 * 1024 * 1024) {
        return [null, "Ukuran file maksimal 2 MB."];
    }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, ["jpg", "jpeg", "png", "gif"])) {
        return [null, "Ekstensi harus jpg, jpeg, png, atau gif."];
    }
    if (getimagesize($file["tmp_name"]) === false) {
        return [null, "File bukan gambar yang valid."];
    }
    $nama = bin2hex(random_bytes(8)) . "." . $ext;
    if (!move_uploaded_file($file["tmp_name"], $folder . $nama)) {
        return [null, "Gagal menyimpan file."];
    }
    return [$nama, null];
}

// id akun yang sedang login
function uid() {
    return (int)($_SESSION["user_id"] ?? 0);
}

// lima kategori awal untuk akun baru
function buat_kategori_awal($conn, $idUser) {
    $awal = ["Bahan Pokok", "Elektronik", "Furniture", "Alat Tulis", "Barang Pengemasan"];
    $stmt = mysqli_prepare($conn, "INSERT INTO kategori (id_user, nama_kategori) VALUES (?, ?)");
    foreach ($awal as $nama) {
        mysqli_stmt_bind_param($stmt, "is", $idUser, $nama);
        mysqli_stmt_execute($stmt);
    }
}

// true kalau kategori itu milik akun tersebut
function kategori_milik($conn, $idKategori, $idUser) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM kategori WHERE id = ? AND id_user = ?");
    mysqli_stmt_bind_param($stmt, "ii", $idKategori, $idUser);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    return mysqli_stmt_num_rows($stmt) > 0;
}