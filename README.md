# CatStay — Proyek Pemrograman Mobile

**Aplikasi penitipan kucing berbasis Android**

CatStay membantu pemilik kucing memesan kamar penitipan, menyimpan profil kucing, melakukan pembayaran, dan memantau kondisi kucing selama penitipan. Admin dan petugas mengelola operasional melalui panel web.

## Identitas Mahasiswa

| Keterangan | Data |
|---|---|
| Nama | Salu Rahmawati |
| NIM | 20240801001 |
| Program Studi | Teknik Informatika |
| Universitas | Universitas Esa Unggul |
| Mata Kuliah | Pemrograman Mobile |

Proyek ini dikembangkan dari tahap wireframe, mockup, dan prototype UTS Pemrograman Mobile ke aplikasi yang terintegrasi dengan database dan backend.

## Fitur

**Pelanggan — Android**
- Registrasi, login, logout, pengelolaan profil dan foto profil.
- Daftar kamar, detail kamar, layanan tambahan.
- Pengelolaan data kucing dan foto.
- Estimasi biaya, pemesanan, riwayat dan pembatalan sesuai ketentuan.
- Pembayaran tunai, transfer bank dan e-wallet; unggah bukti pembayaran bila diperlukan.
- Laporan harian penitipan dan notifikasi.

**Admin dan petugas — Filament**
- Dashboard dan pengelolaan data kamar, layanan, pengguna, serta role sesuai hak akses.
- Pengelolaan pemesanan, pemeriksaan bukti pembayaran, check-in dan check-out.
- Pencatatan laporan harian dan foto kondisi kucing.
- Sinkronisasi data dengan aplikasi pelanggan melalui database bersama.

Pembayaran pada proyek ini menggunakan pencatatan dan verifikasi manual oleh petugas, bukan integrasi payment gateway pihak ketiga.

## Arsitektur

```mermaid
flowchart TD
    M["Flutter / GetX (Android)"] -->|"REST API + JWT"| F["FastAPI / SQLAlchemy"]
    W["Browser Admin & Staff"] -->|"Web session"| L["Laravel / Filament"]
    F --> D[("MariaDB")]
    L --> D
    A["Alembic"] --> D
    F --> S["Penyimpanan file private"]
    L --> S
```

FastAPI memproses API mobile secara langsung, termasuk validasi, perhitungan biaya, autentikasi JWT dan akses data; bukan sekadar gateway ke PHP. Laravel 12 dan Filament 4 tetap digunakan untuk panel admin/staff. Keduanya menggunakan MariaDB dan penyimpanan private yang sama. Alembic mengadopsi skema bisnis yang sudah ada dan menambahkan tabel sesi mobile. Rust dan Go tidak lagi digunakan pada arsitektur final.

| Lapisan | Teknologi |
|---|---|
| Mobile | Flutter, Dart, GetX |
| REST API | FastAPI, Pydantic |
| ORM / database | SQLAlchemy, PyMySQL, MariaDB 11.4 |
| Migrasi API | Alembic |
| Autentikasi mobile | JWT (HS256), bcrypt, sesi yang dapat dicabut |
| Admin | Laravel 12, Filament 4, PHP 8.4 |
| Infrastruktur | Docker dan Docker Compose |
| Dokumentasi API | Swagger UI (OpenAPI) |
| Testing | Pytest, PHPUnit, Flutter Test |

## Struktur Project

```text
CatStay/
├── README.md
├── .gitignore
└── catstay_mobile/
    ├── android/
    ├── assets/
    ├── backend/
    │   ├── fastapi/
    │   │   ├── app/
    │   │   ├── alembic/
    │   │   ├── tests/
    │   │   ├── alembic.ini
    │   │   ├── Dockerfile
    │   │   └── requirements.txt
    │   └── laravel/
    │       ├── app/
    │       ├── database/
    │       ├── routes/
    │       ├── storage/
    │       ├── tests/
    │       └── Dockerfile
    ├── lib/
    ├── test/
    ├── .env.example
    ├── docker-compose.yml
    ├── pubspec.yaml
    └── pubspec.lock
```

