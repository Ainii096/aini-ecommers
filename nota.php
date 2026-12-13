<?php
require_once __DIR__ . '/koneksi.php';

$id_pesanan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pesanan = null;
$details = [];

if ($id_pesanan) {
    $stmt = $koneksi->prepare('SELECT * FROM pesanan WHERE id_pesanan = ?');
    $stmt->bind_param('i', $id_pesanan);
    $stmt->execute();
    $pesanan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($pesanan) {
        $stmt_det = $koneksi->prepare(
            'SELECT dp.jumlah, dp.subtotal, p.nama_produk, p.kategori, p.harga
             FROM detail_pesanan dp
             JOIN produk p ON p.id_produk = dp.id_produk
             WHERE dp.id_pesanan = ?
             ORDER BY dp.id_detail ASC'
        );
        $stmt_det->bind_param('i', $id_pesanan);
        $stmt_det->execute();
        $details = $stmt_det->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt_det->close();
    }
}

$page_title = $pesanan ? 'Nota #' . str_pad((string)$pesanan['id_pesanan'], 5, '0', STR_PAD_LEFT) . ' — Atelier Aini' : 'Nota Tidak Ditemukan';
$active_nav = '';
include __DIR__ . '/includes/header.php';
?>

<div class="container pt-4">
    <?php if (!$pesanan): ?>
        <div class="editorial-surface p-5 text-center my-4">
            <h1 class="font-serif fs-3 mb-2">Nota Pesanan Tidak Ditemukan</h1>
            <p class="text-muted-warm mb-4">Nomor pesanan tidak valid atau belum tercatat.</p>
            <a href="index.php" class="btn btn-terracotta px-4">Kembali ke Katalog</a>
        </div>
    <?php else: ?>
        <?php
        $kode_nota = 'INV-' . str_pad((string)$pesanan['id_pesanan'], 5, '0', STR_PAD_LEFT);
        $tanggal_fmt = date('d M Y, H:i', strtotime($pesanan['tanggal_pesan']));
        ?>

        <!-- Bar Aksi Non-Cetak -->
        <div class="no-print d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" style="max-width: 820px; margin: 0 auto;">
            <a href="index.php" class="nav-editorial-link">
                &larr; Kembali ke Katalog
            </a>
            <div class="d-flex gap-2">
                <a href="admin.php?tab=pesanan" class="btn btn-editorial-outline btn-sm">
                    Daftar Pesanan
                </a>
                <button type="button" onclick="window.print()" class="btn btn-terracotta btn-sm px-3">
                    <i class="bi bi-printer me-1"></i> Cetak Invoice
                </button>
            </div>
        </div>

        <!-- Lembar Nota Editorial -->
        <article class="invoice-sheet">
            <div class="row align-items-start gy-3">
                <div class="col-sm-6">
                    <span class="editorial-kicker d-block mb-1">Nota Pembelian Resmi</span>
                    <h1 class="font-serif fs-2 fw-semibold mb-1" style="letter-spacing: 0.05em;">Aynni Affiliate</h1>
                    <p class="small text-muted-warm mb-0">Kurasi Objek &amp; Ruang Keseharian</p>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <div class="small text-muted-warm text-uppercase" style="letter-spacing: 0.12em;">Nomor Invoice</div>
                    <div class="font-serif fs-4 fw-semibold text-terracotta"><?= e($kode_nota) ?></div>
                    <div class="small text-muted-warm mt-1"><?= e($tanggal_fmt) ?> WIB</div>
                </div>
            </div>

            <div class="invoice-divider"></div>

            <div class="row gy-3">
                <div class="col-md-7">
                    <div class="form-label-editorial">Ditagihkan &amp; Dikirim Kepada</div>
                    <div class="fw-semibold text-charcoal fs-6"><?= e($pesanan['nama_pembeli']) ?></div>
                    <div class="small text-muted-warm mt-1"><?= e($pesanan['no_hp']) ?></div>
                    <div class="small text-muted-warm mt-1" style="max-width: 420px;"><?= nl2br(e($pesanan['alamat'])) ?></div>
                </div>
                <div class="col-md-5 text-md-end">
                    <div class="form-label-editorial">Metode Pembayaran</div>
                    <div class="fw-semibold text-charcoal"><?= e($pesanan['metode_pembayaran']) ?></div>
                    <div class="small text-muted-warm mt-1">Status: Tercatat &amp; Diproses</div>
                </div>
            </div>

            <div class="invoice-divider"></div>

            <div class="table-responsive">
                <table class="table table-editorial align-middle">
                    <thead>
                        <tr>
                            <th>Objek Kurasi</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $det): ?>
                            <tr>
                                <td>
                                    <div class="font-serif fw-medium text-charcoal"><?= e($det['nama_produk']) ?></div>
                                    <div class="small text-muted-warm"><?= e($det['kategori']) ?></div>
                                </td>
                                <td class="text-end tabular-nums"><?= rupiah($det['harga']) ?></td>
                                <td class="text-center tabular-nums"><?= (int)$det['jumlah'] ?></td>
                                <td class="text-end tabular-nums fw-semibold"><?= rupiah($det['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="invoice-divider"></div>

            <div class="row justify-content-end">
                <div class="col-sm-6 col-md-5">
                    <div class="d-flex justify-content-between small text-muted-warm mb-2">
                        <span>Pengemasan Kurasi</span>
                        <span>Gratis</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline pt-2 border-top" style="border-color: var(--border-hairline) !important;">
                        <span class="fw-semibold">Total Bayar</span>
                        <span class="font-serif fs-3 fw-semibold tabular-nums text-charcoal">
                            <?= rupiah($pesanan['total_bayar']) ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="mt-5 pt-3 border-top text-center small text-muted-warm" style="border-color: var(--border-hairline) !important;">
                Terima kasih telah mempercayakan pilihan ruang Anda kepada Atelier Aini. Simpan nota ini sebagai bukti transaksi resmi.
            </div>
        </article>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
