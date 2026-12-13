<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Proses aksi keranjang (Update jumlah, Hapus item, Kosongkan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id_produk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);

    if ($aksi === 'update_qty' && $id_produk) {
        $jumlah = (int)($_POST['jumlah'] ?? 0);
        if (isset($_POST['delta'])) {
            $jumlah = (int)($_SESSION['keranjang'][$id_produk] ?? 0) + (int)$_POST['delta'];
        }

        if ($jumlah <= 0) {
            unset($_SESSION['keranjang'][$id_produk]);
            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Produk dihapus dari keranjang.'];
        } else {
            $stmt = $koneksi->prepare('SELECT nama_produk, stok FROM produk WHERE id_produk = ?');
            $stmt->bind_param('i', $id_produk);
            $stmt->execute();
            $prod = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$prod) {
                unset($_SESSION['keranjang'][$id_produk]);
                $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Produk sudah tidak tersedia.'];
            } elseif ((int)$prod['stok'] <= 0) {
                unset($_SESSION['keranjang'][$id_produk]);
                $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Stok "' . $prod['nama_produk'] . '" habis sehingga dikeluarkan dari keranjang.'];
            } elseif ($jumlah > (int)$prod['stok']) {
                $_SESSION['keranjang'][$id_produk] = (int)$prod['stok'];
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'text' => 'Jumlah "' . $prod['nama_produk'] . '" disesuaikan ke batas stok maksimal (' . (int)$prod['stok'] . ').'
                ];
            } else {
                $_SESSION['keranjang'][$id_produk] = $jumlah;
                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Jumlah "' . $prod['nama_produk'] . '" diperbarui.'];
            }
        }
    } elseif ($aksi === 'hapus' && $id_produk) {
        unset($_SESSION['keranjang'][$id_produk]);
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Item dihapus dari keranjang.'];
    } elseif ($aksi === 'kosongkan') {
        $_SESSION['keranjang'] = [];
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Keranjang telah dikosongkan.'];
    }

    header('Location: keranjang.php');
    exit;
}

// Ambil detail produk untuk seluruh item di keranjang
$items = [];
$grand_total = 0;
$total_unit = 0;
$stock_notices = [];

