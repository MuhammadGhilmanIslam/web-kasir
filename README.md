<div align="center">

<img src="https://raw.githubusercontent.com/microsoft/fluentui-emoji/main/assets/Convenience%20store/3D/convenience_store_3d.png" width="100" alt="M Mart Logo"/>

# 🛒 M Mart — Modern POS System

**Sistem kasir modern berbasis web dengan kecerdasan buatan (AI)**

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Google Gemini](https://img.shields.io/badge/Google%20Gemini-AI-4285F4?style=for-the-badge&logo=google&logoColor=white)](https://aistudio.google.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

[✨ Fitur](#-fitur) • [🚀 Instalasi](#-instalasi-lokal) • [🤖 Setup AI](#-setup-ai-import) • [📸 Screenshot](#-screenshot) • [🗄️ Database](#️-struktur-database)

</div>

---

## 📖 Tentang Proyek

**M Mart** adalah sistem Point of Sale (POS) berbasis web yang dibangun dengan PHP & MySQL. Dilengkapi dengan fitur **AI Import** menggunakan Google Gemini untuk menambahkan produk secara otomatis hanya dari foto atau deskripsi teks.

Sistem ini mendukung dua role pengguna:
- 👨‍💼 **Manager** — Kelola produk, kategori, laporan, dan pengguna
- 🧑‍💻 **Kasir** — Proses transaksi penjualan secara real-time

---

## ✨ Fitur

### 🏪 Modul Kasir
- ✅ Transaksi penjualan real-time
- ✅ Pencarian produk cepat (barcode / nama)
- ✅ Hitung kembalian otomatis
- ✅ Cetak struk langsung dari browser
- ✅ Riwayat transaksi harian

### 📊 Modul Manager
- ✅ Dashboard dengan grafik penjualan
- ✅ Manajemen produk & kategori
- ✅ Manajemen pengguna (kasir & manager)
- ✅ Laporan penjualan (harian, bulanan, tahunan)
- ✅ Export laporan ke Excel/CSV
- ✅ Katalog produk publik

### 🤖 AI Import (Google Gemini)
- ✅ Import produk dari **foto produk** (scan gambar → data otomatis)
- ✅ Import produk dari **deskripsi teks**
- ✅ Generate nama, harga, kategori, dan stok secara otomatis
- ✅ Preview sebelum simpan ke database

---

## 🛠️ Tech Stack

| Komponen | Teknologi |
|---|---|
| Backend | PHP 8.x (PDO, OOP) |
| Database | MySQL 8 |
| Frontend | HTML5, CSS3, JavaScript (Vanilla) |
| AI Engine | Google Gemini API (`gemini-2.5-flash`) |
| Server | Apache (XAMPP / Hosting) |
| Tema | Custom Dark/Modern UI |

---

## 🚀 Instalasi Lokal

### Prasyarat
- [XAMPP](https://www.apachefriends.org/) (PHP 8.x + MySQL)
- Git

### Langkah-langkah

**1. Clone repositori**
```bash
git clone https://github.com/USERNAME/kasir-modern.git
cd kasir-modern
```

> 🔁 Ganti `USERNAME` dengan username GitHub Anda.

**2. Pindahkan ke folder XAMPP**
```bash
# Letakkan folder project di:
C:\xampp\htdocs\kasir-modern\
```

**3. Import database**
- Buka [phpMyAdmin](http://localhost/phpmyadmin)
- Buat database baru bernama `kasir_db`
- Import file `database_structure.sql`

**4. Konfigurasi database**

Edit file `config/database.php` sesuai kredensial lokal Anda:
```php
$host     = 'localhost';
$dbname   = 'kasir_db';
$username = 'root';
$password = '';      // Kosong jika XAMPP default
```

**5. Setup AI Import** *(Opsional)*

Lihat bagian [🤖 Setup AI Import](#-setup-ai-import) di bawah.

**6. Akses aplikasi**

Buka browser dan kunjungi:
```
http://localhost/kasir-modern
```

### Akun Default

| Role | Username | Password |
|---|---|---|
| Manager | `manager` | `manager123` |
| Kasir | `kasir` | `kasir123` |

> ⚠️ **Penting:** Segera ganti password setelah login pertama!

---

## 🤖 Setup AI Import

Fitur AI Import menggunakan Google Gemini API yang **gratis**.

**1. Dapatkan API Key**
- Buka [Google AI Studio](https://aistudio.google.com/app/apikey)
- Login dengan akun Google Anda
- Klik **"Create API Key"** → copy key-nya

**2. Buat file konfigurasi**
```bash
# Salin template dan isi dengan API key Anda
cp config/api_config.example.php config/api_config.php
```

**3. Edit file `config/api_config.php`**
```php
define('GEMINI_API_KEY', 'PASTE_API_KEY_ANDA_DI_SINI');
define('GEMINI_MODEL', 'gemini-2.5-flash');
```

**4. Gunakan fitur AI Import**
- Login sebagai Manager
- Buka menu **Produk → AI Import**
- Upload foto produk atau ketik deskripsi
- Review hasil AI → Simpan ke database

---

## 🗄️ Struktur Database

```sql
-- Tabel Utama
├── users           -- Data pengguna (manager & kasir)
├── categories      -- Kategori produk
├── products        -- Data produk
├── transactions    -- Header transaksi
└── transaction_items -- Detail item per transaksi
```

File lengkap: [`database_structure.sql`](database_structure.sql)

---

## 📁 Struktur Proyek

```
kasir-modern/
├── 📂 api/                     # REST API endpoints
│   ├── process-ai-import.php   # AI import processor
│   └── save-ai-products.php    # Simpan hasil AI ke DB
├── 📂 assets/                  # Static assets
│   ├── css/                    # Stylesheet per halaman
│   ├── js/                     # JavaScript per halaman
│   └── images/                 # Gambar & ikon
├── 📂 config/                  # Konfigurasi
│   ├── database.php            # Koneksi database
│   └── api_config.example.php  # Template API key
├── 📂 includes/                # Helper & auth
│   ├── auth.php                # Pengecekan sesi login
│   └── functions.php           # Fungsi umum
├── 📂 kasir/                   # Halaman modul kasir
│   ├── dashboard.php
│   ├── transaksi.php
│   ├── produk.php
│   └── riwayat.php
├── 📂 manager/                 # Halaman modul manager
│   ├── dashboard.php
│   ├── produk.php
│   ├── kategori.php
│   ├── laporan.php
│   ├── transaksi.php
│   └── user.php
├── 📄 catalog.php              # Katalog produk publik
├── 📄 login.php                # Halaman login
├── 📄 database_structure.sql   # Skema database
└── 📄 .htaccess                # Konfigurasi Apache
```

---

## 🔐 Keamanan

- Password di-hash menggunakan `password_hash()` (bcrypt)
- Semua query menggunakan **PDO Prepared Statements** (anti SQL Injection)
- Sesi login diverifikasi di setiap halaman (`auth.php`)
- File `config/api_config.php` di-ignore dari Git
- Direktori `uploads/` dilindungi `.htaccess`

---

## 🤝 Kontribusi

Pull request sangat diterima! Untuk perubahan besar, silakan buka **Issue** terlebih dahulu.

1. Fork repositori ini
2. Buat branch fitur: `git checkout -b fitur/nama-fitur`
3. Commit perubahan: `git commit -m 'feat: tambah fitur X'`
4. Push ke branch: `git push origin fitur/nama-fitur`
5. Buat Pull Request

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).

---

<div align="center">

Dibuat dengan ❤️ oleh **[Ghilman](https://github.com/USERNAME)**

⭐ Jika proyek ini membantu, jangan lupa beri **Star**!

</div>
