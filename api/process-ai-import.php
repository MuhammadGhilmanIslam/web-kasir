<?php
// ══════════════════════════════════════════════════════
// M Mart — AI Import: Proses File dengan Google Gemini
// Endpoint: POST /api/process-ai-import.php
// ══════════════════════════════════════════════════════

session_start();

// Cek autentikasi
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized — silakan login terlebih dahulu']);
    exit;
}

require_once '../config/api_config.php';

header('Content-Type: application/json; charset=utf-8');

// Validasi API Key
if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === 'ISI_API_KEY_ANDA_DISINI') {
    echo json_encode(['success' => false, 'error' => 'API Key Gemini belum dikonfigurasi. Buka config/api_config.php dan isi API key Anda.']);
    exit;
}

$type = $_POST['type'] ?? '';

if (!in_array($type, ['image', 'excel'])) {
    echo json_encode(['success' => false, 'error' => 'Tipe upload tidak valid. Pilih image atau excel.']);
    exit;
}

// ═══════════════════════════════════════
// MODE: Upload Gambar → Gemini Vision
// ═══════════════════════════════════════
if ($type === 'image') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== 0) {
        echo json_encode(['success' => false, 'error' => 'File gambar tidak ditemukan atau gagal diupload.']);
        exit;
    }

    $file = $_FILES['file'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'error' => 'Ukuran file melebihi 5MB.']);
        exit;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'error' => 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.']);
        exit;
    }

    $imageData = base64_encode(file_get_contents($file['tmp_name']));
    $mimeType = $file['type'];

    $prompt = <<<PROMPT
Kamu adalah asisten ekstraksi data produk untuk sistem kasir toko.
Analisis gambar ini dan ekstrak SEMUA informasi produk yang kamu temukan.

ATURAN EKSTRAKSI:
- Field WAJIB: nama_produk, harga (tanpa ini produk diabaikan)
- Field OPSIONAL (isi jika ada di gambar): barcode, deskripsi, stok, kategori, stok_minimum
- Harga: angka saja tanpa simbol/titik/koma (contoh: 5000, bukan "Rp 5.000")
- Barcode: PENTING! Isi field barcode dari data apapun yang berupa kode unik produk.
  Termasuk jika di gambar tertulis: "kode barang", "kode", "kode produk", "SKU",
  "no barang", "no. barang", "nomor barang", "item code", "product code", "PLU",
  "artikel", "no artikel", atau label serupa. Semua itu masukkan ke field "barcode".
  Jika benar-benar tidak ada kode apapun, baru isi null.
- Stok: jika tidak ada di gambar, isi default 10
- Stok minimum: jika tidak ada, isi default 5
- Kategori: pilih SATU dari daftar ini sesuai nama produk:
  Makanan, Minuman, Snack, Kesehatan, Kebersihan, Rumah Tangga, Elektronik, Pakaian, Lainnya
- Deskripsi: buat 1-2 kalimat singkat yang relevan jika tidak ada di gambar
- Jika gambar tidak mengandung data produk sama sekali, kembalikan array kosong

PENTING: Kembalikan HANYA JSON array valid. Tidak ada teks lain, tidak ada markdown, tidak ada penjelasan.

Format output:
[
  {
    "nama_produk": "string",
    "harga": 5000,
    "barcode": "123456" atau null,
    "deskripsi": "string",
    "stok": 10,
    "stok_minimum": 5,
    "kategori": "string"
  }
]
PROMPT;

    $payload = [
        'contents' => [[
            'parts' => [
                ['text' => $prompt],
                [
                    'inline_data' => [
                        'mime_type' => $mimeType,
                        'data' => $imageData
                    ]
                ]
            ]
        ]],
        'generationConfig' => [
            'temperature' => 0.1,
            'maxOutputTokens' => 4096,
        ]
    ];

    $result = callGeminiAPI($payload);
    echo json_encode($result);
    exit;
}

