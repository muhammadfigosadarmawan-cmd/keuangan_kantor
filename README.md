# Keuangan Kantor
Aplikasi pencatatan pemasukan, pengeluaran, dan laporan keuangan kantor.

## Demo Live
https://keuangankantor-production.up.railway.app/

## Akun Demo
| Role | Email | Password | Akses |
|---|---|---|---|
| Admin | admin@demo.com | admin123456| Lihat dan ubah data |

## Tim Pengembang

| Nama | NPM | Peran Utama | Akun GitHub |
|------|-----|-------------|-------------|
| Muhamad Dzaki Al Farizi | 24312200 | Project Manager | [@dzakialfarizi23](https://github.com/dzakialfarizi23) |
| Muhammad Figo Darmawan | 24312202 | Frontend Developer | [@muhammadfigosadarmawan-cmd](https://github.com/muhammadfigosadarmawan-cmd) |
| Alfa Mahmud Khair | 24312236 | Backend Developer | [@alfamahmudkhair015-cyber](https://github.com/ISI) |
| Yoga Rifki Pratama | 24312233 | Database Engineer | [@yogacodingstudent](https://github.com/ISI) |
| Rizky Rasyid Pratama | 24312116 | API & Security Engineer | [@rizkyrasyidpratama](https://github.com/rizkyrasyidpratama) |

Rincian kontribusi tiap anggota ada di [CONTRIBUTIONS.md](CONTRIBUTIONS.md).

## Stack
Laravel 12 (PHP 8.2+), Blade, MySQL, Sanctum.

## Instalasi
1. `cp .env.example .env`, lalu isi koneksi database
2. `composer install`
3. `php artisan key:generate`
4. `php artisan migrate --seed`
5. `php artisan serve`

API: import `postman_collection.json`, jalankan Login, lalu isi variabel `token`.

## Screenshot
Simpan minimal 8 gambar di `docs/screenshots/` dan tautkan di sini.

## ERD
```mermaid
erDiagram
    users ||--o{ transaksi : mencatat
    kategori_transaksi ||--o{ transaksi : mengelompokkan
    metode_pembayaran ||--o{ transaksi : dipakai
    users { bigint id PK
        string name
        string email UK
        string role }
    transaksi { bigint id PK
        bigint user_id FK
        bigint kategori_id FK
        bigint metode_id FK
        string jenis
        bigint jumlah
        date tanggal
        datetime deleted_at }
    kategori_transaksi { bigint id PK
        string nama UK }
    metode_pembayaran { bigint id PK
        string nama UK }
```

## Fitur Fetch API dan API Eksternal
- **Cari Transaksi** (`/cari`): pencarian langsung memakai Fetch API, debounce 400 ms, AbortController, dan Tailwind CSS.
- **Email Mailtrap**: setiap transaksi baru mengirim email. Isi `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_NOTIFY_TO` di `.env` (lihat `.env.example`).