## Instalasi Lokal (Windows PowerShell)

### Persyaratan

- Git, Docker Desktop dengan Docker Compose.
- Flutter SDK sesuai batas versi pada `pubspec.yaml`, Android Studio, Android SDK dan emulator atau HP Android.
- Koneksi internet untuk mengunduh image dan dependensi saat pertama kali.
- Port 8000, 8003 dan 3308 tersedia.

### 1. Clone dan siapkan konfigurasi

```powershell
git clone https://github.com/salurahmawati-star/CatStay.git
cd CatStay
cd catstay_mobile
Copy-Item .env.example .env
Copy-Item .\backend\laravel\.env.example .\backend\laravel\.env
```

Jika kode migrasi belum digabung ke branch utama, pilih branch `migration-fastapi` **sebelum** masuk ke folder `catstay_mobile`. Jangan menimpa `.env` yang sudah digunakan.

Edit `catstay_mobile/.env`: pilih password database yang kuat dan berbeda serta buat `JWT_SECRET` acak minimal 32 karakter (disarankan 64 karakter heksadesimal). Generator lokal opsional:

```powershell
[guid]::NewGuid().ToString('N') + [guid]::NewGuid().ToString('N')
```

Simpan hasilnya secara privat pada `JWT_SECRET`. Jangan masukkan password, secret, maupun data akun nyata ke repositori. Edit juga `backend/laravel/.env` agar `APP_URL=http://localhost:8000` dan, jika diinginkan, `APP_NAME=CatStay`. Pengaturan database Laravel di Docker berasal dari Compose.

### 2. Persiapkan database

Compose menggunakan volume eksternal bernama `catstay_catstay_db_data` untuk mempertahankan data pada restrukturisasi project.

Untuk **instalasi baru dengan database kosong**, buat volume apabila belum tersedia:

```powershell
docker volume create catstay_catstay_db_data
docker compose build laravel fastapi
docker compose up -d mariadb
docker compose ps
```

Untuk database lama, pastikan volume dan kredensial yang dipakai memang milik CatStay. Buat backup database terlebih dahulu. **Jangan** jalankan `docker compose down -v`, `migrate:fresh`, atau `db:wipe`.

### 3. Instal Laravel dan migrasi

Jika `vendor` belum tersedia, instal dependensi. Buat APP_KEY hanya pada instalasi baru.

```powershell
docker compose run --rm --no-deps laravel composer install --no-interaction
docker compose run --rm --no-deps laravel php artisan key:generate
```

Khusus instalasi baru, jalankan migrasi awal Laravel dan seed katalog demo:

```powershell
docker compose run --rm --no-deps laravel php artisan migrate --seed
```

Untuk instalasi yang sudah memiliki skema dan isi database, jangan menjalankan seed tersebut kembali tanpa memeriksa datanya. Alembic memvalidasi skema awal dan membuat sesi JWT:

```powershell
docker compose run --rm --no-deps fastapi alembic upgrade head
docker compose run --rm --no-deps fastapi alembic current
docker compose up -d laravel fastapi
docker compose ps
```

Revisi Alembic terakhir: `20261231_02 (head)`.

Pada database kosong, tambahkan nilai pribadi `CATSTAY_ADMIN_NAME`, `CATSTAY_ADMIN_EMAIL` dan `CATSTAY_ADMIN_PASSWORD` di `backend/laravel/.env` (password kuat minimal 12 karakter), lalu jalankan:

```powershell
docker compose exec laravel php artisan db:seed --class=AdminSeeder
```

Jangan membagikan file .env ke GitHub. Akun pelanggan dapat dibuat dari aplikasi.

### 4. Akses backend

| Layanan | Alamat default |
|---|---|
| FastAPI health | http://localhost:8003/health |
| Swagger UI | http://localhost:8003/docs |
| Laravel Filament | http://localhost:8000/admin |
| MariaDB | 127.0.0.1:3308 |

```powershell
Invoke-RestMethod http://localhost:8003/health/services
Invoke-RestMethod http://localhost:8003/api/rooms
```

### 5. Jalankan aplikasi Flutter

```powershell
flutter pub get
flutter devices
flutter run -d emulator-5554
```

