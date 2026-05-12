<?php
// ══════════════════════════════════════════════════════
// M Mart — Konfigurasi API Key Google Gemini
// ══════════════════════════════════════════════════════
// PETUNJUK SETUP:
// 1. Salin/rename file ini menjadi: api_config.php
// 2. Buka https://aistudio.google.com/app/apikey
// 3. Login dengan akun Google Anda
// 4. Klik "Create API Key" → Copy key-nya
// 5. Paste API key di bawah ini
// 6. JANGAN commit file api_config.php ke Git!
// ══════════════════════════════════════════════════════

define('GEMINI_API_KEY', 'MASUKKAN_API_KEY_GEMINI_ANDA_DI_SINI');

// Model Gemini yang digunakan
define('GEMINI_MODEL', 'gemini-2.5-flash');
