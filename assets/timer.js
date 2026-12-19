/**
 * Timer sesi aktif untuk halaman Billing (FR-BIL-02).
 *
 * Kontrak atribut pada setiap <tr class="sesi">:
 * - data-detik : detik pemakaian dari server saat halaman dimuat
 * - data-batas : batas durasi paket dalam detik (hanya untuk jenis Paket)
 *
 * Sel yang diperbarui:
 * - .timer-berjalan : durasi berjalan (HH:MM:SS)
 * - .timer-sisa     : sisa waktu (HH:MM:SS atau Habis +MM:SS)
 *
 * Class penanda pada <tr>:
 * - timer-hampir : sisa waktu <= 300 detik (5 menit)
 * - timer-habis  : sisa waktu < 0 (melewati batas paket)
 */
(function () {
    'use strict';

    // Tambahkan angka 0 di depan jika kurang dari 10 (misal 5 -> "05")
    function duaDigit(angka) {
        return angka < 10 ? '0' + angka : String(angka);
    }

    // Format total detik menjadi HH:MM:SS
    function formatJamMenitDetik(totalDetik) {
        var detik = Math.max(0, totalDetik);
        var jam   = Math.floor(detik / 3600);
        var menit = Math.floor((detik % 3600) / 60);
        var sisa  = detik % 60;
        return duaDigit(jam) + ':' + duaDigit(menit) + ':' + duaDigit(sisa);
    }

    // Format kelebihan waktu menjadi Habis +MM:SS
    function formatHabis(detikLebih) {
        var menit = Math.floor(detikLebih / 60);
        var detik = detikLebih % 60;
        return 'Habis +' + duaDigit(menit) + ':' + duaDigit(detik);
    }

    // Perbarui tampilan satu baris sesi berdasarkan data-detik dan data-batas
    function perbaruiBaris(baris, tambahDetik) {
        var detik = parseInt(baris.getAttribute('data-detik'), 10);
        if (isNaN(detik) || detik < 0) {
            detik = 0;
        }

        if (tambahDetik) {
            detik += 1;
            baris.setAttribute('data-detik', String(detik));
        }

        var selBerjalan = baris.querySelector('.timer-berjalan');
        if (selBerjalan) {
            selBerjalan.textContent = formatJamMenitDetik(detik);
        }

        // Hanya baris jenis Paket yang memiliki atribut data-batas
        var attrBatas = baris.getAttribute('data-batas');
        if (attrBatas === null || attrBatas === '') {
            return;
        }

        var batas   = parseInt(attrBatas, 10);
        var selSisa = baris.querySelector('.timer-sisa');
        if (isNaN(batas)) {
            return;
        }

        var sisa = batas - detik;

        if (sisa < 0) {
            // K-05: sesi tidak berhenti otomatis, waktu lebih terus bertambah
            baris.classList.remove('timer-hampir');
            baris.classList.add('timer-habis');
            if (selSisa) {
                selSisa.textContent = formatHabis(Math.abs(sisa));
            }
        } else if (sisa <= 300) {
            // Sisa <= 5 menit (300 detik): tandai baris kuning
            baris.classList.remove('timer-habis');
            baris.classList.add('timer-hampir');
            if (selSisa) {
                selSisa.textContent = formatJamMenitDetik(sisa);
            }
        } else {
            baris.classList.remove('timer-hampir');
            baris.classList.remove('timer-habis');
            if (selSisa) {
                selSisa.textContent = formatJamMenitDetik(sisa);
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var daftarBaris = document.querySelectorAll('tr.sesi');
        if (daftarBaris.length === 0) {
            return;
        }

        // Terapkan status class awal segera saat halaman selesai dimuat
        for (var i = 0; i < daftarBaris.length; i++) {
            perbaruiBaris(daftarBaris[i], false);
        }

        // Tambah 1 detik setiap 1000 ms tanpa reload halaman
        setInterval(function () {
            for (var j = 0; j < daftarBaris.length; j++) {
                perbaruiBaris(daftarBaris[j], true);
            }
        }, 1000);
    });
})();