Sesuaikan ID emulator dengan hasil `flutter devices`. Default API untuk Android emulator adalah `http://10.0.2.2:8003/api` (FastAPI harus bind ke 127.0.0.1 pada host).

## Build APK untuk Demo di HP Fisik

HP dan laptop harus menggunakan jaringan lokal tepercaya yang sama. Tentukan alamat IPv4 Wi-Fi laptop, lalu ubah `API_BIND_HOST` di `catstay_mobile/.env` dari `127.0.0.1` menjadi IP tersebut. Recreate FastAPI:

```powershell
docker compose up -d --no-deps --force-recreate fastapi
```

Buka `http://IP_LAPTOP:8003/health` dari HP. Jika terjangkau, ganti placeholder `IP_LAPTOP` pada perintah:

```powershell
flutter build apk --release --dart-define=API_BASE_URL=http://IP_LAPTOP:8003/api --dart-define=API_HEALTH_URL=http://IP_LAPTOP:8003/health
```

APK terletak di `catstay_mobile/build/app/outputs/flutter-apk/app-release.apk`. Salin ke HP dan instal sesuai pengaturan Android. Jika IP laptop berubah, alamat API perlu disesuaikan dan APK dibangun ulang. Ketika kembali menggunakan emulator, atur `API_BIND_HOST=127.0.0.1` dan recreate FastAPI.

APK demo menggunakan backend lokal/HTTP. Untuk distribusi publik diperlukan server dengan HTTPS, pengaturan jaringan, signing release yang sesuai, dan audit keamanan tambahan. MariaDB dan panel Filament tidak dipublikasikan ke jaringan luar.

## Hasil Pengujian

Hasil pengujian yang dilakukan pada 31 Desember 2026:

| Komponen | Pengujian lulus | Gagal |
|---|---:|---:|
| FastAPI (Pytest) | 19 | 0 |
| Laravel (PHPUnit) | 165 | 0 |
| Flutter (Widget Test) | 3 | 0 |
| **Total** | **187** | **0** |

Laravel juga mencatat **410 assertions**, dan `flutter analyze` menghasilkan **No issues found**. FastAPI lulus dengan satu warning deprecation TestClient, bukan kegagalan test.

Pengujian manual berhasil mencakup autentikasi mobile, sinkronisasi perubahan kamar dari Filament, pembuatan kucing dan pemesanan, verifikasi pembayaran tunai, check-in, laporan harian, notifikasi, check-out, serta fitur profil dan logout. Database lama dipulihkan dari backup setelah konfigurasi uji Laravel awal keliru menggunakan database utama. Setelah pengaman SQLite ditambahkan dan pengujian Laravel dijalankan dalam container tanpa jaringan, semua 165 tes lulus dan jumlah data utama tetap sama.

### Menjalankan ulang pengujian dengan aman

Pastikan berada di `catstay_mobile`. Jalankan FastAPI tests yang menggunakan SQLite sementara:

```powershell
docker compose exec fastapi python -m pytest -q
```

Laravel harus diuji dalam container terisolasi tanpa akses jaringan agar tidak menyentuh MariaDB utama. `tests/TestCase.php` juga memeriksa environment serta koneksi SQLite in-memory.

```powershell
$laravelPath = (Resolve-Path .\backend\laravel).Path
docker run --rm --network none --mount "type=bind,source=$laravelPath,target=/var/www/html" -w /var/www/html -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= catstay-laravel php artisan test
flutter analyze
flutter test
```

Jangan menjalankan `php artisan test` pada container aplikasi aktif yang terhubung ke MariaDB.

## Menghentikan layanan

```powershell
docker compose down
```

Volume database tetap tersedia. Jangan menambahkan `-v` ketika ingin mempertahankan data.

## Catatan

Project ini dibuat sebagai proyek akademik dan demo lokal. Instruksi instalasi kosong di atas disusun berdasarkan konfigurasi final; pengujian utama dilakukan pada migrasi database yang sudah ada. File .env, vendor, folder build Flutter, backup SQL, token dan file pelanggan private tidak disimpan pada GitHub.
