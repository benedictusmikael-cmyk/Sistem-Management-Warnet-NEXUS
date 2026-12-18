
(function () {
    'use strict';

    var daftar = [];

    function dua(n) { return (n < 10 ? '0' : '') + n; }

    function format(detik) {
        detik = Math.max(0, Math.floor(detik));
        var j = Math.floor(detik / 3600);
        var m = Math.floor((detik % 3600) / 60);
        var d = detik % 60;
        return dua(j) + ':' + dua(m) + ':' + dua(d);
    }

    function angka(nilai, bawaan) {
        var n = parseInt(nilai, 10);
        return isNaN(n) ? bawaan : n;
    }

    function siapkan() {
        var elemen = document.querySelectorAll('.timer[data-detik]');
        var sekarang = performance.now();
        for (var i = 0; i < elemen.length; i++) {
            var el = elemen[i];
            daftar.push({
                el: el,
                baris: el.closest('tr'),
                awal: angka(el.getAttribute('data-detik'), 0),
                batas: angka(el.getAttribute('data-batas'), 0),
                peringatan: angka(el.getAttribute('data-peringatan'), 5) * 60,
                mode: el.getAttribute('data-tampil') === 'sisa' ? 'sisa' : 'berjalan',
                mulai: sekarang
            });
        }
    }

    function setKelas(item, kelas, aktif) {
        item.el.classList[aktif ? 'add' : 'remove'](kelas);
        if (item.baris) { item.baris.classList[aktif ? 'add' : 'remove'](kelas); }
    }

    function perbarui() {
        var sekarang = performance.now();
        for (var i = 0; i < daftar.length; i++) {
            var t = daftar[i];
            var berjalan = t.awal + (sekarang - t.mulai) / 1000;
            var teks;
            var habis = false;
            var hampir = false;

            if (t.batas > 0) {
                var sisa = t.batas - berjalan;
                habis = sisa <= 0;
                hampir = !habis && sisa <= t.peringatan;
                if (t.mode === 'sisa') {
                    teks = habis ? 'Habis +' + format(-sisa) : format(sisa);
                } else {
                    teks = format(berjalan);
                }
            } else {
                teks = format(berjalan);
            }

            if (t.el.textContent !== teks) { t.el.textContent = teks; }
            setKelas(t, 'timer-hampir', hampir);
            setKelas(t, 'timer-habis', habis);
            t.el.classList[habis ? 'add' : 'remove']('berkedip');
        }
    }

    function mulai() {
        siapkan();
        if (!daftar.length) { return; }
        perbarui();
        setInterval(perbarui, 1000);
        // Saat tab kembali terlihat, langsung sinkron (browser menunda timer di tab latar).
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { perbarui(); }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();