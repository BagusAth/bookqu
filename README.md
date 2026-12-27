# BookQu — Modern Multi-Tenant Booking & Reservation Management Platform

<p align="center">
  <img src="public/favicon.ico" width="80" height="80" alt="BookQu Logo" style="border-radius: 20px; box-shadow: 0 10px 25px rgba(56, 33, 134, 0.2);">
</p>

<p align="center">
  <strong>Solusi terpadu manajemen jadwal, reservasi pelanggan, transaksi walk-in kasir, dan integrasi pembayaran online multi-tenant.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4.0-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpinedotjs&logoColor=white" alt="Alpine.js">
  <img src="https://img.shields.io/badge/Payment-SingaPay_%7C_Midtrans-002855?style=for-the-badge" alt="SingaPay | Midtrans">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License MIT">
</p>

---

## 📖 Tentang BookQu

**BookQu** adalah platform SaaS *multi-tenant* yang dirancang untuk mempermudah operasional berbagai jenis bisnis berbasis reservasi dan persewaan waktu—seperti studio foto & musik, sewa lapangan olahraga, salon, klinik kecantikan, ruang kerja (*coworking space*), hingga jasa konsultasi profesional.

Dengan BookQu, setiap pemilik bisnis (*Tenant/Owner*) memiliki halaman etalase publik tersendiri (`/{tenant-slug}`), sistem penentuan slot jadwal fleksibel, penerimaan pembayaran digital otomatis melalui gateway terpadu (**SingaPay** sebagai default, **Midtrans** sebagai alternatif), serta portal dasbor komprehensif untuk mengelola kasir *walk-in* dan jadwal di tempat secara *real-time*.

---

## ✨ Fitur Utama

| Bagian | Untuk siapa | Isi |
| :--- | :--- | :--- |
| Portal owner (`/owner`) | Pemilik, manajer, kasir | Beranda, Kalender, Booking (termasuk walk-in), Pelanggan, Layanan, Unit, Jam Buka & Harga, Halaman Booking, Promo, Ulasan, Pembayaran, Laporan, Pengaturan, Paket & Tagihan, Bantuan |
| Halaman pelanggan (`/{nama-bisnis}` atau domain sendiri) | Pelanggan, tanpa akun | Pilih layanan → pilih jadwal → isi data dan bayar. Ubah jadwal atau ajukan pengembalian dana lewat tautan aman di email |
| Admin platform (`/admin`) | Tim BookQu | Ringkasan tenant dan langganan, pencairan saldo, pengembalian dana, kode trial, pendaftar early access dan jumlah kunjungan halaman publik, keamanan akun |
| Halaman publik (`/`, `/demo`, `/early-access`) | Calon pengguna | Penjelasan BookQu, demo yang bisa dicoba, harga paket, tanya jawab, pendaftaran early access |

Semua modul sudah dirilis (ADR-0024). Fitur yang bisa dipakai sebuah bisnis ditentukan oleh paketnya: Basic (gratis), Basic+, atau Premium. Isi tiap paket ada di [`docs/product/product.md`](docs/product/product.md) §7.

---

## 🛠️ Tech Stack

