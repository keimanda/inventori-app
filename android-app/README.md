# 📱 Stockify POS — Android App (WebView APK)

Aplikasi Android native ringan (**AndroidX WebView**, Java 17, Gradle 8.9) yang terhubung langsung secara online ke server **Stockify POS**.

## Fitur Native
- Akses kamera & galeri (`FileProvider` + WebRTC camera permission) untuk **Scan AI** dan **Barcode Scanner**.
- Unduh laporan **Excel (`.xlsx`)** terautentikasi langsung ke folder `Downloads` via `DownloadManager`.
- Cetak **Struk Thermal & Label Barcode** langsung dari dialog Print Android melalui `AndroidBridge`.
- *Pull-to-refresh* dan halaman *offline retry* otomatis.

## Mengganti URL Server untuk Self-Hosting

Buka [`app/src/main/java/id/my/stockifypos/app/MainActivity.java`](./app/src/main/java/id/my/stockifypos/app/MainActivity.java) dan ubah 2 konstanta berikut ke domain server Anda:

```java
private static final String BASE_URL = "https://domain-anda.com/";
private static final String ALLOWED_HOST = "domain-anda.com";
```

## Cara Build APK

### Opsi 1 — Otomatis via GitHub Actions (Tanpa Install Android Studio)
1. Push perubahan di folder `android-app/` ke branch `main` (atau jalankan manual di tab **Actions → Build Stockify POS Android APK → Run workflow**).
2. Setelah workflow selesai (±2 menit), unduh artifact **`Stockify-POS-APK`** (`Stockify-POS.apk`).

### Opsi 2 — Build Lokal via Gradle / Android Studio
Prasyarat: **JDK 17**, **Android SDK (API 35)**, dan **Gradle 8.9**.

```bash
cd android-app
gradle assembleDebug
```

File APK hasil build berada di `android-app/app/build/outputs/apk/debug/app-debug.apk`.
