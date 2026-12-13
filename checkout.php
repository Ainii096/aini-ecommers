<?php
require_once __DIR__ . '/koneksi.php';

if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'text' => 'Keranjang masih kosong. Silakan pilih produk terlebih dahulu.'];
    header('Location: keranjang.php');
    exit;
}

// Ambil detail item keranjang dari database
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

$cart_items = [];
$grand_total = 0;

foreach ($_SESSION['keranjang'] as $id_p => $qty) {
    $id_p = (int)$id_p;
    $qty = (int)$qty;
    if (!isset($produk_map[$id_p]) || $qty <= 0) {
        continue;
    }
    $p = $produk_map[$id_p];
    $subtotal = (int)$p['harga'] * $qty;
    $grand_total += $subtotal;
    $cart_items[] = [
        'id_produk' => $id_p,
        'nama_produk' => $p['nama_produk'],
        'kategori' => $p['kategori'],
        'harga' => (int)$p['harga'],
        'stok' => (int)$p['stok'],
        'gambar' => $p['gambar'],
        'jumlah' => $qty,
        'subtotal' => $subtotal,
    ];
}

if (empty($cart_items)) {
    $_SESSION['keranjang'] = [];
    header('Location: keranjang.php');
    exit;
}

$errors = [];
$nama_pembeli = trim((string)($_POST['nama_pembeli'] ?? ''));
$no_hp = trim((string)($_POST['no_hp'] ?? ''));
$alamat = trim((string)($_POST['alamat'] ?? ''));
$metode_pembayaran = trim((string)($_POST['metode_pembayaran'] ?? 'Transfer Bank BCA'));

$opsi_pembayaran = [
    'Transfer Bank BCA' => 'Verifikasi otomatis atau manual via rekening BCA',
    'Transfer Bank Mandiri' => 'Pembayaran antarbank melalui Virtual / Rekening Mandiri',
    'QRIS' => 'Pindai QR instan dari dompet digital atau m-banking',
    'COD (Bayar di Tempat)' => 'Bayar tunai langsung saat kurir tiba di alamat Anda',
];

// Proses Checkout & Pengurangan Stok Otomatis (Transactional)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($nama_pembeli === '') {
        $errors[] = 'Nama lengkap penerima wajib diisi.';
    }
    if ($no_hp === '') {
        $errors[] = 'Nomor HP / WhatsApp wajib diisi.';
    }
    if ($alamat === '') {
        $errors[] = 'Alamat lengkap pengiriman wajib diisi.';
    }
    if (!array_key_exists($metode_pembayaran, $opsi_pembayaran)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }

    if (empty($errors)) {
        try {
            $koneksi->begin_transaction();

            $total_final = 0;
            $verified_items = [];

            $stmt_lock = $koneksi->prepare('SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? FOR UPDATE');
            foreach ($cart_items as $ci) {
                $stmt_lock->bind_param('i', $ci['id_produk']);
                $stmt_lock->execute();
                $row_lock = $stmt_lock->get_result()->fetch_assoc();

                if (!$row_lock) {
                    throw new RuntimeException('Produk "' . $ci['nama_produk'] . '" sudah tidak tersedia.');
                }
                if ((int)$row_lock['stok'] < $ci['jumlah']) {
                    throw new RuntimeException(
                        'Stok "' . $row_lock['nama_produk'] . '" tidak mencukupi (tersisa ' . (int)$row_lock['stok'] . ', diminta ' . $ci['jumlah'] . ').'
                    );
                }

                $sub = (int)$row_lock['harga'] * $ci['jumlah'];
                $total_final += $sub;
                $verified_items[] = [
                    'id_produk' => (int)$row_lock['id_produk'],
                    'jumlah' => $ci['jumlah'],
                    'subtotal' => $sub,
                ];
            }
            $stmt_lock->close();

            // Simpan header pesanan
            $stmt_order = $koneksi->prepare(
                'INSERT INTO pesanan (nama_pembeli, no_hp, alamat, metode_pembayaran, total_bayar) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt_order->bind_param('ssssi', $nama_pembeli, $no_hp, $alamat, $metode_pembayaran, $total_final);
            $stmt_order->execute();
            $id_pesanan = (int)$koneksi->insert_id;
            $stmt_order->close();

            // Simpan detail pesanan & kurangi stok produk secara otomatis
            $stmt_detail = $koneksi->prepare(
                'INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, subtotal) VALUES (?, ?, ?, ?)'
            );
            $stmt_stok = $koneksi->prepare(
                'UPDATE produk SET stok = stok - ? WHERE id_produk = ?'
            );

            foreach ($verified_items as $vi) {
                $stmt_detail->bind_param('iiii', $id_pesanan, $vi['id_produk'], $vi['jumlah'], $vi['subtotal']);
                $stmt_detail->execute();

                $stmt_stok->bind_param('ii', $vi['jumlah'], $vi['id_produk']);
                $stmt_stok->execute();
            }

            $stmt_detail->close();
            $stmt_stok->close();

            $koneksi->commit();

            // Bersihkan keranjang setelah berhasil checkout
            $_SESSION['keranjang'] = [];
            header('Location: nota.php?id=' . $id_pesanan);
            exit;
        } catch (Throwable $e) {
            $koneksi->rollback();
            $errors[] = $e->getMessage();
        }
    }
}

