</main>

        <footer class="app-footer">
            &copy; <?= date('Y') ?> <?= htmlspecialchars($nama_warnet ?? 'NEXUS', ENT_QUOTES, 'UTF-8') ?>
            &middot; Sistem Manajemen Billing Warnet
        </footer>
    </div><!-- /.app-body -->
</div><!-- /.app -->

<?php
// Halaman Billing: set $pakai_timer = true sebelum include header agar assets/timer.js dimuat.
if (!empty($pakai_timer)): ?>
<script src="<?= htmlspecialchars($ke_root ?? '', ENT_QUOTES, 'UTF-8') ?>assets/timer.js"></script>
<?php endif; ?>
<script>
/* JavaScript minimal sesuai NFR-09: hanya confirm() dan window.print(). */
(function () {
    // Konfirmasi hapus: <button/a data-konfirmasi="Hapus komputer ini?">
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-konfirmasi]');
        if (el && !window.confirm(el.getAttribute('data-konfirmasi'))) { e.preventDefault(); }
    });
    // Cetak struk: <button type="button" data-cetak-struk>
    document.querySelectorAll('[data-cetak-struk]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.body.classList.add('cetak-struk');
            window.print();
            document.body.classList.remove('cetak-struk');
        });
    });
    // Cetak laporan: <button type="button" data-cetak>
    document.querySelectorAll('[data-cetak]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });
})();
</script>
</body>
</html>