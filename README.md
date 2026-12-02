# SADAYA UMPEG (Pojok Bapelit)

Aplikasi web layanan administrasi umum dan kepegawaian berbasis Laravel untuk pengelolaan **Booking Aula**, **Layanan Surat**, **Absensi QR Code**, **Pajak Kendaraan Dinas**, **Notifikasi Realtime**, dan **Asisten AI**.

---

## Fitur Utama

### 1. Multi-Role & Manajemen Akun
- Mendukung **multi-role** pada satu akun (`user`, `admin`, `pengelola_surat`, `pengelola_aula`, `pengelola_absensi`, `pengelola_kendaraan`).
- Pengelolaan akun pegawai, status aktif/nonaktif, filter bidang/jabatan/role, serta manajemen sesi perangkat dan riwayat login.

### 2. Dashboard Utama & Dashboard Khusus Role
- **Dashboard Utama** (`/admin/dashboard`): ringkasan sistem yang dapat diakses oleh seluruh role.
- **Dashboard Pengelola Surat** (`/admin/dashboard/surat`): statistik surat harian, mingguan, bulanan, tahunan, dan 5 surat terakhir.
- **Dashboard Pengelola Aula** (`/admin/dashboard/aula`): ringkasan booking menunggu, disetujui, selesai, dan aula paling sering digunakan.
- **Dashboard Pengelola Absensi** (`/admin/dashboard/absensi`): statistik kehadiran, grafik 7 hari terakhir, distribusi absensi, dan daftar pegawai belum absen.
- **Dashboard Pajak Kendaraan** (`/admin/dashboard/kendaraan`): ringkasan kendaraan aktif/nonaktif, pajak terlambat, pajak jatuh tempo $\le$ 30 hari, dan pajak lunas bulan ini.

### 3. Booking Aula & Kalender Ketersediaan
- Pemesanan aula berdasarkan sesi (`pagi`, `siang`, `seharian`) dengan pengecekan bentrok jadwal otomatis.
- Kalender interaktif yang membedakan booking sebagian sesi dan booking seharian penuh.
- Persetujuan, penolakan, penyelesaian booking oleh admin/pengelola aula, serta sinkronisasi status selesai otomatis untuk booking yang telah melewati jadwalnya.

### 4. Pengelolaan Surat & Google Drive
- Pembuatan dan pengambilan nomor surat oleh pegawai.
- Pengelolaan arsip surat, pengaturan format surat, ekspor data, serta integrasi upload ke Google Drive (OAuth 2.0).

### 5. Absensi & Presensi QR Code
- Pembuatan sesi absensi dengan pilihan preset (`Ice Breaking`, `Upacara`, `Rapat`) atau manual, serta pemilihan peserta berdasarkan bidang, jabatan, nama spesifik, dan pengecualian nama.
- Generate QR Code unik per sesi, scan kamera/token oleh pegawai, validasi SweetAlert2 saat simpan kehadiran, penguncian sesi, dan ekspor Excel.

### 6. Pajak Kendaraan Dinas
- Daftar kendaraan dinas beserta status pajak tahunan dan 5 tahunan.
- Banner peringatan pajak mendesak, penandaan pajak sudah bayar (otomatis membuat periode jatuh tempo berikutnya), serta hak kelola untuk `admin` dan `pengelola_kendaraan`.

### 7. Notifikasi Realtime, Tema & Tampilan Responsif
- Notifikasi realtime berbasis Server-Sent Events (SSE) dan Web Push dengan pengaturan suara notifikasi.
- Dukungan **Dark Mode / Light Mode** dan navigasi responsif desktop maupun mobile sidebar.
- Asisten **Chatbot AI** terintegrasi untuk membantu pengguna.

---

## Tech Stack

### Backend
- **PHP** `^8.3`
- **Laravel Framework** `^13.17`
- **Laravel Breeze** `^2.4` & **Laravel Tinker** `^3.0`
- **Maatwebsite Excel** (`maatwebsite/excel` `^4.0`) — ekspor data Excel
- **Simple QRCode** (`simplesoftwareio/simple-qrcode` `^4.2`) — generator QR Code absensi
- **Google API Client** (`google/apiclient` `^2.20`) — integrasi Google Drive
- **Google Gemini PHP** (`google-gemini-php/laravel` `^2.0`) — integrasi AI
- **Laravel WebPush** (`laravel-notification-channels/webpush` `^13.0`) — push notification

### Frontend
- **Tailwind CSS** (`^3.1.0`) + `@tailwindcss/forms`
- **Alpine.js** (`^3.4.2`)
- **SweetAlert2** (`^11.26.25`)
- **Vite** (`^8.0.0`) & `laravel-vite-plugin` (`^3.1`)
- **Laravel Echo** (`^2.5.0`) & **Pusher JS** (`^8.6.0`)

### Development & Testing
- **PHPUnit** (`^12.5.12`)
- **Laravel Pint** (`^1.27`)
- **Laravel Boost** (`^2.10`), **Laravel Pail** (`^1.2.5`), **Laravel IDE Helper** (`^3.7`)

---

## Perintah Install Package (Terminal)

Jika meng-clone projek ini langsung, cukup jalankan `composer install` dan `npm install` karena seluruh package sudah tercatat di `composer.json` dan `package.json`. Berikut daftar perintah terminal per package apabila ingin menginstall ulang atau memasang secara manual:

### 1. Package Backend (Composer)
```bash
# Package utama (Gemini AI, Google Drive API, WebPush, Export Excel, QR Code)
composer require google-gemini-php/laravel google/apiclient laravel-notification-channels/webpush maatwebsite/excel simplesoftwareio/simple-qrcode

# Package development (Breeze, Pint, Pail, IDE Helper, Boost)
composer require --dev laravel/breeze laravel/pint laravel/pail barryvdh/laravel-ide-helper laravel/boost
```

### 2. Package Frontend (NPM)
```bash
# SweetAlert2 (notifikasi & dialog konfirmasi)
npm install sweetalert2

# Vite, Tailwind CSS, Alpine.js, Laravel Echo & Pusher JS
npm install -D vite laravel-vite-plugin tailwindcss @tailwindcss/forms @tailwindcss/vite postcss autoprefixer alpinejs laravel-echo pusher-js concurrently
```

---

## Instalasi & Menjalankan Secara Lokal

1. **Install dependency PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

2. **Siapkan environment & application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dan kredensial layanan (Google Drive / Gemini / Groq) pada file `.env`.

3. **Jalankan migrasi database & storage link**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

4. **Build aset frontend**
   ```bash
   npm run build
   ```
   Atau gunakan mode pengembangan:
   ```bash
   npm run dev
   ```

5. **Jalankan server**
   ```bash
   php artisan serve
   ```
   Atau akses melalui virtual host Laragon sesuai konfigurasi lokal Anda.

---

## Pengujian & Code Formatting

- Menjalankan test suite:
  ```bash
  php artisan test
  ```
- Merapikan format kode PHP dengan Laravel Pint:
  ```bash
  vendor/bin/pint
  ```