$page_title = 'Checkout — Aynni Affiliate';
$active_nav = 'keranjang';
include __DIR__ . '/includes/header.php';
?>

<section class="editorial-page-header">
    <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <p class="editorial-kicker mb-2">Langkah Akhir</p>
                <h1 class="editorial-page-title">Konfirmasi &amp; Pengiriman</h1>
            </div>
            <a href="keranjang.php" class="nav-editorial-link">
                &larr; Kembali ke Keranjang
            </a>
        </div>
    </div>
</section>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert-editorial mb-4">
            <strong class="d-block mb-1">Periksa kembali pesanan Anda:</strong>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="checkout.php">
        <div class="row g-4 align-items-start">
            <!-- Form Penerima & Metode Pembayaran -->
            <div class="col-lg-7">
                <div class="editorial-surface p-4 p-md-5">
                    <h2 class="font-serif fs-4 mb-4 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                        Data Penerima
                    </h2>

                    <div class="mb-3">
                        <label for="nama_pembeli" class="form-label form-label-editorial">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama_pembeli"
                            name="nama_pembeli"
                            class="form-control form-control-editorial"
                            placeholder="Contoh: Nadira Kusuma"
                            value="<?= e($nama_pembeli) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="no_hp" class="form-label form-label-editorial">Nomor HP / WhatsApp</label>
                        <input
                            type="text"
                            id="no_hp"
                            name="no_hp"
                            class="form-control form-control-editorial"
                            placeholder="Contoh: 081234567890"
                            value="<?= e($no_hp) ?>"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="alamat" class="form-label form-label-editorial">Alamat Lengkap Pengiriman</label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="3"
                            class="form-control form-control-editorial"
                            placeholder="Nama jalan, nomor rumah, kecamatan, kota, dan kode pos"
                            required
                        ><?= e($alamat) ?></textarea>
                    </div>

                    <h2 class="font-serif fs-4 mb-3 pt-2 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                        Metode Pembayaran
                    </h2>

                    <div class="vstack gap-2">
                        <?php foreach ($opsi_pembayaran as $nama_metode => $ket_metode): ?>
                            <?php $checked = ($metode_pembayaran === $nama_metode); ?>
                            <label class="editorial-surface payment-option-card p-3 d-flex align-items-start gap-3 <?= $checked ? 'is-selected' : '' ?>">
                                <input
                                    type="radio"
                                    name="metode_pembayaran"
                                    value="<?= e($nama_metode) ?>"
                                    class="form-check-input mt-1"
                                    <?= $checked ? 'checked' : '' ?>
                                >
                                <div>
                                    <div class="fw-semibold text-charcoal"><?= e($nama_metode) ?></div>
                                    <div class="small text-muted-warm"><?= e($ket_metode) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Item Pesanan -->
            <div class="col-lg-5">
                <div class="editorial-surface p-4">
                    <h2 class="font-serif fs-4 mb-3 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                        Daftar Barang
                    </h2>

                    <div class="vstack gap-3 mb-4">
                        <?php foreach ($cart_items as $ci): ?>
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <img
                                        src="<?= e(product_image($ci['gambar'])) ?>"
                                        alt="<?= e($ci['nama_produk']) ?>"
                                        class="thumb-4x3"
                                        style="width: 64px;"
                                    >
                                    <div>
                                        <div class="font-serif text-charcoal fw-medium" style="line-height: 1.25;">
                                            <?= e($ci['nama_produk']) ?>
                                        </div>
                                        <div class="small text-muted-warm tabular-nums">
                                            <?= $ci['jumlah'] ?> &times; <?= rupiah($ci['harga']) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="fw-semibold tabular-nums text-nowrap">
                                    <?= rupiah($ci['subtotal']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-top pt-3 mb-4 d-flex justify-content-between align-items-baseline" style="border-color: var(--border-hairline) !important;">
                        <span class="fw-medium">Total Pembayaran</span>
                        <span class="fs-4 font-serif fw-semibold tabular-nums text-charcoal">
                            <?= rupiah($grand_total) ?>
                        </span>
                    </div>

                    <button type="submit" class="btn btn-terracotta w-100 py-2">
                        Konfirmasi &amp; Buat Pesanan
                    </button>
                    <p class="small text-muted-warm text-center mt-2 mb-0">
                        Stok produk akan dikurangi otomatis setelah pesanan dibuat.
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
