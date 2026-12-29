// Tema terang atau gelap.
// File ini dimuat di <head> TANPA defer, supaya tema terpasang sebelum halaman tergambar (tidak berkedip).
(function () {
    const KUNCI = "tema-stok";
    const html = document.documentElement;

    function baca() {
        try { return localStorage.getItem(KUNCI); } catch (e) { return null; }
    }
    function simpan(nilai) {
        try { localStorage.setItem(KUNCI, nilai); } catch (e) { /* penyimpanan diblokir: abaikan */ }
    }

    // pilihan terakhir pengguna; kalau belum ada, ikuti pengaturan perangkat
    let tema = baca();
    if (tema !== "light" && tema !== "dark") {
        tema = window.matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark";
    }
    html.setAttribute("data-theme", tema);

    function perbarui(tombol) {
        const gelap = html.getAttribute("data-theme") === "dark";
        tombol.setAttribute("aria-label", gelap ? "Ganti ke tema terang" : "Ganti ke tema gelap");
        tombol.setAttribute("title", gelap ? "Tema terang" : "Tema gelap");
    }

    // tombol baru ada setelah halaman selesai dibaca
    document.addEventListener("DOMContentLoaded", function () {
        const tombol = document.getElementById("temaToggle");
        if (!tombol) return;

        perbarui(tombol);
        tombol.addEventListener("click", function () {
            const baru = html.getAttribute("data-theme") === "dark" ? "light" : "dark";
            html.setAttribute("data-theme", baru);
            simpan(baru);
            perbarui(tombol);
        });
    });
})();