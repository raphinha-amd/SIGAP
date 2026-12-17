# SIGAP – Sistem Informasi Gerak Aspirasi dan Pelaporan Masyarakat

SIGAP (Sistem Informasi Gerak Aspirasi dan Pelaporan Masyarakat) merupakan aplikasi berbasis web yang dikembangkan untuk mempermudah masyarakat dalam menyampaikan laporan dan aspirasi kepada pemerintah desa, serta membantu petugas desa dalam mengelola dan menindaklanjuti laporan yang masuk.

## 🚀 Teknologi yang Digunakan

- **Laravel** – Backend Framework
- **Filament 5** – Admin Panel Framework
- **PHP 8.4.1+** – Bahasa Pemrograman
- **MySQL** – Database Management System
- **Livewire** – Dynamic UI Components
- **Tailwind CSS** – Styling Framework
- **Vite** – Frontend Build Tool
- **Maatwebsite Excel** – Export dan Import Data
- node js terbaru (wajib npm install dan npm run build agar tidak lemot)

## ✨ Fitur Aplikasi

SIGAP memiliki tiga hak akses utama dengan fungsi yang berbeda:

### 1. Admin

- Mengelola data pengguna.
- Menambahkan akun pengguna.
- Mengatur akun berdasarkan hak akses.

### 2. Petugas Desa

- Mengelola kategori laporan.
- Melihat dan memeriksa laporan masyarakat.
- Melakukan verifikasi laporan.
- Mengubah status laporan.
- Memberikan tindak lanjut terhadap laporan.
- Memantau perkembangan laporan masyarakat.
- Mengelola aspirasi masyarakat.

### 3. Masyarakat

- Melakukan registrasi dan login.
- Membuat laporan masyarakat.
- Mengunggah foto pendukung laporan.
- Memantau status laporan.
- Melihat tindak lanjut laporan.
- Menyampaikan aspirasi.
- Mengelola profil pengguna.

## 📋 Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

- PHP 8.4.1 atau lebih baru.
- Composer.
- MySQL atau MariaDB.
- Node.js dan NPM.
- Git.

## 📥 Instalasi Project

Ikuti langkah-langkah berikut untuk menjalankan SIGAP di lingkungan lokal.

### 1. Clone Repository

```bash
git clone https://github.com/raphinha-amd/SIGAP.git
```

Masuk ke direktori project:

```bash
cd SIGAP
```

### 2. Install Dependency

Install dependency Laravel menggunakan Composer:

```bash
composer install
```

Install dependency frontend:

```bash
npm install
```

### 3. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

### 4. Generate Application Key

Jalankan perintah:

```bash
php artisan key:generate
```

### 5. Konfigurasi Database

Buat database baru dengan nama `sigap` melalui MySQL atau phpMyAdmin.

Kemudian buka file `.env` dan sesuaikan konfigurasi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigap
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password dengan konfigurasi MySQL masing-masing.

### 6. Jalankan Migration

Jalankan perintah berikut untuk membuat tabel database:

```bash
php artisan migrate
```

Jika tersedia seeder untuk data awal, jalankan:

```bash
php artisan db:seed
```

### 7. Konfigurasi Storage

Jalankan perintah berikut agar file yang diunggah dapat diakses melalui public storage:

```bash
php artisan storage:link
```

### 8. Build Frontend

Jalankan perintah berikut:

```bash
npm run build
```

### 9. Jalankan Aplikasi

Jalankan server Laravel:

```bash
php artisan serve
```

Untuk menjalankan frontend dalam mode development, gunakan:

```bash
npm run dev
```

Akses aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

## 🔐 Hak Akses Panel

SIGAP menggunakan Filament dengan tiga panel berdasarkan hak akses pengguna.

| Role | URL Panel |
|---|---|
| Admin | `/admin` |
| Petugas Desa | `/petugas` |
| Masyarakat | `/masyarakat` |

Pengguna harus login menggunakan akun yang telah terdaftar dan memiliki hak akses sesuai panel masing-masing.

## 🛠️ Perintah Artisan

Beberapa perintah yang dapat digunakan selama pengembangan:

| Perintah | Keterangan |
|---|---|
| `php artisan serve` | Menjalankan server Laravel |
| `php artisan migrate` | Menjalankan migration |
| `php artisan db:seed` | Menjalankan seeder |
| `php artisan optimize:clear` | Membersihkan cache |
| `php artisan route:list` | Melihat daftar route |
| `php artisan storage:link` | Membuat symbolic link storage |
| `php artisan filament:upgrade` | Memperbarui aset Filament |

## ⚠️ Catatan

- Pastikan seluruh dependency sudah terinstal.
- Pastikan database sudah dibuat sebelum menjalankan migration.
- Jangan membagikan file `.env` ke publik.
- Gunakan akun dengan role yang sesuai untuk mengakses masing-masing panel.
- Pastikan folder storage memiliki izin akses yang sesuai.
- Jika terjadi masalah cache, jalankan `php artisan optimize:clear`.

## 👨‍💻 Developer

**Repository:** [raphinha-amd/SIGAP](https://github.com/raphinha-amd/SIGAP)

**Project:** Sistem Informasi Gerak Aspirasi dan Pelaporan Masyarakat (SIGAP)

**Framework:** Laravel & Filament

---

Developed with ❤️ using Laravel and Filament.

