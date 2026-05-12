<?php
require_once 'config/database.php';

// Ambil data kategori untuk filter (dari tabel categories)
$stmtCat = $pdo->query("SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC");
$categories = $stmtCat->fetchAll();

// Filter & Sort dari request GET
$search   = trim($_GET['search'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$status   = $_GET['status'] ?? '';
$sort     = $_GET['sort'] ?? 'nama_asc';

// Build query dengan JOIN ke tabel categories
$query = "SELECT p.id, p.nama_produk, p.deskripsi, p.harga, p.stok, p.stok_minimum, 
                 p.barcode, p.gambar, c.nama_kategori 
          FROM products p 
          LEFT JOIN categories c ON p.kategori_id = c.id 
          WHERE p.status = 'active'";
$params = [];

if ($search !== '') {
    $query .= " AND (p.nama_produk LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($kategori !== '') {
    $query .= " AND p.kategori_id = ?";
    $params[] = $kategori;
}

if ($status === 'tersedia') {
    $query .= " AND p.stok > p.stok_minimum";
} elseif ($status === 'terbatas') {
    $query .= " AND p.stok > 0 AND p.stok <= p.stok_minimum";
} elseif ($status === 'habis') {
    $query .= " AND p.stok = 0";
}

switch ($sort) {
    case 'nama_desc':
        $query .= " ORDER BY p.nama_produk DESC"; break;
    case 'harga_asc':
        $query .= " ORDER BY p.harga ASC"; break;
    case 'harga_desc':
        $query .= " ORDER BY p.harga DESC"; break;
    case 'stok_desc':
        $query .= " ORDER BY p.stok DESC"; break;
    default:
        $query .= " ORDER BY p.nama_produk ASC"; break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Hitung statistik untuk counter bar
$stmtTotal = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
$totalProducts = $stmtTotal->fetchColumn();

// Fungsi helper
function getCategoryEmoji($kat) {
    if (!$kat) return '📦';
    $kat = mb_strtolower($kat);
    $map = [
        'makanan' => '🍱', 'minuman' => '🥤', 'snack' => '🍿',
        'roti' => '🍞', 'kue' => '🍞', 'daging' => '🥩', 'seafood' => '🥩',
        'sayur' => '🥬', 'buah' => '🍎', 'susu' => '🥛', 'telur' => '🥚',
        'sembako' => '🍚', 'kecantikan' => '💄', 'kesehatan' => '💊',
        'perawatan' => '🧴', 'kebersihan' => '🧴', 'rumah' => '🏠',
        'elektronik' => '⚡', 'pakaian' => '👕', 'mainan' => '🧸',
        'lain' => '📦'
    ];
    foreach ($map as $key => $emoji) {
        if (mb_strpos($kat, $key) !== false) return $emoji;
    }
    return '📦';
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk - M Mart</title>
    <meta name="description" content="Cek ketersediaan produk dan harga di M Mart. Katalog produk lengkap dengan informasi stok real-time.">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/catalog.css">
</head>
<body>
    <!-- ═══════════════════ HEADER ═══════════════════ -->
    <header class="catalog-header">
        <div class="container header-inner">
            <a href="catalog.php" class="logo-area">
                <div class="logo-icon">
                    <i class="fas fa-cash-register"></i>
                </div>
                <div class="logo-text">
                    <h1>M Mart</h1>
                    <span class="tagline">Katalog &amp; Cek Ketersediaan Stok</span>
                </div>
            </a>

            <form action="catalog.php" method="GET" class="search-box" id="searchForm">
                <!-- preserve active filters when searching -->
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                <input type="hidden" name="status"   value="<?= htmlspecialchars($status) ?>">
                <input type="hidden" name="sort"      value="<?= htmlspecialchars($sort) ?>">
                <i class="fas fa-search search-icon"></i>
                <input type="text" name="search" 
                       placeholder="Cari nama produk atau barcode..." 
                       value="<?= htmlspecialchars($search) ?>"
                       autocomplete="off">
                <button type="submit">Cari</button>
            </form>

            <a href="login.php" class="login-link">
                <i class="fas fa-user-circle"></i>
                <span>Login Staff</span>
            </a>
        </div>
    </header>

    <!-- ═══════════════════ MAIN ═══════════════════ -->
    <main class="container main-content">

        <!-- Filter & Sort Bar -->
        <section class="filter-bar" id="filterBar">
            <form action="catalog.php" method="GET" class="filter-inner" id="filterForm">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">

                <div class="filter-chips">
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Kategori</label>
                        <select name="kategori" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $kategori == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-cubes"></i> Status Stok</label>
                        <select name="status" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Semua Status</option>
                            <option value="tersedia" <?= $status === 'tersedia' ? 'selected' : '' ?>>🟢 Tersedia</option>
                            <option value="terbatas" <?= $status === 'terbatas' ? 'selected' : '' ?>>🟡 Stok Terbatas</option>
                            <option value="habis"    <?= $status === 'habis' ? 'selected' : '' ?>>🔴 Stok Habis</option>
                        </select>
                    </div>
                </div>

                <div class="sort-group">
                    <label><i class="fas fa-sort-amount-down-alt"></i> Urutkan</label>
                    <select name="sort" onchange="document.getElementById('filterForm').submit()">
                        <option value="nama_asc"  <?= $sort === 'nama_asc'  ? 'selected' : '' ?>>Nama A-Z</option>
                        <option value="nama_desc" <?= $sort === 'nama_desc' ? 'selected' : '' ?>>Nama Z-A</option>
                        <option value="harga_asc" <?= $sort === 'harga_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                        <option value="harga_desc"<?= $sort === 'harga_desc'? 'selected' : '' ?>>Harga Tertinggi</option>
                        <option value="stok_desc" <?= $sort === 'stok_desc' ? 'selected' : '' ?>>Stok Terbanyak</option>
                    </select>
                </div>
            </form>
        </section>

        <!-- Result Counter -->
        <div class="result-counter">
            <span>Menampilkan <strong><?= count($products) ?></strong> dari <strong><?= $totalProducts ?></strong> produk</span>
            <?php if ($search || $kategori || $status): ?>
                <a href="catalog.php" class="clear-filter"><i class="fas fa-times-circle"></i> Reset Filter</a>
            <?php endif; ?>
        </div>

        <!-- ═══════════ Product Grid ═══════════ -->
        <div class="product-grid" id="productGrid">
            <?php if (empty($products)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-illustration">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h2>Tidak ada produk ditemukan</h2>
                    <p>Coba ubah kata kunci pencarian atau filter yang Anda gunakan.</p>
                    <a href="catalog.php" class="btn-reset">
                        <i class="fas fa-redo"></i> Reset Pencarian
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($products as $index => $p):
                    $isHabis    = $p['stok'] == 0;
                    $isTerbatas = $p['stok'] > 0 && $p['stok'] <= $p['stok_minimum'];

                    if ($isHabis) {
                        $statusClass = 'status-habis';
                        $statusText  = 'STOK HABIS';
                        $statusDot   = '🔴';
                    } elseif ($isTerbatas) {
                        $statusClass = 'status-terbatas';
                        $statusText  = 'STOK TERBATAS';
                        $statusDot   = '🟡';
                    } else {
                        $statusClass = 'status-tersedia';
                        $statusText  = 'TERSEDIA';
                        $statusDot   = '🟢';
                    }

                    $namaKategori = $p['nama_kategori'] ?? 'Lainnya';
                    $emoji = getCategoryEmoji($namaKategori);

                    $modalData = htmlspecialchars(json_encode([
                        'nama'        => $p['nama_produk'],
                        'kategori'    => $namaKategori,
                        'harga'       => formatRupiah($p['harga']),
                        'stok'        => (int)$p['stok'],
                        'barcode'     => $p['barcode'],
                        'deskripsi'   => $p['deskripsi'] ?? '',
                        'gambar'      => $p['gambar'],
                        'statusClass' => $statusClass,
                        'statusText'  => $statusText,
                        'emoji'       => $emoji
                    ]), ENT_QUOTES, 'UTF-8');
                ?>
                <article class="product-card <?= $isHabis ? 'card-habis' : '' ?>"
                         onclick="openDetailModal(this)"
                         data-product="<?= $modalData ?>"
                         style="animation-delay: <?= $index * 0.04 ?>s">
                    
                    <!-- Visual Area -->
                    <div class="card-visual">
                        <?php if ($p['gambar'] && file_exists('uploads/' . $p['gambar'])): ?>
                            <img src="uploads/<?= htmlspecialchars($p['gambar']) ?>" 
                                 alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                                 loading="lazy">
                        <?php else: ?>
                            <span class="card-emoji"><?= $emoji ?></span>
                        <?php endif; ?>
                        <span class="badge-status <?= $statusClass ?>"><?= $statusDot ?> <?= $statusText ?></span>
                    </div>

                    <!-- Info Area -->
                    <div class="card-info">
                        <span class="badge-category"><?= htmlspecialchars($namaKategori) ?></span>
                        <h3 class="product-name" title="<?= htmlspecialchars($p['nama_produk']) ?>">
                            <?= htmlspecialchars($p['nama_produk']) ?>
                        </h3>
                        <div class="product-price"><?= formatRupiah($p['harga']) ?></div>
                        
                        <?php if (!empty($p['deskripsi'] ?? '')): ?>
                            <p class="product-desc"><?= htmlspecialchars($p['deskripsi'] ?? '') ?></p>
                        <?php endif; ?>

                        <div class="card-meta">
                            <span class="meta-stock <?= $isHabis ? 'stock-zero' : ($isTerbatas ? 'stock-low' : 'stock-ok') ?>">
                                <i class="fas fa-cube"></i> Sisa: <?= (int)$p['stok'] ?> pcs
                            </span>
                            <?php if (!empty($p['barcode'])): ?>
                                <span class="meta-barcode">
                                    <i class="fas fa-barcode"></i> <?= htmlspecialchars($p['barcode']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- ═══════════════════ FOOTER ═══════════════════ -->
    <footer class="catalog-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <div class="logo-icon"><i class="fas fa-cash-register"></i></div>
                        <h3>M Mart</h3>
                    </div>
                    <p>Pusat Belanja Harian Terpercaya</p>
                </div>
                <div class="footer-col">
                    <h4><i class="fas fa-info-circle"></i> Informasi</h4>
                    <p>Katalog ini hanya untuk pengecekan ketersediaan produk dan harga.</p>
                    <p>Hubungi staff toko untuk melakukan pembelian.</p>
                </div>
                <div class="footer-col">
                    <h4><i class="fas fa-clock"></i> Jam Operasional</h4>
                    <p>Senin – Minggu</p>
                    <p class="hours">08:00 – 22:00 WIB</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> M Mart. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- ═══════════════════ DETAIL MODAL ═══════════════════ -->
    <div id="detailModal" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Detail Produk">
        <div class="modal-card">
            <div class="modal-header">
                <h2><i class="fas fa-box-open"></i> Detail Produk</h2>
                <button class="modal-close" onclick="closeDetailModal()" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="modal-visual" id="modalVisual">
                    <span class="modal-emoji" id="modalEmoji">📦</span>
                </div>
                <div class="modal-details">
                    <div class="modal-badges">
                        <span class="badge-category" id="modalKategori">Kategori</span>
                        <span class="badge-status" id="modalStatus">Status</span>
                    </div>
                    <h3 id="modalNama">Nama Produk</h3>
                    <div class="modal-price" id="modalHarga">Rp 0</div>

                    <div class="detail-grid">
                        <div class="detail-cell">
                            <span class="detail-label"><i class="fas fa-cube"></i> Stok Tersedia</span>
                            <span class="detail-value" id="modalStok">0 pcs</span>
                        </div>
                        <div class="detail-cell">
                            <span class="detail-label"><i class="fas fa-barcode"></i> Kode / Barcode</span>
                            <span class="detail-value" id="modalBarcode">-</span>
                        </div>
                    </div>

                    <div class="detail-desc-section">
                        <span class="detail-label"><i class="fas fa-align-left"></i> Deskripsi</span>
                        <p id="modalDeskripsi">Tidak ada deskripsi.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-close-modal" onclick="closeDetailModal()">Tutup</button>
            </div>
        </div>
    </div>

    <script src="assets/js/catalog.js"></script>
</body>
</html>
