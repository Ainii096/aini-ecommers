<?php
if (!isset($page_title)) {
    $page_title = 'Aynni Affiliate — Kurasi Objek & Ruang';
}
$active_nav = $active_nav ?? '';
$search_val = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$total_keranjang = cart_count();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<header class="editorial-header">
    <div class="container py-3">
        <div class="row align-items-center g-3">
            <!-- Kiri: Pencarian ramping bergaya garis bawah -->
            <div class="col-12 col-lg-4 order-3 order-lg-1">
                <form action="index.php" method="get" class="search-underline-form mx-auto mx-lg-0">
                    <input
                        type="search"
                        name="q"
                        class="search-underline-input"
                        placeholder="Cari objek kurasi..."
                        value="<?= e($search_val) ?>"
                        aria-label="Cari produk"
                    >
                    <button type="submit" class="search-underline-btn" aria-label="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>

            <!-- Tengah: Nama Toko Editorial -->
            <div class="col-6 col-lg-4 order-1 order-lg-2 text-start text-lg-center">
                <a href="index.php" class="d-inline-block">
                    <span class="brand-wordmark">Aynni Affiliate</span>
                    <span class="brand-sub">Kurasi Objek &amp; Ruang</span>
                </a>
            </div>

            <!-- Kanan: Tautan Admin CRUD & Keranjang -->
            <div class="col-6 col-lg-4 order-2 order-lg-3 d-flex align-items-center justify-content-end gap-3">
                <a href="index.php" class="nav-editorial-link d-none d-sm-inline-block <?= $active_nav === 'katalog' ? 'active' : '' ?>">
                    Katalog
                </a>
                <a href="admin.php" class="nav-editorial-link <?= $active_nav === 'admin' ? 'active' : '' ?>">
                    Admin CRUD
                </a>
                <a href="keranjang.php" class="cart-pill-btn">
                    <i class="bi bi-bag"></i>
                    <span class="d-none d-sm-inline">Keranjang</span>
                    <span class="cart-count-badge"><?= $total_keranjang ?></span>
                </a>
            </div>
        </div>
    </div>
</header>

<main class="pb-5">
