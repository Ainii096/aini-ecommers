<?php
require_once __DIR__ . '/koneksi.php';

// Proses Tambah ke Keranjang (POST + PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    $id_produk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
    $redirect_query = trim((string)($_POST['redirect_query'] ?? ''));

    if ($id_produk) {
        $stmt = $koneksi->prepare('SELECT id_produk, nama_produk, stok FROM produk WHERE id_produk = ?');
        $stmt->bind_param('i', $id_produk);
        $stmt->execute();
        $produk = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$produk) {
            $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Produk tidak ditemukan.'];
        } elseif ((int)$produk['stok'] <= 0) {
            $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Maaf, stok "' . $produk['nama_produk'] . '" sedang habis.'];
        } else {
            if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
                $_SESSION['keranjang'] = [];
            }
            $qty_sekarang = (int)($_SESSION['keranjang'][$id_produk] ?? 0);
            if ($qty_sekarang + 1 > (int)$produk['stok']) {
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'text' => 'Jumlah "' . $produk['nama_produk'] . '" di keranjang sudah mencapai batas stok tersedia (' . (int)$produk['stok'] . ').'
                ];
            } else {
                $_SESSION['keranjang'][$id_produk] = $qty_sekarang + 1;
                $_SESSION['flash'] = [
                    'type' => 'success',
                    'text' => '"' . $produk['nama_produk'] . '" berhasil ditambahkan ke keranjang.'
                ];
            }
        }
    }

    $target = 'index.php' . ($redirect_query !== '' ? '?' . $redirect_query : '');
    header('Location: ' . $target);
    exit;
}

// Filter pencarian & kategori
$q = trim((string)($_GET['q'] ?? ''));
$kategori_aktif = trim((string)($_GET['kategori'] ?? ''));

// Ambil daftar kategori unik
$kategori_list = [];
$res_kat = $koneksi->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori ASC');
while ($row_kat = $res_kat->fetch_assoc()) {
    if (!empty($row_kat['kategori'])) {
        $kategori_list[] = $row_kat['kategori'];
    }
}

// Query produk sesuai filter
$sql = 'SELECT id_produk, nama_produk, kategori, harga, stok, deskripsi, gambar FROM produk WHERE 1=1';
$types = '';
$params = [];

if ($q !== '') {
    $sql .= ' AND (nama_produk LIKE ? OR deskripsi LIKE ? OR kategori LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($kategori_aktif !== '') {
    $sql .= ' AND kategori = ?';
    $types .= 's';
    $params[] = $kategori_aktif;
}

$sql .= ' ORDER BY id_produk ASC';

$stmt_prod = $koneksi->prepare($sql);
if ($types !== '') {
    $stmt_prod->bind_param($types, ...$params);
}
$stmt_prod->execute();
$produk_result = $stmt_prod->get_result();
$produk_items = $produk_result->fetch_all(MYSQLI_ASSOC);
$stmt_prod->close();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Query string untuk redirect kembali setelah tambah keranjang
$current_qs = http_build_query(array_filter([
    'q' => $q,
    'kategori' => $kategori_aktif,
], static fn($v) => $v !== ''));

$page_title = 'Atelier Aini — Katalog Kurasi Editorial';
$active_nav = 'katalog';
include __DIR__ . '/includes/header.php';
?>

