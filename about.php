<?php
/**
 * about.php - Halaman Tentang Kami. Isi disediakan langsung oleh sistem (tidak dapat diedit dari Admin).
 */
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Tentang Kami';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<section class="about-banner">
    <img src="<?= e(asset('images/about-banner.jpg')) ?>" width="1600" height="480" alt="Perbukitan hijau dengan simbol daur ulang">
</section>

<section class="section">
    <div class="container prose-wrap">
        <h1>Tentang TerraMarket</h1>

        <h2>Profil</h2>
        <p>
            TerraMarket adalah toko online produk ramah lingkungan yang mengolah sampah terpilah menjadi barang bernilai guna.
            Seluruh produk dibuat dan dikelola langsung oleh tim TerraMarket. Di sini tidak ada penjual pihak ketiga:
            pelanggan berperan sebagai pembeli sekaligus pemasok bahan daur ulang.
        </p>

        <h2>Latar belakang</h2>
        <p>
            Sebagian besar sampah rumah tangga seperti plastik, kertas, tekstil, kayu, dan besi sebenarnya masih dapat dipakai kembali,
            tetapi sering berakhir di tempat pembuangan karena tidak ada saluran yang mudah dan jelas harganya.
            TerraMarket dibuat untuk menjembatani hal itu: bahan bekas mendapat harga yang pasti, dan hasil olahannya dijual kembali sebagai produk yang layak pakai.
        </p>

        <h2>Tujuan</h2>
        <ul>
            <li>Mengurangi jumlah sampah yang terbuang dengan memberi nilai ekonomi pada bahan bekas.</li>
            <li>Menyediakan produk harian dari bahan daur ulang dan upcycling yang terjangkau.</li>
            <li>Mempermudah masyarakat menyetorkan sampah terpilah dengan tarif yang transparan.</li>
        </ul>

        <h2>Visi</h2>
        <p>Menjadi toko yang membuat kebiasaan memakai ulang barang terasa wajar, mudah, dan menguntungkan bagi semua pihak.</p>

        <h2>Misi</h2>
        <ul>
            <li>Mengolah bahan daur ulang menjadi produk berkualitas dan aman dipakai.</li>
            <li>Menyediakan layanan pembelian sampah dengan tarif tetap per kilogram tanpa tawar-menawar.</li>
            <li>Menjaga proses jual beli yang jujur, mulai dari harga, stok, hingga verifikasi pembayaran.</li>
            <li>Mengajak pelanggan memilah sampah dari rumah.</li>
        </ul>

        <h2>Ekonomi sirkular</h2>
        <p>
            Ekonomi linier bekerja dengan pola ambil, buat, buang. Ekonomi sirkular mengubah pola itu menjadi lingkaran:
            bahan yang sudah dipakai dikumpulkan kembali, diolah, lalu dipakai lagi sehingga umur bahan menjadi lebih panjang
            dan sampah yang tersisa semakin sedikit. Di TerraMarket lingkaran itu berjalan dalam tiga langkah.
        </p>
        <figure>
            <img src="<?= e(asset('images/circular-economy.svg')) ?>" width="760" height="420"
                 alt="Tiga langkah: Customer menyetor sampah terpilah, TerraMarket mengolahnya, produk baru dibeli dan dipakai">
            <figcaption>Setor, olah, pakai. Customer bisa ikut di langkah pertama dan terakhir.</figcaption>
        </figure>

        <div class="about-actions">
            <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">Lihat produk</a>
            <a class="btn btn-outline" href="<?= e(url('customer/waste.php')) ?>">Jual sampah</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
