// Buka dan tutup menu hamburger di layar kecil.
(function () {
    const tombol = document.getElementById("menuToggle");
    const menu = document.getElementById("menuUtama");
    if (!tombol || !menu) return;

    function atur(buka) {
        menu.classList.toggle("terbuka", buka);
        tombol.setAttribute("aria-expanded", buka ? "true" : "false");
        tombol.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
    }

    tombol.addEventListener("click", function () {
        atur(!menu.classList.contains("terbuka"));
    });

    // tombol Esc menutup menu
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") atur(false);
    });

    // memilih salah satu tautan menutup menu
    menu.addEventListener("click", function (e) {
        if (e.target.closest("a")) atur(false);
    });

    // layar melebar ke ukuran desktop: kembalikan ke keadaan awal
    window.matchMedia("(min-width: 821px)").addEventListener("change", function (e) {
        if (e.matches) atur(false);
    });
})();