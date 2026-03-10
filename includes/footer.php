    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="<?= baseUrl() ?>" class="footer-logo">
                        <span class="logo-icon">📖</span>
                        <span class="logo-text">Komik<span class="logo-accent">Station</span></span>
                    </a>
                    <p class="footer-desc">Platform baca komik online terlengkap. Nikmati ribuan manga, manhwa, dan manhua favorit kamu secara gratis.</p>
                </div>
                <div class="footer-links-group">
                    <h4>Navigasi</h4>
                    <a href="<?= baseUrl() ?>">Home</a>
                    <a href="<?= baseUrl('browse.php') ?>">Browse</a>
                    <a href="<?= baseUrl('browse.php?origin=manga') ?>">Manga</a>
                    <a href="<?= baseUrl('browse.php?origin=manhwa') ?>">Manhwa</a>
                    <a href="<?= baseUrl('browse.php?origin=manhua') ?>">Manhua</a>
                </div>
                <div class="footer-links-group">
                    <h4>Genre Populer</h4>
                    <a href="<?= baseUrl('browse.php?genre=action') ?>">Action</a>
                    <a href="<?= baseUrl('browse.php?genre=fantasy') ?>">Fantasy</a>
                    <a href="<?= baseUrl('browse.php?genre=romance') ?>">Romance</a>
                    <a href="<?= baseUrl('browse.php?genre=comedy') ?>">Comedy</a>
                    <a href="<?= baseUrl('browse.php?genre=adventure') ?>">Adventure</a>
                </div>
                <div class="footer-links-group">
                    <h4>Informasi</h4>
                    <a href="#">Tentang Kami</a>
                    <a href="#">Kebijakan Privasi</a>
                    <a href="#">Syarat & Ketentuan</a>
                    <a href="#">Kontak</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> KomikStation. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>
