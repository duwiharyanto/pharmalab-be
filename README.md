# Pharma Lab Backend

Backend API untuk sistem manajemen laboratorium Pharma Lab. Aplikasi ini menangani autentikasi pengguna, penelitian, penggunaan laboratorium dan instrumen, pengujian, pembayaran, pengembalian deposit, surat/invoice, serta pengelolaan master data.

## Teknologi

- PHP 8+
- Laravel Lumen 9
- MySQL
- Google OAuth / Google Sign-In
- Laravel Mail
- Composer
- PHPUnit

## Fitur Utama

- Autentikasi dan otorisasi pengguna melalui Google OAuth.
- Pengelolaan data mahasiswa, dosen, institusi, organisasi, dan laboratorium.
- Pengajuan serta verifikasi penelitian.
- Pencatatan penggunaan item, alat, instrumen, dan periode laboratorium.
- Pengelolaan pengembalian alat dan pengembalian deposit.
- Pembuatan, pembatalan, verifikasi, dan pencetakan invoice.
- Pengelolaan pembagian periode dan rekap penggunaan.
- Pengelolaan pengujian sampel beserta parameter dan hasil analisis.
- Survei dan submission laboratorium bebas.
- Pengiriman email verifikasi serta invoice.

## Persyaratan

- PHP 8.0 atau lebih baru
- Composer
- MySQL
- Ekstensi PHP yang dibutuhkan oleh Lumen dan Composer
- Akun Google OAuth untuk autentikasi
- Server SMTP untuk pengiriman email

## Instalasi

1. Masuk ke direktori backend:

   ```bash
   cd /path/to/pharma-lab/be
   ```

2. Instal dependency:

   ```bash
   composer install
   ```

3. Buat file environment:

   ```bash
   cp .env.example .env
   ```

4. Atur koneksi database dan integrasi Google/email pada file `.env`.

5. Pastikan direktori berikut dapat ditulis oleh web server:

   ```text
   storage/
   bootstrap/cache/
   ```

6. Jalankan aplikasi:

   ```bash
   php -S localhost:8000 -t public/
   ```

API tersedia melalui `http://localhost:8000`.

## Konfigurasi Environment

Contoh variabel penting:

```dotenv
APP_NAME="Pharma Lab"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pharma_lab
DB_USERNAME=root
DB_PASSWORD=

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URL=

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="Pharma Lab"
```

Jangan commit credential nyata pada file `.env`.

## Autentikasi

Sebagian besar endpoint berada di bawah middleware `auth`. Klien harus mengirim token Google pada header berikut:

```http
Authorization: Bearer <google_access_token>
```

Middleware memvalidasi token dengan Google UserInfo API dan mengizinkan request jika token valid.

## CORS

Aplikasi menggunakan `CORSMiddleware` untuk menangani preflight request dan menambahkan header CORS pada response.

## Struktur Proyek

```text
app/
  Console/             Perintah Artisan dan scheduler
  Events/              Event aplikasi
  Exceptions/          Penanganan exception
  Http/Controllers/    Endpoint API
  Http/Middleware/     Autentikasi dan CORS
  Jobs/                Job antrean
  Listeners/           Listener event
  Mail/                Kelas email
  Models/              Model Eloquent dan view database
  Providers/           Service provider aplikasi
config/                Konfigurasi mail dan layanan OAuth
database/
  factories/           Factory data pengujian
  migrations/          Migrasi database
  seeders/             Seeder data awal
public/                Document root dan aset publik
resources/views/       Template email dan view
routes/web.php         Pendaftaran route API
tests/                 Pengujian PHPUnit
```

## Route Utama

Beberapa kelompok endpoint utama:

| Prefix | Keterangan |
| --- | --- |
| `/auth` | Login Google dan callback autentikasi |
| `/user` | Pengelolaan dan informasi pengguna |
| `/research` | Pengajuan dan alur penelitian |
| `/research-usage` | Penggunaan, verifikasi, dan riwayat penggunaan |
| `/research-payment` | Tagihan, invoice, pembayaran, dan verifikasi |
| `/research-recap` | Rekap penelitian, item, dan instrumen |
| `/return-deposit` | Pengembalian deposit |
| `/laboratory` | Master dan pengelolaan laboratorium |
| `/instrument` | Master dan pengelolaan instrumen |
| `/item` dan `/tool` | Master item dan alat |
| `/submission-lab-free` | Submission laboratorium bebas |
| `/survey` | Pertanyaan dan pengisian survei |

Daftar route lengkap tersedia di [routes/web.php](routes/web.php).

## Menjalankan Pengujian

```bash
./vendor/bin/phpunit
```

## Mode Pengembangan

- Aktifkan `APP_DEBUG=true` hanya untuk development.
- Gunakan timezone aplikasi `Asia/Jakarta`.
- Jalankan database migration dan seeder yang tersedia sebelum integrasi penuh.
- Periksa konfigurasi Google OAuth dan callback URL sebelum menguji login.

## Lisensi

Proyek menggunakan Laravel Lumen yang didistribusikan di bawah lisensi MIT. Lisensi aplikasi dapat disesuaikan oleh pemilik repository.
