# CatStay — Laravel PHP Backend

Backend utama aplikasi CatStay Mobile, sebuah aplikasi penitipan kucing berbasis Android yang memudahkan pengguna dalam melakukan pemesanan kamar, pembayaran, serta pemantauan kondisi kucing selama masa penitipan.

## Technology Stack

- Laravel 12
- PHP 8.4
- MariaDB
- Laravel Sanctum
- REST API
- Docker & Docker Compose
- PHPUnit
- SQLite In-Memory Testing
- Navicat

## Main Features

### Authentication
- Registrasi pengguna
- Login dan logout
- Pengelolaan profil pengguna
- Perubahan kata sandi
- Bearer token authentication

### Room & Additional Services
- Daftar kamar penitipan
- Detail kamar dan fasilitas
- Daftar layanan tambahan
- Pengelolaan harga dan kapasitas kamar

### Cat Management
- Penambahan data kucing
- Perubahan data kucing
- Penghapusan data kucing
- Upload foto kucing

### Booking Management
- Pemesanan kamar penitipan
- Pemeriksaan ketersediaan kamar
- Perhitungan estimasi biaya
- Riwayat pemesanan
- Pembatalan pemesanan

### Payment Management
- Transfer bank
- E-wallet
- Pembayaran tunai
- Upload bukti pembayaran
- Verifikasi pembayaran oleh admin dan staff
- Pengajuan ulang pembayaran yang ditolak

### Daily Reports
- Laporan kesehatan kucing
- Laporan makanan dan minuman
- Laporan aktivitas dan kebersihan
- Catatan kondisi kucing
- Upload foto laporan harian

### Notifications
- Notifikasi pemesanan
- Notifikasi pembayaran
- Notifikasi laporan harian
- Status notifikasi dibaca dan belum dibaca

### Role-Based Access Control

Sistem memiliki tiga jenis pengguna:

- Customer: mengelola data kucing, pemesanan, pembayaran, dan melihat laporan harian.
- Staff: memverifikasi pembayaran, mengelola check-in dan check-out, serta membuat laporan harian.
- Admin: mengelola kamar, layanan tambahan, pengguna, staff, dan dashboard administrasi.

## Database

Database utama menggunakan MariaDB dengan tabel:

- users
- cats
- rooms
- additional_services
- bookings
- booking_services
- payments
- daily_reports
- notifications
- personal_access_tokens

## Running the Backend

Jalankan perintah berikut dari folder utama CatStay setelah konfigurasi environment disiapkan:

```bash
docker compose up -d --build
```

Periksa status container:

```bash
docker compose ps
```

Jalankan database migration:

```bash
docker compose exec laravel php artisan migrate
```

Untuk inisialisasi katalog pada database baru:

```bash
docker compose exec laravel php artisan db:seed
```

## API Access

Base URL:

```text
http://localhost:8000/api
```

Daftar endpoint API:

```bash
docker compose exec laravel php artisan route:list --path=api
```

## Automated Testing

Pengujian menggunakan SQLite in-memory agar tidak mengganggu database utama MariaDB.

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= laravel php artisan test
```

| Test Suite | Passed |
|---|---:|
| Authentication API | 8 |
| Catalog API | 8 |
| Cat API | 12 |
| Booking API | 20 |
| Payment API | 25 |
| Daily Report API | 20 |
| Notification API | 15 |
| Upload API | 25 |
| Role Access API | 30 |
| Default Tests | 2 |
| **Total** | **165** |

## Security

- Password hashing
- Token-based authentication
- Role-based authorization
- Request validation
- Private file storage
- File type and size validation
- Database transaction management
- Environment variable protection

## Development Status

Backend Laravel PHP telah melewati 165 pengujian otomatis. Koneksi MariaDB dan endpoint katalog juga telah diuji.

Tahap pengembangan berikutnya mencakup integrasi Rust, Go, FastAPI, Swagger, dan aplikasi Flutter.

## Developer

**Salu Rahmawati**

NIM: 20240801001

Universitas Esa Unggul

Project Pemrograman Mobile — CatStay Mobile
