# SiSDM Backend — Laravel REST API

**SiSDM** (Sistem Informasi SDM) — Backend REST API untuk pengajuan Kenaikan Gaji Berkala (KGB) BNNP Kalimantan Selatan.

---

## Versi Teknologi

| Komponen | Versi |
|---|---|
| PHP | 8.3.x (minimal 8.2) |
| Laravel Framework | 12.x |
| Laravel Sanctum | 4.x |
| MySQL | 8.4.x (InnoDB, utf8mb4) |
| Composer | 2.x |

---

## Prasyarat

1. **PHP 8.3+** dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `curl`
2. **Composer 2.x**
3. **MySQL 8.4** — diakses di `127.0.0.1:3306`
4. **Laragon** (di Windows): proyek ini **tidak** diletakkan di folder `www` Laragon dan dijalankan lewat `php artisan serve`. Jangan membuat virtual host atau mengubah konfigurasi Laragon/MySQL/PHP.

> **Catatan Laragon:** Pastikan MySQL Laragon sudah berjalan sebelum menjalankan perintah artisan apa pun.

---

## Setup dari Nol

### 1. Salin file environment

```bash
copy .env.example .env
```

Buka `.env` dan isi nilai berikut sesuai kondisi lokal:

```dotenv
DB_PASSWORD=          # isi password MySQL root (bisa kosong jika tanpa password)
SEED_DEV_PASSWORD=    # isi password yang akan dipakai akun sintetis seeder
```

> `.env` **tidak di-commit**. Jangan pernah menulis password di `.env.example` atau di kode sumber.

### 2. Install dependensi Composer

```bash
composer install
```

### 3. Generate application key

```bash
php artisan key:generate
```

### 4. Buat database MySQL

Pastikan database `sisdm_dev` belum ada, lalu buat:

```sql
CREATE DATABASE sisdm_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Atau lewat MySQL CLI:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sisdm_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Jalankan migration

```bash
php artisan migrate
```

Perintah ini akan membuat 19 tabel bisnis SiSDM + tabel teknis Sanctum (`personal_access_tokens`) + `migrations`. Jangan menjalankan `docs/SiSDM_1.1.sql` ke database yang sama; SQL tersebut hanya untuk database referensi `sisdm_dev_v13`.

### 6. Jalankan seeder

```bash
php artisan db:seed
```

Seeder bersifat **idempotent** — aman dijalankan ulang tanpa menghasilkan duplikat data. Data yang di-seed:

| Data | Keterangan |
|---|---|
| 3 Role | `ADMN` Admin Kepegawaian, `PGWI` Pegawai, `VRFK` Verifikator |
| Master Kepegawaian | 3 Unit Kerja, 3 Jabatan, 3 Pangkat Golongan (sintetis) |
| 1 Jenis Layanan | `KGB` Kenaikan Gaji Berkala, status `aktif` |
| 4 Persyaratan Master | SKP, Surat KGB terakhir, Dokumen Pangkat, Surat Usulan Kasatker — semua WAJIB |
| 1 Tahapan Approval | Verifikasi Berkas KGB (role VRFK) |
| 1 Periode Pengajuan | Periode KGB Tahun 2026, status `DIBUKA` |
| 3 Akun Sintetis | 1 Admin, 1 Pegawai, 1 Verifikator; `USERNAME = NIP 18 digit`; password = `SEED_DEV_PASSWORD` (di-hash) |

### 7. Verifikasi (opsional)

```bash
php scripts/verify_tahap1.php
```

Skrip ini menguji Hash::check, ketiadaan PASSWORD di response, 3 relasi model, dan konfigurasi DetailKgb.

---

## Menjalankan Server

```bash
php artisan serve
```

Server berjalan di `http://localhost:8000`. Endpoint CSRF untuk mode SPA Sanctum tersedia di:

```
GET http://localhost:8000/sanctum/csrf-cookie
```

---

## Konfigurasi Penting

### Database (`.env`)

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sisdm_dev
DB_USERNAME=root
DB_PASSWORD=
```

### Sanctum SPA / CORS

Domain frontend yang diizinkan dikonfigurasi di `.env`:

```dotenv
SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:8000,127.0.0.1:5173,127.0.0.1:8000
```

Konfigurasi CORS ada di `config/cors.php` (`supports_credentials = true`).

### Session, Cache, Queue

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Mode `sync` dan `file` dipilih untuk meminimalkan tabel teknis framework yang tidak diperlukan di tahap awal.

### Timezone

```dotenv
APP_TIMEZONE=Asia/Makassar
APP_LOCALE=id
```

---

## Struktur Tabel

19 tabel bisnis (semua `InnoDB`, `utf8mb4`):

| Kelompok | Tabel |
|---|---|
| Akses & Pegawai | `USERS`, `ROLES`, `PEGAWAI`, `UNIT_KERJA`, `JABATAN`, `PANGKAT_GOLONGAN` |
| Riwayat Pendukung | `RIWAYAT_JABATAN`, `RIWAYAT_PANGKAT` |
| Konfigurasi Layanan | `JENIS_LAYANAN`, `PERIODE_PENGAJUAN`, `PERSYARATAN_MASTER`, `TAHAPAN_APPROVAL` |
| Transaksi Pengajuan | `PENGAJUAN`, `DETAIL_KGB`, `PERSYARATAN_PENGAJUAN`, `DETAIL_BERKAS` |
| Jejak & Komunikasi | `APPROVAL_LOG`, `LOG_AKTIVITAS`, `NOTIFIKASI` |

Tabel teknis framework (terpisah dari 19 tabel bisnis): `migrations`, `personal_access_tokens`.

---

## Referensi

- PRD SiSDM v1.3: `docs/PRD.md`
- Skema baseline: `docs/SiSDM_1.1.sql`
- Laporan validasi database: `docs/hasil-validasi-tahap0.md`
- Database referensi (jangan diubah): `sisdm_dev_v13`
- Database aktif aplikasi: `sisdm_dev`
