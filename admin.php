<?php
require_once __DIR__ . '/koneksi.php';

$tab = ($_GET['tab'] ?? 'produk') === 'pesanan' ? 'pesanan' : 'produk';
$errors = [];

/**
 * Tangani upload gambar produk bila file diunggah, atau gunakan path manual.
 */
function handle_product_image_upload(array $file, string $manual_path, array &$errors): string
{
    if (!empty($file['name']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gagal mengunggah gambar produk.';
            return $manual_path;
        }
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            $errors[] = 'Format gambar harus JPG, PNG, WEBP, atau SVG.';
            return $manual_path;
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Ukuran gambar maksimal 3 MB.';
            return $manual_path;
        }

        $upload_dir = __DIR__ . '/assets/img/uploads';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }
        $safe_name = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest = $upload_dir . '/' . $safe_name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $errors[] = 'Tidak dapat menyimpan file gambar ke server.';
            return $manual_path;
        }
        return 'assets/img/uploads/' . $safe_name;
    }

    return $manual_path;
}

// Proses CRUD Produk (Tambah, Edit, Hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan_produk') {
        $id_edit = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
        $nama_produk = trim((string)($_POST['nama_produk'] ?? ''));
        $kategori = trim((string)($_POST['kategori'] ?? 'Koleksi'));
        $harga = (int)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 0);
        $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));
        $gambar_path = trim((string)($_POST['gambar_path'] ?? ''));

        if ($nama_produk === '') {
            $errors[] = 'Nama produk wajib diisi.';
        }
        if ($kategori === '') {
            $kategori = 'Koleksi';
        }
        if ($harga < 0) {
            $errors[] = 'Harga tidak boleh negatif.';
        }
        if ($stok < 0) {
            $errors[] = 'Stok tidak boleh negatif.';
        }

        $gambar_final = $gambar_path;
        if (isset($_FILES['gambar_file'])) {
            $gambar_final = handle_product_image_upload($_FILES['gambar_file'], $gambar_path, $errors);
        }

        if (empty($errors)) {
            if ($id_edit) {
                $stmt = $koneksi->prepare(
                    'UPDATE produk SET nama_produk = ?, kategori = ?, harga = ?, stok = ?, deskripsi = ?, gambar = ? WHERE id_produk = ?'
                );
                $stmt->bind_param('ssiissi', $nama_produk, $kategori, $harga, $stok, $deskripsi, $gambar_final, $id_edit);
                $stmt->execute();
                $stmt->close();

                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Produk "' . $nama_produk . '" berhasil diperbarui.'];
            } else {
                $stmt = $koneksi->prepare(
                    'INSERT INTO produk (nama_produk, kategori, harga, stok, deskripsi, gambar) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssiiss', $nama_produk, $kategori, $harga, $stok, $deskripsi, $gambar_final);
                $stmt->execute();
                $stmt->close();

                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Produk "' . $nama_produk . '" berhasil ditambahkan ke katalog.'];
            }

            header('Location: admin.php?tab=produk');
            exit;
        }
    } elseif ($aksi === 'hapus_produk') {
        $id_hapus = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
        if ($id_hapus) {
            $stmt = $koneksi->prepare('DELETE FROM produk WHERE id_produk = ?');
            $stmt->bind_param('i', $id_hapus);
            $stmt->execute();
            $stmt->close();

            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Produk berhasil dihapus.'];
        }
        header('Location: admin.php?tab=produk');
        exit;
    }
}

// Mode edit produk bila ?edit=ID
$edit_produk = null;
if (isset($_GET['edit'])) {
    $id_edit_get = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($id_edit_get) {
        $stmt = $koneksi->prepare('SELECT * FROM produk WHERE id_produk = ?');
        $stmt->bind_param('i', $id_edit_get);
        $stmt->execute();
        $edit_produk = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $tab = 'produk';
    }
}

// Ambil seluruh produk
$daftar_produk = $koneksi->query('SELECT * FROM produk ORDER BY id_produk DESC')->fetch_all(MYSQLI_ASSOC);

// Ambil kategori unik untuk datalist
$kategori_saran = [];
foreach ($daftar_produk as $dp) {
    if (!empty($dp['kategori']) && !in_array($dp['kategori'], $kategori_saran, true)) {
        $kategori_saran[] = $dp['kategori'];
    }
}

// Ambil daftar pesanan masuk + rincian itemnya
$daftar_pesanan = $koneksi->query('SELECT * FROM pesanan ORDER BY tanggal_pesan DESC, id_pesanan DESC')->fetch_all(MYSQLI_ASSOC);

