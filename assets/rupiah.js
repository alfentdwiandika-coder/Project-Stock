document.querySelectorAll(".input-rupiah").forEach(function (input) {
    function format(nilai) {
        const angka = nilai.replace(/\D/g, "").replace(/^0+(?=\d)/, "");
        return angka.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    input.addEventListener("input", function () {
        const lama = input.value;
        const digitSebelumKursor = lama.slice(0, input.selectionStart).replace(/\D/g, "").length;
        const baru = format(lama);

        input.value = baru;

        let hitung = 0;
        let pos = 0;
        while (pos < baru.length && hitung < digitSebelumKursor) {
            if (/\d/.test(baru[pos])) hitung++;
            pos++;
        }
        input.setSelectionRange(pos, pos);
    });

    input.value = format(input.value);
});