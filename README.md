# 🍽️ E-Kantin: Sistem Ekosistem Kantin Sekolah Terintegrasi

> **Proyek Tugas Akhir (Capstone Project)**
> Mengubah proses jual-beli di kantin sekolah menjadi ekosistem digital yang aman, cepat, dan anti-antrean dengan standar arsitektur perangkat lunak kelas industri.

---

## 👨‍💻 Pengembang
*   **Nama:** Gumilang Tirtha Perdana
*   **Kelas:** XII RPL
*   **Sekolah:** SMK Negeri 2 Buduran
*   **Tahun:** 2026

---

## 📖 Deskripsi Singkat
E-Kantin adalah aplikasi berbasis *Multi-Platform* yang terdiri dari **Backend API (Laravel)** dan **Aplikasi Mobile (Android Native)**. Aplikasi ini dirancang untuk memecahkan masalah klasik di kantin sekolah: antrean panjang, uang kembalian yang rumit, dan kecurangan stok. 

Berbeda dari aplikasi pesan-antar makanan biasa, E-Kantin dibangun dengan fitur keamanan dan keuangan tingkat *Fintech*.

---

## ✨ Fitur Utama & Kompleksitas Sistem

### 🛡️ 1. Keamanan Tingkat Tinggi (Security First)
*   **End-to-End Encryption (E2EE):** Data login dan transaksi dienkripsi di sisi Android menggunakan *Hybrid Encryption* (AES-256-GCM + RSA-OAEP) sebelum dikirim ke server.
*   **Custom Math Captcha:** Menggantikan Cloudflare Turnstile untuk mencegah serangan *Bot* tanpa membebani pengguna.
*   **Liveness Detection:** Verifikasi wajah (menggunakan Google ML Kit) yang mendeteksi pergerakan (Hadap Depan -> Kiri -> Kanan) untuk memastikan pengguna adalah manusia asli, bukan foto.
*   **Anti-Replay Attack:** Menggunakan sistem `nonce` dan `timestamp` agar request yang dicegat tidak bisa dikirim ulang.

### 🏦 2. Sistem Keuangan Kelas Fintech (Financial Core)
*   **Escrow Account:** Uang siswa yang sudah *checkout* **ditahan** oleh sistem. Uang baru cair ke saldo Kantin setelah siswa menekan tombol "Pesanan Diterima".
*   **Double-Entry Ledger:** Mencatat setiap perpindahan uang (Debit/Kredit) secara presisi. Tidak ada saldo yang bisa dimanipulasi (Anti-Fraud).
*   **Platform Fee:** Memotong komisi secara otomatis untuk Admin/Pemilik Sistem di setiap transaksi.
*   **Sistem Diskon Berlapis (Stacking):** Bisa menggabungkan potongan Voucher dan KantinCoins secara bersamaan.

### 🚀 3. Ketahanan Aplikasi (Offline-First)
*   **Local Database:** Menggunakan Room Database dengan enkripsi SQLCipher. Data menu dan riwayat tetap bisa dilihat meskipun internet mati.
*   **WorkManager Sync:** Jika siswa memesan saat *offline*, pesanan masuk ke antrean lokal dan akan otomatis terkirim ke server saat internet menyala.

### 📜 4. Aturan Bisnis & Manajemen Antrean (SLA)
*   **SLA Timer:** Kantin wajib mengonfirmasi pesanan dalam 2 menit. Jika lewat, sistem otomatis membatalkan pesanan dan mengembalikan uang (Auto-Cancel).
*   **Sistem Strike (Penalti):** Siswa/Kantin yang melanggar aturan (misal: bolos mengambil pesanan) akan mendapatkan *Strike*. Jika mencapai 3x, akun dibekukan.
*   **Pickup Code:** Siswa mendapatkan kode unik (misal: A-042) untuk ditunjukkan ke kantin. Mencegah salah ambil makanan.

### 🎮 5. Gamifikasi & AI (User Engagement)
*   **KantinCoins & Mini-Games:** Terdapat 5 mini-games (Spin Wheel, Capit, Happy Jump, Math Quiz, Puzzle) berbasis HTML5 WebView. Koin yang didapat bisa dipakai untuk potongan harga.
*   **AI Assistant (Gemini):** Chatbot cerdas yang terintegrasi dengan Gemini API. Bot ini memiliki *System Prompt* yang memahami seluruh arsitektur E-Kantin dan bisa menjawab pertanyaan pengguna secara *real-time*.

---

## 🛠️ Teknologi yang Digunakan (Tech Stack)

| Kategori | Teknologi / Library |
| :--- | :--- |
| **Backend (API)** | Laravel 11, PHP 8.2, MySQL |
| **Frontend (Mobile)** | Kotlin, Jetpack Compose, Hilt (Dependency Injection), Retrofit |
| **Local Storage** | Room Database, SQLCipher (Enkripsi DB), DataStore |
| **Keamanan & API** | phpseclib (RSA), OkHttp Interceptor, Sanctum |
| **Pihak Ketiga** | Midtrans (Payment Gateway), Google ML Kit (Face), Gemini API |
| **Infrastruktur** | Cloudflare Named Tunnel, Domain Kustom |

---

## 🏗️ Arsitektur Singkat
1.  **Android** mengirim request terenkripsi (E2EE) ke **Laravel API** via **Cloudflare Tunnel**.
2.  Laravel mendekripsi request, memvalidasi Captcha/Strike, lalu memproses **Escrow/Ledger**.
3.  Laravel mengembalikan response terenkripsi yang hanya bisa dibuka oleh *Private Key* di HP Siswa.
4.  Data disimpan di **Room DB** (Android) untuk mendukung mode *Offline*.

---

## 🚀 Cara Menjalankan Proyek (Development)

### 1. Backend (Laravel)
```bash
cd WebKantin
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
