<div align="center">

# 📦 Stockify POS

**Sistem Inventori Gudang & Point of Sale (POS) Modern Berbasis Web, PWA, dan Android APK**
*Dilengkapi Smart Scan Produk AI (< 10 detik), Barcode Scanner, Struk Thermal 80mm, Export Excel `.xlsx`, dan Notifikasi Stok Telegram.*

[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=flat-square&logo=docker&logoColor=white)](./Dockerfile)
[![Build Docker Image](https://github.com/keimanda/inventori-app/actions/workflows/docker.yml/badge.svg)](https://github.com/keimanda/inventori-app/actions/workflows/docker.yml)
[![Build Android APK](https://github.com/keimanda/inventori-app/actions/workflows/build-apk.yml/badge.svg)](https://github.com/keimanda/inventori-app/actions/workflows/build-apk.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-10b981?style=flat-square)](./LICENSE)

🌐 **Live Production:** [https://stockifypos.my.id](https://stockifypos.my.id)

</div>

---

## ✨ Fitur Utama

| Modul | Kemampuan Utama |
| :--- | :--- |
| **📊 Dashboard Real-Time** | 4 KPI harian (Omzet, Laba, Nilai Aset, Peringatan Stok & Expired ≤ 30 hari), grafik pergerakan stok 7 hari (**Chart.js**, zona waktu WIB), serta widget produk terbaru. |
| **🛒 Kasir POS Modern** | Tampilan kasir bergaya modern (pill filter kategori horizontal, scanner barcode kamera/USB, **Hold/Parkir Antrean**, Diskon Rp, metode **Tunai / QRIS / Debit / Transfer**, tombol uang cepat 1-tap, dan anti manipulasi harga di server). |
| **🤖 Smart Scan Produk AI** | Foto kemasan produk → terisi otomatis dalam **5–7 detik** (batas keras ≤ 10 detik) menggunakan **Gemini AI** + pencarian internet paralel (**Google Suggest ID**, **UPCItemDB**, **OpenFoodFacts**, opsional **Serper / Tavily**) lengkap dengan **pilihan varian internet 1-tap** & estimasi harga marketplace Indonesia. |
| **📦 Master Produk & Barcode** | CRUD produk, Auto-SKU, kalkulator laba/margin real-time, lokasi rak, tanggal kedaluwarsa, kompresi foto otomatis di browser, dan cetak stiker label barcode **CODE128** (`JsBarcode`). |
| **🔄 Mutasi & Stock Opname** | Pencatatan Stok Masuk, Stok Keluar, dan Stock Opname khusus Admin dengan `DB::transaction()` + `lockForUpdate()` anti *race condition* / stok minus, plus **Notifikasi Bot Telegram** otomatis saat stok menipis. |
| **🧾 Struk Thermal, VOID & Excel** | Struk thermal 80mm siap cetak, fitur **VOID / Retur** (otomatis mengembalikan stok & mencatat log audit), serta **Export Laporan Excel asli (`.xlsx`)** dengan **PhpSpreadsheet** (format Rupiah, rumus `=SUM()`, anti *Formula Injection*). |
| **🔐 Keamanan & Manajemen Akun** | RBAC (`Admin` vs `Kasir`), rate limiting login/API, verifikasi password lama/Admin saat ganti password, dan **Reset Data Operasional** dengan 3 lapis keamanan (RBAC + Password Admin + ketik `RESET`). |
| **📱 PWA & Native Android APK** | Responsif desktop/tablet/HP dengan bottom navigation bar, dapat di-install sebagai **PWA**, serta tersedia source **Android WebView APK** ([`android-app/`](./android-app/README.md)) dengan dukungan kamera & cetak thermal native. |

---

## 🏗️ Arsitektur Sistem

```mermaid
flowchart LR
    Client["Web Browser / PWA / Android APK"] -->|HTTPS| DNS["Cloudflare DNS + SSL"]
    DNS --> App["Laravel 13 + PHP 8.3-FPM + Nginx (Docker :8080)"]
    App --> DB[("MySQL 8.4 / SQLite")]
    App --> Gemini["Gemini Interactions API (Vision & Synthesis)"]
    App --> Web["Google Suggest ID · UPCItemDB · OpenFoodFacts"]
    App --> Tele["Telegram Bot Alert API"]
```

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.3, Laravel 13, Eloquent ORM, PhpSpreadsheet
- **Frontend:** Blade Templates, Bootstrap 5.3, Bootstrap Icons, Chart.js 4, DataTables 2, Html5-QRCode, JsBarcode
- **Database:** MySQL 8.4 (Produksi / Docker) atau SQLite (Development lokal instan)
- **AI & Integrasi:** Google Gemini Interactions API, Google Suggest, UPCItemDB, OpenFoodFacts, Telegram Bot API (opsional Serper Google Shopping / Tavily)
- **Mobile:** Progressive Web App (Manifest + Service Worker) & Native Android WebView (Java 17, AndroidX, Gradle 8.9)
- **DevOps & Cloud:** Docker (`serversideup/php:8.3-fpm-nginx`), GitHub Actions CI/CD (GHCR + APK Builder), Microsoft Azure App Service & Cloudflare DNS

---

## 🚀 Panduan Instalasi & Self-Hosting

Siapa pun dapat menjalankan atau men-deploy **Stockify POS** sendiri dengan salah satu dari 3 cara berikut.

### Cara 1 — Docker Compose (Rekomendasi, 1 Perintah)

Prasyarat: [Docker & Docker Compose](https://docs.docker.com/get-docker/).

```bash
# 1. Clone repository
git clone https://github.com/keimanda/inventori-app.git
cd inventori-app

# 2. Salin konfigurasi environment & sesuaikan (isi GEMINI_API_KEY bila ingin Scan AI aktif)
cp .env.example .env

# 3. Generate APP_KEY (atau isi manual base64 key di .env)
docker compose run --rm app php artisan key:generate --show

# 4. Jalankan container Aplikasi (port 8080) & MySQL 8.4
docker compose up -d --build

# 5. Jalankan migrasi & data awal (kategori + akun Admin/Kasir)
docker compose exec app php artisan migrate --seed --force
```

Aplikasi langsung dapat diakses di **`http://localhost:8080`**.

---

### Cara 2 — Instalasi Lokal Tanpa Docker (PHP 8.3 / Laragon / XAMPP)

Prasyarat: PHP >= 8.3 (ekstensi `pdo_mysql`/`pdo_sqlite`, `gd`, `zip`, `intl`, `bcmath`) dan [Composer](https://getcomposer.org/).

```bash
# 1. Clone repository
git clone https://github.com/keimanda/inventori-app.git
cd inventori-app

# 2. Install dependensi PHP
composer install

# 3. Siapkan file .env & kunci aplikasi
cp .env.example .env
php artisan key:generate

# 4. (Jika memakai SQLite) buat file database kosong
touch database/database.sqlite   # Windows PowerShell: New-Item database/database.sqlite

# 5. Migrasi tabel & seeder awal
php artisan migrate --seed

# 6. Jalankan server lokal
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

> **Akun Awal Hasil Seeder:** Atur email & password awal melalui `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `KASIR_EMAIL`, dan `KASIR_PASSWORD` di file `.env` sebelum menjalankan `php artisan migrate --seed`. Segera ganti password bawaan setelah login pertama di menu **Akun & Sistem**.

---

### Cara 3 — Deploy ke Cloud (Azure App Service / VPS / Railway / Render)

Repository ini sudah dilengkapi [`Dockerfile`](./Dockerfile) (mendengarkan di port **`8080`**) dan workflow otomatis [`.github/workflows/docker.yml`](./.github/workflows/docker.yml) yang mempublikasikan image ke **GitHub Container Registry (GHCR)**:

1. Fork repository ini, lalu aktifkan GitHub Actions agar image otomatis dibangun ke `ghcr.io/<username>/inventori-app:latest`.
2. Deploy container image tersebut ke platform cloud pilihan (Azure App Service, Railway, Render, Fly.io, atau VPS Docker) dengan port **`8080`** (`WEBSITES_PORT=8080` untuk Azure).
3. Hubungkan database MySQL 8.x dan isi seluruh *Environment Variables* sesuai tabel di bawah.
4. Jalankan `php artisan migrate --seed --force` satu kali saat inisialisasi pertama.

---

## ⚙️ Variabel Environment (`.env`)

| Variabel | Wajib | Keterangan |
| :--- | :---: | :--- |
| `APP_KEY` | ✅ | Kunci enkripsi Laravel (`php artisan key:generate --show`) |
| `APP_URL` | ✅ | URL domain publik (misal `https://pos.domainanda.com`) |
| `APP_TIMEZONE` / `APP_LOCALE` | Opsional | Default `Asia/Jakarta` & `id` |
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ✅ | Koneksi MySQL 8.x atau `sqlite` untuk lokal |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | Opsional | Kredensial akun Admin awal saat menjalankan `db:seed` |
| `KASIR_EMAIL` / `KASIR_PASSWORD` | Opsional | Kredensial akun Kasir awal saat menjalankan `db:seed` |
| `GEMINI_API_KEY` | Untuk Scan AI | API Key gratis/berbayar dari [Google AI Studio](https://aistudio.google.com/apikey) |
| `GEMINI_SEARCH_GROUNDING` | Opsional | Set `true` jika API key Gemini menggunakan Paid Tier (Google Search Grounding) |
| `SERPER_API_KEY` / `TAVILY_API_KEY` | Opsional | API key opsional untuk pencarian harga live Google Shopping Indonesia / Web |
| `TELEGRAM_BOT_TOKEN` / `TELEGRAM_CHAT_ID` | Opsional | Aktifkan notifikasi stok menipis otomatis ke grup/chat Telegram |

---

## 📱 Build Android APK Sendiri

Source code aplikasi Android native WebView tersedia di folder [`android-app/`](./android-app/). Untuk mengarahkan APK ke domain self-host Anda sendiri dan mem-build file `.apk`, ikuti panduan singkat di [`android-app/README.md`](./android-app/README.md).

---

## 📂 Struktur Folder

```text
inventori-app/
├── app/
│   ├── Http/Controllers/      # Auth, Dashboard, Item, Category, Pos, SmartScan, StockTransaction, User
│   ├── Http/Middleware/       # EnsureRole (RBAC) & SecurityHeaders
│   ├── Models/                # User, Category, Item, StockTransaction, PosSale, PosSaleItem
│   └── Services/              # TelegramAlertService
├── config/                    # Konfigurasi Laravel & services.php (Gemini, Search, Telegram)
├── database/
│   ├── migrations/            # Skema 6 tabel inti + kolom POS, foto, rak, kedaluwarsa, VOID
│   └── seeders/               # CategorySeeder & UserSeeder
├── public/                    # Entrypoint web & aset PWA (manifest.json, sw.js, icons/)
├── resources/views/           # Seluruh tampilan Blade modern responsif (Desktop & Mobile/APK)
├── routes/web.php             # Definisi seluruh route web & internal AJAX API
├── android-app/               # Source code native Android WebView APK (Java 17 + Gradle 8.9)
├── .github/workflows/         # CI/CD otomatis Build Docker Image (GHCR) & Build Android APK
├── Dockerfile                 # Production container image (PHP 8.3-FPM + Nginx :8080)
└── docker-compose.yml         # Setup 1-perintah self-hosting (App + MySQL 8.4)
```

---

## 🧪 Pengujian

```bash
php artisan test
```

---

## 👥 Tim Pengembang (Kelompok 1 — Pemrograman Web)

- **Arya Nandika** — Cloud Infrastructure (Azure/Docker/DNS), API & Smart Scan AI, Auth & Security, Database Cloud, Dashboard
- **Sulthan** — Stok Masuk, Stok Keluar, & Stock Opname
- **Muhammad Fatihurrahman (Aufa)** — Master Kategori, Data Barang (Produk), & Kasir POS
- **M. Zayyan Aflah G.** — PWA & Android APK, Database (Migrasi/Seeder/Model), Manajemen Akun & Reset Data
- **Keishya Manda S** — Riwayat Struk POS (Thermal & VOID) & Riwayat Mutasi Stok (Export Excel `.xlsx`)

---

## 📄 Lisensi

Proyek ini dirilis di bawah lisensi [MIT](./LICENSE). Anda bebas menggunakan, memodifikasi, dan men-deploy ulang proyek ini dengan tetap menyertakan atribusi lisensi.