if (!empty($_SESSION['keranjang'])) {
    $ids = array_map('intval', array_keys($_SESSION['keranjang']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $koneksi->prepare("SELECT id_produk, nama_produk, kategori, harga, stok, gambar FROM produk WHERE id_produk IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();

    $produk_map = [];
    while ($row = $res->fetch_assoc()) {
        $produk_map[(int)$row['id_produk']] = $row;
    }
    $stmt->close();

    foreach ($_SESSION['keranjang'] as $id_p => $qty) {
        $id_p = (int)$id_p;
        $qty = (int)$qty;
        if (!isset($produk_map[$id_p])) {
            unset($_SESSION['keranjang'][$id_p]);
            continue;
        }
        $p = $produk_map[$id_p];
        $stok = (int)$p['stok'];

        if ($stok <= 0) {
            unset($_SESSION['keranjang'][$id_p]);
            $stock_notices[] = '"' . $p['nama_produk'] . '" habis stok dan telah dihapus dari keranjang.';
            continue;
        }
        if ($qty > $stok) {
            $qty = $stok;
            $_SESSION['keranjang'][$id_p] = $qty;
            $stock_notices[] = 'Jumlah "' . $p['nama_produk'] . '" disesuaikan mengikuti stok tersisa (' . $stok . ').';
        }

        $subtotal = (int)$p['harga'] * $qty;
        $grand_total += $subtotal;
        $total_unit += $qty;

        $items[] = [
            'id_produk' => $id_p,
            'nama_produk' => $p['nama_produk'],
            'kategori' => $p['kategori'],
            'harga' => (int)$p['harga'],
            'stok' => $stok,
            'gambar' => $p['gambar'],
            'jumlah' => $qty,
            'subtotal' => $subtotal,
        ];
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Keranjang Belanja — Atelier Aini';
$active_nav = 'keranjang';
include __DIR__ . '/includes/header.php';
?>

<section class="editorial-page-header">
    <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <p class="editorial-kicker mb-2">Pilihan Anda</p>
                <h1 class="editorial-page-title">Keranjang Belanja</h1>
            </div>
            <a href="index.php" class="nav-editorial-link">
                &larr; Lanjut Menjelajah Katalog
            </a>
        </div>
    </div>
</section>

<div class="container">
    <?php if ($flash): ?>
        <div class="alert-editorial <?= $flash['type'] === 'success' ? 'alert-success-warm' : '' ?> mb-4">
            <?= e($flash['text']) ?>
        </div>
    <?php endif; ?>

    <?php foreach ($stock_notices as $notice): ?>
        <div class="alert-editorial mb-3"><?= e($notice) ?></div>
    <?php endforeach; ?>

    <?php if (empty($items)): ?>
        <div class="editorial-surface p-5 text-center my-4">
            <i class="bi bi-bag fs-1 text-muted-warm d-block mb-3"></i>
            <h2 class="font-serif fs-3 mb-2">Keranjang Anda masih kosong</h2>
            <p class="text-muted-warm mb-4">Temukan objek kurasi hangat untuk melengkapi meja dan ruang Anda.</p>
            <a href="index.php" class="btn btn-terracotta px-4">Jelajahi Katalog</a>
        </div>
    <?php else: ?>
        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="editorial-surface overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-editorial align-middle">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img
                                                    src="<?= e(product_image($it['gambar'])) ?>"
                                                    alt="<?= e($it['nama_produk']) ?>"
                                                    class="thumb-4x3 flex-shrink-0"
                                                >
                                                <div>
                                                    <div class="product-category-label mb-0"><?= e($it['kategori']) ?></div>
                                                    <div class="font-serif fs-6 fw-medium text-charcoal">
                                                        <?= e($it['nama_produk']) ?>
                                                    </div>
                                                    <div class="small text-muted-warm">
                                                        Stok tersisa: <?= $it['stok'] ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end tabular-nums text-nowrap">
                                            <?= rupiah($it['harga']) ?>
                                        </td>
                                        <td class="text-center">
                                            <form method="post" action="keranjang.php" class="d-inline-flex align-items-center gap-2">
                                                <input type="hidden" name="aksi" value="update_qty">
                                                <input type="hidden" name="id_produk" value="<?= $it['id_produk'] ?>">
                                                <div class="qty-control-group">
                                                    <button type="submit" name="delta" value="-1" aria-label="Kurangi jumlah">&minus;</button>
                                                    <input
                                                        type="number"
                                                        name="jumlah"
                                                        value="<?= $it['jumlah'] ?>"
                                                        min="1"
                                                        max="<?= $it['stok'] ?>"
                                                        aria-label="Jumlah <?= e($it['nama_produk']) ?>"
                                                    >
                                                    <button type="submit" name="delta" value="1" aria-label="Tambah jumlah">+</button>
                                                </div>
                                                <button type="submit" class="btn btn-editorial-ghost btn-sm" title="Simpan jumlah">
                                                    Ubah
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-end tabular-nums fw-semibold text-nowrap">
                                            <?= rupiah($it['subtotal']) ?>
                                        </td>
                                        <td class="text-end">
                                            <form method="post" action="keranjang.php" class="d-inline">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id_produk" value="<?= $it['id_produk'] ?>">
                                                <button type="submit" class="btn btn-editorial-ghost btn-sm" title="Hapus item">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3 text-end">
                    <form method="post" action="keranjang.php" class="d-inline">
                        <input type="hidden" name="aksi" value="kosongkan">
                        <button type="submit" class="btn btn-editorial-ghost btn-sm" onclick="return confirm('Kosongkan seluruh keranjang?')">
                            Kosongkan Keranjang
                        </button>
                    </form>
                </div>
            </div>

            <!-- Ringkasan Pesanan -->
            <div class="col-lg-4">
                <div class="editorial-surface p-4">
                    <h2 class="font-serif fs-4 mb-3 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                        Ringkasan Pesanan
                    </h2>

                    <div class="d-flex justify-content-between mb-2 small text-muted-warm">
                        <span>Total Barang</span>
                        <span class="text-charcoal fw-medium"><?= $total_unit ?> unit</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small text-muted-warm">
                        <span>Pengemasan Kurasi</span>
                        <span class="text-charcoal fw-medium">Termasuk</span>
                    </div>

                    <div class="border-top pt-3 mb-4 d-flex justify-content-between align-items-baseline" style="border-color: var(--border-hairline) !important;">
                        <span class="fw-medium">Total Pembayaran</span>
                        <span class="fs-5 fw-semibold tabular-nums text-charcoal">
                            <?= rupiah($grand_total) ?>
                        </span>
                    </div>

                    <a href="checkout.php" class="btn btn-terracotta w-100 py-2">
                        Lanjut ke Checkout &rarr;
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
