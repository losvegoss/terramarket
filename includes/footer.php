<?php
/**
 * includes/footer.php
 *
 * Penutup halaman publik/Customer: footer, wadah flash message untuk toast, dan pemuatan JavaScript.
 * Halaman dapat mengisi $pageScripts (mis. ['cart.js']) untuk memuat JavaScript tambahan.
 */
$pageScripts = $pageScripts ?? [];
?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="footer-brand">TerraMarket</p>
            <p>Toko produk ramah lingkungan. Beli barang hasil daur ulang, jual sampah terpilah Anda.</p>
        </div>
        <div>
            <p class="footer-title">Belanja</p>
            <a href="<?= e(url('products.php')) ?>">Semua produk</a>
            <a href="<?= e(url('customer/cart.php')) ?>">Keranjang</a>
            <a href="<?= e(url('customer/orders.php')) ?>">Riwayat pesanan</a>
        </div>
        <div>
            <p class="footer-title">Jual sampah</p>
            <a href="<?= e(url('customer/waste.php')) ?>">Ajukan penjualan</a>
            <a href="<?= e(url('about.php')) ?>">Tentang TerraMarket</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> TerraMarket. Proyek tugas akhir pengembangan web.</p>
    </div>
</footer>

<?php if (!empty($flash)): ?>
    <div id="flash-data" hidden data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>"></div>
<?php endif; ?>
<div class="toast-wrap" id="toast-wrap" aria-live="polite" aria-atomic="false"></div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