$detail_per_pesanan = [];
$res_det_all = $koneksi->query(
    'SELECT dp.id_pesanan, dp.jumlah, dp.subtotal, p.nama_produk
     FROM detail_pesanan dp
     JOIN produk p ON p.id_produk = dp.id_produk
     ORDER BY dp.id_detail ASC'
);
while ($row_det = $res_det_all->fetch_assoc()) {
    $detail_per_pesanan[(int)$row_det['id_pesanan']][] = $row_det;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Nilai form (mengakomodasi edit maupun resubmit jika validasi error)
$form_id = $edit_produk ? (int)$edit_produk['id_produk'] : (int)($_POST['id_produk'] ?? 0);
$form_nama = $_POST['nama_produk'] ?? ($edit_produk['nama_produk'] ?? '');
$form_kategori = $_POST['kategori'] ?? ($edit_produk['kategori'] ?? '');
$form_harga = $_POST['harga'] ?? ($edit_produk['harga'] ?? '');
$form_stok = $_POST['stok'] ?? ($edit_produk['stok'] ?? '');
$form_deskripsi = $_POST['deskripsi'] ?? ($edit_produk['deskripsi'] ?? '');
$form_gambar = $_POST['gambar_path'] ?? ($edit_produk['gambar'] ?? '');

$page_title = 'Admin CRUD & Pesanan — Atelier Aini';
$active_nav = 'admin';
include __DIR__ . '/includes/header.php';
?>

<section class="editorial-page-header">
    <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <p class="editorial-kicker mb-2">Manajemen Toko</p>
                <h1 class="editorial-page-title">Panel Kurasi &amp; Pesanan</h1>
            </div>
            <div class="d-flex gap-3">
                <a href="admin.php?tab=produk" class="nav-editorial-link <?= $tab === 'produk' ? 'active' : '' ?>">
                    Produk (<?= count($daftar_produk) ?>)
                </a>
                <a href="admin.php?tab=pesanan" class="nav-editorial-link <?= $tab === 'pesanan' ? 'active' : '' ?>">
                    Pesanan Masuk (<?= count($daftar_pesanan) ?>)
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <?php if ($flash): ?>
        <div class="alert-editorial <?= $flash['type'] === 'success' ? 'alert-success-warm' : '' ?> mb-4">
            <?= e($flash['text']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert-editorial mb-4">
            <strong class="d-block mb-1">Mohon periksa input produk:</strong>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'produk'): ?>
        <div class="row g-4 align-items-start">
            <!-- Form Tambah / Sunting Produk -->
            <div class="col-lg-4">
                <div class="editorial-surface p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: var(--border-hairline) !important;">
                        <h2 class="font-serif fs-4 mb-0">
                            <?= $form_id > 0 ? 'Sunting Produk' : 'Tambah Produk' ?>
                        </h2>
                        <?php if ($form_id > 0): ?>
                            <a href="admin.php?tab=produk" class="small text-terracotta">Batal Edit</a>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="admin.php?tab=produk" enctype="multipart/form-data">
                        <input type="hidden" name="aksi" value="simpan_produk">
                        <?php if ($form_id > 0): ?>
                            <input type="hidden" name="id_produk" value="<?= $form_id ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="nama_produk" class="form-label form-label-editorial">Nama Produk</label>
                            <input
                                type="text"
                                id="nama_produk"
                                name="nama_produk"
                                class="form-control form-control-editorial"
                                placeholder="Contoh: Teko Keramik Matte"
                                value="<?= e($form_nama) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="kategori" class="form-label form-label-editorial">Kategori</label>
                            <input
                                type="text"
                                id="kategori"
                                name="kategori"
                                list="daftar-kategori"
                                class="form-control form-control-editorial"
                                placeholder="Contoh: Keramik & Dekor"
                                value="<?= e($form_kategori) ?>"
                            >
                            <datalist id="daftar-kategori">
                                <?php foreach ($kategori_saran as $ks): ?>
                                    <option value="<?= e($ks) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label for="harga" class="form-label form-label-editorial">Harga (Rp)</label>
                                <input
                                    type="number"
                                    id="harga"
                                    name="harga"
                                    min="0"
                                    class="form-control form-control-editorial"
                                    placeholder="250000"
                                    value="<?= e((string)$form_harga) ?>"
                                    required
                                >
                            </div>
                            <div class="col-5">
                                <label for="stok" class="form-label form-label-editorial">Stok</label>
                                <input
                                    type="number"
                                    id="stok"
                                    name="stok"
                                    min="0"
                                    class="form-control form-control-editorial"
                                    placeholder="10"
                                    value="<?= e((string)$form_stok) ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label form-label-editorial">Deskripsi Singkat</label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="3"
                                class="form-control form-control-editorial"
                                placeholder="Ceritakan material, ukuran, atau nuansa produk..."
                            ><?= e($form_deskripsi) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="gambar_file" class="form-label form-label-editorial">Unggah Foto Produk</label>
                            <input
                                type="file"
                                id="gambar_file"
                                name="gambar_file"
                                accept=".jpg,.jpeg,.png,.webp,.svg"
                                class="form-control form-control-editorial form-control-sm"
                            >
                            <div class="form-text text-muted-warm" style="font-size: 0.76rem;">
                                Opsional: JPG/PNG/WEBP/SVG (maks 3 MB), atau isi path di bawah.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="gambar_path" class="form-label form-label-editorial">Path / URL Gambar</label>
                            <input
                                type="text"
                                id="gambar_path"
                                name="gambar_path"
                                class="form-control form-control-editorial"
                                placeholder="assets/img/nama-file.jpg"
                                value="<?= e($form_gambar) ?>"
                            >
                        </div>

                        <button type="submit" class="btn btn-terracotta w-100">
                            <?= $form_id > 0 ? 'Simpan Perubahan' : 'Tambahkan Produk' ?>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tabel Daftar Produk -->
            <div class="col-lg-8">
                <div class="editorial-surface overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-editorial align-middle">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Stok</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftar_produk)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted-warm">
                                            Belum ada produk di katalog.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_produk as $p): ?>
                                        <?php
                                        $stok_p = (int)$p['stok'];
                                        $dot_c = $stok_p <= 0 ? 'empty' : ($stok_p <= 5 ? 'low' : 'available');
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img
                                                        src="<?= e(product_image($p['gambar'])) ?>"
                                                        alt="<?= e($p['nama_produk']) ?>"
                                                        class="thumb-4x3 flex-shrink-0"
                                                        style="width: 72px;"
                                                    >
                                                    <div>
                                                        <div class="product-category-label mb-0"><?= e($p['kategori']) ?></div>
                                                        <div class="font-serif fs-6 fw-medium text-charcoal">
                                                            <?= e($p['nama_produk']) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end tabular-nums text-nowrap fw-medium">
                                                <?= rupiah($p['harga']) ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="stock-status">
                                                    <span class="stock-dot <?= $dot_c ?>"></span>
                                                    <?= $stok_p ?>
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <a
                                                    href="admin.php?tab=produk&edit=<?= (int)$p['id_produk'] ?>"
                                                    class="btn btn-editorial-outline btn-sm me-1"
                                                >
                                                    Edit
                                                </a>
                                                <form method="post" action="admin.php?tab=produk" class="d-inline">
                                                    <input type="hidden" name="aksi" value="hapus_produk">
                                                    <input type="hidden" name="id_produk" value="<?= (int)$p['id_produk'] ?>">
                                                    <button
                                                        type="submit"
                                                        class="btn btn-editorial-ghost btn-sm"
                                                        onclick="return confirm('Hapus produk &quot;<?= e($p['nama_produk']) ?>&quot;?')"
                                                    >
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Tab Daftar Pesanan Masuk -->
        <div class="editorial-surface overflow-hidden">
            <div class="table-responsive">
                <table class="table table-editorial align-middle">
                    <thead>
                        <tr>
                            <th>No. Nota &amp; Tanggal</th>
                            <th>Pembeli</th>
                            <th>Rincian Objek</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Nota</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_pesanan)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted-warm">
                                    Belum ada pesanan masuk saat ini.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_pesanan as $ps): ?>
                                <?php
                                $id_ps = (int)$ps['id_pesanan'];
                                $kode = 'INV-' . str_pad((string)$id_ps, 5, '0', STR_PAD_LEFT);
                                $rincian = $detail_per_pesanan[$id_ps] ?? [];
                                ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-terracotta"><?= e($kode) ?></div>
                                        <div class="small text-muted-warm">
                                            <?= e(date('d M Y, H:i', strtotime($ps['tanggal_pesan']))) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-charcoal"><?= e($ps['nama_pembeli']) ?></div>
                                        <div class="small text-muted-warm"><?= e($ps['no_hp']) ?></div>
                                        <div class="small text-muted-warm" style="max-width: 240px;">
                                            <?= e($ps['alamat']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (empty($rincian)): ?>
                                            <span class="small text-muted-warm">&mdash;</span>
                                        <?php else: ?>
                                            <ul class="list-unstyled mb-0 small">
                                                <?php foreach ($rincian as $r): ?>
                                                    <li>
                                                        <span class="text-charcoal"><?= e($r['nama_produk']) ?></span>
                                                        <span class="text-muted-warm">&times; <?= (int)$r['jumlah'] ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-charcoal">
                                        <?= e($ps['metode_pembayaran']) ?>
                                    </td>
                                    <td class="text-end tabular-nums fw-semibold text-nowrap">
                                        <?= rupiah($ps['total_bayar']) ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="nota.php?id=<?= $id_ps ?>" class="btn btn-editorial-outline btn-sm text-nowrap">
                                            Lihat Nota
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