* **Backend**: [Laravel 13](https://laravel.com) (PHP 8.3+)
* **Database**: MariaDB 11.4 di produksi; MySQL 8.0+ atau MariaDB di lokal
* **Frontend**: [Tailwind CSS v4](https://tailwindcss.com), [Alpine.js 3.x](https://alpinejs.dev), Blade Templating
* **Asset Bundler**: [Vite 8](https://vitejs.dev)
* **Payment Gateway**: SingaPay (HTTP API) dan [Midtrans PHP SDK](https://github.com/Midtrans/midtrans-php) di balik `PaymentGatewayInterface` (ADR-0001)
* **Arsitektur Multi-Tenant**: Tenant Context Scoping & Dynamic Routing

---

## 💻 Panduan Instalasi Lokal (Local Setup Guide)

Ikuti langkah-langkah berikut untuk menjalankan project BookQu di komputer lokal Anda:

### 1. Prasyarat Sistem (Prerequisites)
Pastikan perangkat Anda telah terpasang:
* **PHP >= 8.3** dengan ekstensi aktif:
  - `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `gd` / `imagick`
* **Composer** (versi 2.x) 👉 [https://getcomposer.org](https://getcomposer.org)
* **Node.js** (versi 22, sama dengan CI) & **NPM** 👉 [https://nodejs.org](https://nodejs.org)
* **MySQL / MariaDB** (dapat menggunakan **Laragon**, **XAMPP**, atau MySQL Standalone)
* **Git** 👉 [https://git-scm.com](https://git-scm.com)

---

### 2. Langkah-Langkah Instalasi

#### Langkah 1: Clone Repositori
Buka terminal / Git Bash / Command Prompt, lalu jalankan:
```bash
git clone https://github.com/BagusAth/bookqu.git
cd bookqu
```

#### Langkah 2: Install Dependensi PHP (Composer)
```bash
composer install
```

#### Langkah 3: Install Dependensi JavaScript (NPM)
```bash
npm install
```

#### Langkah 4: Konfigurasi File Environment (`.env`)
Salin file `.env.example` menjadi `.env`:
* **Di Windows (Command Prompt / PowerShell)**:
  ```cmd
  copy .env.example .env
  ```
* **Di macOS / Linux / Git Bash**:
  ```bash
  cp .env.example .env
  ```

Buka file `.env` yang baru dibuat dengan teks editor Anda, lalu sesuaikan koneksi database:
```dotenv
APP_NAME=BookQu
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bookqu
DB_USERNAME=root
DB_PASSWORD=
```
> **Catatan**: Pastikan Anda telah membuat database kosong bernama `bookqu` di MySQL/phpMyAdmin lokal Anda sebelum melanjutkan.

> **Penting — `APP_URL` harus sama persis dengan alamat yang Anda buka di browser.** Pakai `http://localhost:8000` untuk `php artisan serve`, atau `http://bookqu.test` untuk Laragon. Link akses pelanggan (halaman pembayaran, invoice, kelola booking) hanya berlaku di host `APP_URL`; kalau berbeda, halaman itu menjawab "Halaman tidak tersedia" dan redirect setelah bayar menuju alamat yang salah.

#### Langkah 5: Generate Application Key
```bash
php artisan key:generate
```

#### Langkah 6: Hubungkan Penyimpanan Media Publik (Storage Link)
Buat symlink dari folder storage ke direktori public agar gambar layanan dan logo dapat diakses oleh browser:
```bash
php artisan storage:link
```

#### Langkah 7: Jalankan Migrasi & Seeder Database
Eksekusi migrasi tabel dan isi data awal (akun demo, tenant, layanan, paket langganan, dan slot jadwal):
```bash
php artisan migrate:fresh --seed
```
*(Opsional)* Jika Anda ingin menyertakan sampel data lengkap untuk studio kreatif (Brama Studio Creative):
```bash
php artisan db:seed --class=BramaStudioSeeder
```

*(Opsional)* Contoh bisnis lain (sewa lapangan, barbershop, kelas yoga) beserta isi semua halaman admin. Hanya menambah data dan aman dijalankan pada database yang sudah terisi:
```bash
php artisan db:seed --class=DemoAdminSeeder
```

#### Langkah 8: Konfigurasi Payment Gateway (Opsional / Sandbox)
Pilih driver dengan `PAYMENT_GATEWAY_DRIVER=singapay` (default) atau `midtrans`, lalu isi kredensial sandbox provider tersebut di `.env`. Daftar lengkap variabel ada di `docs/operations/operations.md` §2. Kredensial sandbox dibagikan di luar repo (pesan langsung atau password manager) dan tidak pernah di-commit.

Untuk SingaPay sandbox:
* Gunakan `SINGAPAY_BASE_URL=https://sandbox-payment-b2b.singapay.id` beserta kredensial dari dashboard **sandbox** (kredensial sandbox tidak berlaku di URL produksi).
* Daftarkan IP publik laptop Anda di dashboard SingaPay (Credential → IP Address Configuration). IP yang dilihat SingaPay bisa berbeda dari situs cek IP; pesan error SingaPay di `storage/logs/laravel.log` menyebutkan IP yang harus didaftarkan.
* SingaPay tidak bisa mengirim webhook ke laptop. Untuk menandai pembayaran uji sebagai lunas, jalankan `php artisan singapay:simulate-webhook <order_id>` (lihat `docs/operations/operations.md` §1).

#### Langkah 9: Email di Lokal
Email (konfirmasi, link akses pelanggan, notifikasi owner) dikirim lewat antrean. Dengan `MAIL_MAILER=log` isi email ditulis ke `storage/logs/laravel.log`. `composer run dev` sudah menjalankan antrean; kalau memakai Laragon tanpa perintah itu, jalankan `php artisan queue:work --stop-when-empty` untuk memproses email yang menunggu.

#### Setiap Kali Menarik Kode Terbaru
```bash
git pull
composer install
npm install
php artisan migrate
php artisan optimize:clear
npm run build
```

---

### 3. Menjalankan Aplikasi di Lokal

Cara tercepat — satu perintah untuk server, queue, log, dan Vite:
```bash
composer run dev
```

Atau jalankan dua perintah berikut di terminal terpisah:

**Terminal 1 — Server Laravel Backend:**
```bash
php artisan serve
```
Aplikasi backend akan berjalan pada: `http://localhost:8000` (atau `http://127.0.0.1:8000`).

> *Jika menggunakan **Laragon**, Anda dapat langsung mengaksesnya melalui domain otomatis:* `http://bookqu.test`.

**Terminal 2 — Vite Frontend Asset Server:**
```bash
npm run dev
```

---

## 🔑 Akun Demo Bawaan (Default Accounts)

Setelah menjalankan seeder, Anda dapat langsung masuk (*login*) menggunakan kredensial berikut:

| Role | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@bookqu.com` | `password` | Akses Dashboard Admin platform (`/admin`) |
| **Owner (Studio)** | `brama@bookqu.test` | `password` | Akses Dashboard Owner (`/owner`) Tenant Brama Studio Creative |
| **Owner (Lapangan)**| `badminton.owner@bookqu.test` | `password` | Akses Dashboard Owner (`/owner`) Tenant Sewa Lapangan Badminton |
| **Owner (Musik)** | `studio.owner@bookqu.test` | `password` | Akses Dashboard Owner (`/owner`) Tenant Studio Musik Harmoni |
| **Manajer (Studio)** | `manajer@bookqu.test` | `password` | Anggota tim Brama Studio Creative (dari `BramaStudioSeeder`) |
| **Kasir (Studio)** | `kasir@bookqu.test` | `password` | Anggota tim Brama Studio Creative (dari `BramaStudioSeeder`) |

Akun tambahan dari `DemoAdminSeeder` (password `password`):

| Bisnis | Email | Halaman pelanggan | Paket |
| :--- | :--- | :--- | :--- |
| Arena Juara Sport Center (sewa lapangan) | `lapangan@bookqu.test` | `/arena-juara` | Premium |
| Pangkas Rapi Barbershop (cukur, pilih barber) | `cukur@bookqu.test` | `/pangkas-rapi` | Premium |
| Selaras Yoga & Pilates (kelas, bayar per orang) | `yoga@bookqu.test` | `/selaras-yoga` | Basic+ |

### Contoh Halaman Etalase Publik Pelanggan:
* `http://localhost:8000/sewa-lapangan-badminton`
* `http://localhost:8000/studio-musik`
* `http://localhost:8000/brama-studio` (jika menjalankan `BramaStudioSeeder`)

---

## 📁 Struktur Folder

| Folder | Isi |
| :--- | :--- |
| `app/` | Kode aplikasi. `Http/Controllers` menerima permintaan, `Actions` mengerjakan proses, `Domain` berisi aturan bisnis, `Models` adalah tabel database |
| `resources/` | Tampilan (`views`), gaya (`css`), dan JavaScript (`js`) |
| `routes/` | Alamat semua halaman |
| `config/` | Pengaturan aplikasi, isi paket, dan menu owner |
| `database/` | Struktur database dan data contoh |
| `tests/` | Pengecekan otomatis |
| `scripts/` | Skrip server: backup harian, uji pemulihan, penyiapan staging |
| `docs/` | Dokumentasi, mulai dari [`docs/README.md`](docs/README.md) |
| `.github/` | Pengecekan dan deploy otomatis |
| `AGENTS.md`, `.ai/`, `.agents/`, `.claude/` | Aturan kerja untuk developer dan alat AI |

Fungsi tiap folder dan file untuk setiap fitur: [`docs/technical/peta-kode.md`](docs/technical/peta-kode.md).

---

## ⚡ Perintah Penting (Useful Commands)

```bash
# Membersihkan seluruh cache konfigurasi, view, dan route
php artisan optimize:clear

# Menjalankan build bundle CSS & JS untuk production
npm run build

# Menjalankan unit & functional tests
php artisan test
```

---

## 📚 Dokumentasi

Mulai dari [`docs/README.md`](docs/README.md): satu halaman yang menunjukkan file mana yang menjawab pertanyaan Anda. Aturan kerja ada di [`AGENTS.md`](AGENTS.md).

---

## 🤝 Kontribusi

Peran dan siapa memutuskan apa ada di [`AGENTS.md`](AGENTS.md) → "Roles"; proses lengkap di [`docs/operations/workflow.md`](docs/operations/workflow.md).

| Branch | Fungsi | Cara perubahan masuk |
| :--- | :--- | :--- |
| `main` | Produksi — setiap push langsung ter-deploy | Hanya PR rilis dari `integration` |
| `integration` | Pusat penggabungan hasil kerja semua developer | PR + 4 cek CI hijau; perubahan berisiko diaudit dan di-merge Tech Lead |
| `<nama>` atau `<nama>/<topik>` | Ruang kerja masing-masing developer | Push bebas oleh pemiliknya |

Aturan branch pribadi: tarik `integration` terbaru sebelum mulai tugas, ajukan satu tugas per PR, dan tarik `integration` lagi sebelum membuka PR. **Jangan push langsung ke `main` atau `integration`.**

Agent AI (Claude Code, Codex, Antigravity, Cursor) membaca `AGENTS.md` otomatis. Memori, skill, atau plugin pribadi di komputer masing-masing tidak menggantikan aturan repo; kalau bertentangan, aturan repo yang berlaku.

---

## 📄 Lisensi

Project ini dilisensikan di bawah MIT License.