// ═══════════════════════════════════════
// MODE: Upload Excel/CSV → Parse + Gemini
// ═══════════════════════════════════════
if ($type === 'excel') {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== 0) {
        echo json_encode(['success' => false, 'error' => 'File tidak ditemukan atau gagal diupload.']);
        exit;
    }

    $file = $_FILES['file'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'error' => 'Ukuran file melebihi 2MB.']);
        exit;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
        echo json_encode(['success' => false, 'error' => 'Format file tidak didukung. Gunakan XLSX, XLS, atau CSV.']);
        exit;
    }

    $rawData = '';

    if ($ext === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = implode(',', $row);
        }
        fclose($handle);
        $rawData = implode("\n", $rows);

    } elseif (in_array($ext, ['xlsx', 'xls'])) {
        require_once '../libs/SimpleXLSX.php';

        $xlsx = SimpleXLSX::parse($file['tmp_name']);
        if ($xlsx === false) {
            echo json_encode(['success' => false, 'error' => 'Gagal membaca file Excel: ' . SimpleXLSX::parseError()]);
            exit;
        }

        $rows = $xlsx->rows();
        foreach ($rows as $row) {
            $rawData .= implode(',', $row) . "\n";
        }
    }

    if (empty(trim($rawData))) {
        echo json_encode(['success' => false, 'error' => 'File kosong atau tidak dapat dibaca.']);
        exit;
    }

    $prompt = <<<PROMPT
Kamu adalah asisten normalisasi data produk untuk sistem kasir toko.
Di bawah ini adalah data mentah dari file Excel/CSV yang diupload pengguna.

DATA MENTAH:
{$rawData}

TUGAS KAMU:
1. Identifikasi kolom mana yang berisi: nama produk, harga, barcode/kode, stok, kategori, deskripsi
   (kolom bisa dalam bahasa Indonesia, Inggris, atau singkatan)
2. Bersihkan data: hapus spasi berlebih, normalisasi harga ke angka saja (tanpa Rp, titik, koma)
3. PENTING untuk field barcode: Kolom apapun yang berisi kode unik produk harus dimasukkan
   ke field "barcode". Termasuk kolom berlabel: "kode barang", "kode", "kode produk",
   "SKU", "no barang", "no. barang", "nomor barang", "item code", "product code",
   "PLU", "artikel", "no artikel", "barcode", atau label serupa.
4. Untuk field yang kosong, lengkapi:
   - deskripsi: buat 1-2 kalimat dari nama produk
   - kategori: tentukan dari nama produk (pilihan: Makanan, Minuman, Snack, Kesehatan,
     Kebersihan, Rumah Tangga, Elektronik, Pakaian, Lainnya)
   - stok: default 10 jika tidak ada
   - stok_minimum: default 5 jika tidak ada
   - barcode: null jika benar-benar tidak ada kode apapun
5. Produk yang WAJIB diabaikan: jika nama_produk kosong ATAU harga tidak valid/nol
6. Baris header tabel JANGAN diikutkan sebagai produk

PENTING: Kembalikan HANYA JSON array valid. Tidak ada teks lain, tidak ada markdown.

[
  {
    "nama_produk": "string",
    "harga": 5000,
    "barcode": "123456" atau null,
    "deskripsi": "string",
    "stok": 10,
    "stok_minimum": 5,
    "kategori": "string"
  }
]
PROMPT;

    $payload = [
        'contents' => [[
            'parts' => [['text' => $prompt]]
        ]],
        'generationConfig' => [
            'temperature' => 0.1,
            'maxOutputTokens' => 8192,
        ]
    ];

    $result = callGeminiAPI($payload);
    echo json_encode($result);
    exit;
}

// ═══════════════════════════════════════
// Helper: Panggil Gemini API
// ═══════════════════════════════════════
function callGeminiAPI($payload) {
    $model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.0-flash';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . GEMINI_API_KEY;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'error' => 'Gagal menghubungi Gemini API: ' . $curlError];
    }

    if ($httpCode !== 200) {
        $errorData = json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? "HTTP Error $httpCode";
        return ['success' => false, 'error' => 'Gemini API Error: ' . $errorMsg];
    }

    $result = json_decode($response, true);
    $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '[]';

    // Bersihkan jika ada markdown code block
    $text = preg_replace('/```json\s*|```\s*/i', '', $text);
    $text = trim($text);

    $products = json_decode($text, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'error' => 'Gagal parsing respons AI. Coba lagi dengan gambar/file yang lebih jelas.', 'raw' => $text];
    }

    return ['success' => true, 'products' => $products ?? []];
}