<!-- Editorial Magazine Hero -->
<section class="editorial-hero">
    <div class="container">
        <div class="row align-items-end gy-4">
            <div class="col-lg-8">
                <p class="editorial-kicker mb-3">Edisi Kurasi 04 &mdash; Objek Harian</p>
                <h1 class="editorial-headline mb-3">
                    Benda Sederhana untuk Ruang yang Tenang.
                </h1>
                <p class="editorial-lead mb-0">
                    Koleksi terbatas keramik, pencahayaan, dan perlengkapan keseharian bernuansa hangat yang dirancang untuk bertahan lama di ruang Anda.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <span class="text-muted-warm small">
                    Menampilkan <strong class="text-charcoal"><?= count($produk_items) ?></strong> objek kurasi
                </span>
            </div>
        </div>

        <!-- Filter Kategori Minimalis -->
        <div class="category-strip mt-4">
            <?php
            $all_qs = $q !== '' ? '?q=' . urlencode($q) : '';
            ?>
            <a href="index.php<?= $all_qs ?>" class="category-link <?= $kategori_aktif === '' ? 'active' : '' ?>">
                Semua Koleksi
            </a>
            <?php foreach ($kategori_list as $kat): ?>
                <?php
                $kat_qs = http_build_query(array_filter([
                    'q' => $q,
                    'kategori' => $kat,
                ], static fn($v) => $v !== ''));
                ?>
                <a href="index.php?<?= e($kat_qs) ?>" class="category-link <?= $kategori_aktif === $kat ? 'active' : '' ?>">
                    <?= e($kat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Katalog Produk Bergaya Galeri -->
<section class="pt-4 mt-2">
    <div class="container">
        <?php if ($flash): ?>
            <div class="alert-editorial <?= $flash['type'] === 'success' ? 'alert-success-warm' : '' ?> d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <span><?= e($flash['text']) ?></span>
                <?php if ($flash['type'] === 'success'): ?>
                    <a href="keranjang.php" class="text-terracotta fw-semibold small text-decoration-underline">
                        Lihat Keranjang &rarr;
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($q !== '' || $kategori_aktif !== ''): ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                <div class="small text-muted-warm">
                    Filter aktif:
                    <?php if ($q !== ''): ?>
                        <span class="text-charcoal fw-medium">"<?= e($q) ?>"</span>
                    <?php endif; ?>
                    <?php if ($kategori_aktif !== ''): ?>
                        <span class="text-charcoal fw-medium"><?= $q !== '' ? ' &bull; ' : '' ?><?= e($kategori_aktif) ?></span>
                    <?php endif; ?>
                </div>
                <a href="index.php" class="small text-terracotta fw-medium">Reset Filter</a>
            </div>
        <?php endif; ?>

        <?php if (empty($produk_items)): ?>
            <div class="editorial-surface p-5 text-center my-4">
                <p class="font-serif fs-4 mb-2">Objek tidak ditemukan</p>
                <p class="text-muted-warm mb-3">Coba kata kunci lain atau jelajahi seluruh koleksi kami.</p>
                <a href="index.php" class="btn btn-editorial-outline">Tampilkan Semua Koleksi</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                <?php foreach ($produk_items as $item): ?>
                    <?php
                    $id_p = (int)$item['id_produk'];
                    $stok = (int)$item['stok'];
                    $di_keranjang = (int)($_SESSION['keranjang'][$id_p] ?? 0);

                    if ($stok <= 0) {
                        $dot_class = 'empty';
                        $stok_label = 'Habis';
                    } elseif ($stok <= 5) {
                        $dot_class = 'low';
                        $stok_label = 'Terbatas (' . $stok . ')';
                    } else {
                        $dot_class = 'available';
                        $stok_label = 'Tersedia (' . $stok . ')';
                    }
                    ?>
                    <div class="col">
                        <article class="product-card">
                            <div class="product-img-frame">
                                <img
                                    src="<?= e(product_image($item['gambar'])) ?>"
                                    alt="<?= e($item['nama_produk']) ?>"
                                    loading="lazy"
                                >
                            </div>
                            <div class="product-card-body">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="product-category-label mb-0"><?= e($item['kategori']) ?></span>
                                    <?php if ($di_keranjang > 0): ?>
                                        <span class="small text-terracotta fw-medium" style="font-size: 0.72rem;">
                                            <?= $di_keranjang ?> di tas
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="product-title"><?= e($item['nama_produk']) ?></h2>

                                <?php if (!empty($item['deskripsi'])): ?>
                                    <p class="product-desc-clamp"><?= e($item['deskripsi']) ?></p>
                                <?php endif; ?>

                                <div class="product-meta-row">
                                    <span class="product-price"><?= rupiah($item['harga']) ?></span>
                                    <span class="stock-status">
                                        <span class="stock-dot <?= $dot_class ?>"></span>
                                        <?= e($stok_label) ?>
                                    </span>
                                </div>

                                <form method="post" action="index.php" class="mt-1">
                                    <input type="hidden" name="id_produk" value="<?= $id_p ?>">
                                    <input type="hidden" name="redirect_query" value="<?= e($current_qs) ?>">
                                    <button
                                        type="submit"
                                        name="tambah_keranjang"
                                        value="1"
                                        class="btn btn-terracotta w-100"
                                        <?= $stok <= 0 ? 'disabled' : '' ?>
                                    >
                                        <?= $stok <= 0 ? 'Stok Habis' : 'Tambah ke Keranjang' ?>
                                    </button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
