<?php
// ══════════════════════════════════════════════════════
// M Mart — AI Import: Simpan Produk ke Database
// Endpoint: POST /api/save-ai-products.php
// Body: JSON { products: [...] }
// ══════════════════════════════════════════════════════

session_start();

// Cek autentikasi
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);
$products = $input['products'] ?? [];

if (empty($products)) {
    echo json_encode(['success' => false, 'error' => 'Tidak ada produk untuk disimpan.']);
    exit;
}

// Pre-load kategori yang ada di database untuk mapping nama → id
$catStmt = $pdo->query("SELECT id, nama_kategori FROM categories");
$categoryMap = [];
while ($row = $catStmt->fetch()) {
    $categoryMap[mb_strtolower($row['nama_kategori'])] = $row['id'];
}

$saved = 0;
$skipped = 0;
$errors = [];

foreach ($products as $index => $p) {
    $rowNum = $index + 1;

    // Validasi wajib
    $nama = trim($p['nama_produk'] ?? '');
    $harga = (int)($p['harga'] ?? 0);

    if (empty($nama)) {
        $errors[] = "Baris {$rowNum}: nama produk kosong — dilewati";
        $skipped++;
        continue;
    }

    if ($harga <= 0) {
        $errors[] = "Baris {$rowNum} ({$nama}): harga tidak valid — dilewati";
        $skipped++;
        continue;
    }

    // Cek duplikat barcode (jika barcode tidak null)
    $barcode = !empty($p['barcode']) ? trim($p['barcode']) : null;
    if ($barcode) {
        $checkStmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
        $checkStmt->execute([$barcode]);
        if ($checkStmt->fetch()) {
            $errors[] = "{$nama}: barcode '{$barcode}' sudah ada di sistem — dilewati";
            $skipped++;
            continue;
        }
    }

    // Mapping kategori nama → id
    $kategoriNama = mb_strtolower(trim($p['kategori'] ?? 'Lainnya'));
    $kategoriId = $categoryMap[$kategoriNama] ?? null;

    // Jika kategori tidak ditemukan, coba buat baru
    if ($kategoriId === null && !empty($p['kategori'])) {
        try {
            $insertCat = $pdo->prepare("INSERT INTO categories (nama_kategori, deskripsi) VALUES (?, ?)");
            $insertCat->execute([trim($p['kategori']), 'Dibuat otomatis via AI Import']);
            $kategoriId = $pdo->lastInsertId();
            $categoryMap[$kategoriNama] = $kategoriId;
        } catch (PDOException $e) {
            // Jika gagal (mungkin duplicate), ambil yang sudah ada
            $findCat = $pdo->prepare("SELECT id FROM categories WHERE nama_kategori = ?");
            $findCat->execute([trim($p['kategori'])]);
            $existingCat = $findCat->fetch();
            $kategoriId = $existingCat ? $existingCat['id'] : null;
        }
    }

    // Insert produk
    $deskripsi = trim($p['deskripsi'] ?? '');
    $stok = (int)($p['stok'] ?? 10);
    $stokMinimum = (int)($p['stok_minimum'] ?? 5);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO products (nama_produk, deskripsi, harga, stok, stok_minimum, kategori_id, barcode, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->execute([
            $nama,
            $deskripsi,
            $harga,
            $stok,
            $stokMinimum,
            $kategoriId,
            $barcode
        ]);
        $saved++;
    } catch (PDOException $e) {
        $errors[] = "{$nama}: gagal disimpan — " . $e->getMessage();
    }
}

$message = "{$saved} produk berhasil ditambahkan";
if ($skipped > 0) {
    $message .= ", {$skipped} dilewati";
}
if (count($errors) > 0) {
    $message .= ", " . count($errors) . " error";
}

echo json_encode([
    'success' => true,
    'saved' => $saved,
    'skipped' => $skipped,
    'errors' => $errors,
    'message' => $message
]);
