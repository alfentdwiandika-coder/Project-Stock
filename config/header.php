<?php

?>
<header>
    <h1><a class="brand" href="dashboard.php">Stok Barang</a></h1>

    <button type="button" class="tema-toggle" id="temaToggle" aria-label="Ganti tema"></button>

    <button type="button" class="menu-toggle" id="menuToggle"
            aria-label="Buka menu" aria-expanded="false" aria-controls="menuUtama">
        <span></span><span></span><span></span>
    </button>

    <nav id="menuUtama">
        <a href="transaksi.php">Transaksi</a>
        <a href="kategori.php">Kategori</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="tambah.php">Tambah Barang</a>
        <a href="../auth/logout.php">Logout (<?= e($_SESSION["username"]) ?>)</a>
    </nav>
</header>

<script src="../assets/menu.js"></script>