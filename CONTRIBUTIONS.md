# Kontribusi Tim

Aplikasi **Keuangan Kantor — Griya Daksinapati Asri** (Pemrograman Web 2, TK-01, Studi Kasus B).
Dokumen ini merangkum kontribusi berdasarkan isi proyek dan riwayat Git yang tersedia dalam arsip ZIP.

> **Catatan verifikasi:** Arsip Git yang diberikan hanya mencatat 6 commit pada branch proyek atas nama Muhammad Figo Darmawan. Tidak ditemukan commit atas nama anggota lain pada branch yang disertakan. Angka 0 di bawah berarti *0 commit tercatat dalam arsip ini*, bukan bukti bahwa anggota tersebut tidak berkontribusi. Aktivitas PR dan review yang tidak tercantum dalam metadata lokal ditulis sebagai belum terverifikasi. Deskripsi area tanggung jawab anggota selain Figo mengacu pada komponen proyek yang tersedia, bukan atribusi kepengarangan kode.

## Ringkasan Peran

| Nama | NPM | Peran | Akun GitHub | Area tanggung jawab utama |
|---|---|---|---|---|
| Muhamad Dzaki Al Farizi | 24312200 | Project Manager / Tech Lead | @dzakialfarizi23 | Repository, koordinasi, review PR, dokumentasi, laporan |
| Muhammad Figo Darmawan | 24312202 | Frontend Developer | @muhammadfigosadarmawan-cmd | Antarmuka, Fetch API, UX, deployment, integrasi email |
| Alfa Mahmud Khair | 24312236 | Backend Developer | Belum dicantumkan | Model, controller, validasi FormRequest, autentikasi, tes fitur |
| Yoga Rifki Pratama | 24312233 | Database Engineer | @yogacodingstudent | Struktur database, migration, relasi, seeder, model data |
| Rizky Rasyid Pratama | 24312116 | API & Security Engineer | @rizkyrasyidpratama | REST API, Laravel Sanctum, token, role/hak akses, keamanan |

## Rincian Kontribusi per Anggota

### Muhamad Dzaki Al Farizi — Project Manager
- Tanggung jawab: mengelola repository dan papan tugas, mengoordinasikan pekerjaan tim, serta menyusun dokumentasi dan laporan.
- Kontribusi yang dapat diverifikasi dari arsip: repository memuat `README.md`, `DEPLOY.md`, dan `CONTRIBUTIONS.md`; tetapi penulis masing-masing dokumen dan aktivitas koordinasinya tidak dapat dipastikan dari riwayat Git yang tersedia.
- Jumlah commit: **0 tercatat** · PR dibuat: **belum terverifikasi** · PR di-review: **belum terverifikasi**.

### Muhammad Figo Darmawan — Frontend Developer
- Menyiapkan aplikasi awal dan fitur beranda.
- Mengembangkan registrasi serta CRUD transaksi tanpa reload.
- Memperbaiki HTTPS dan konfigurasi proxy untuk Railway.
- Menampilkan tombol Keluar pada layar HP.
- Menutup pendaftaran akun sesuai permintaan mitra.
- Mengirim email melalui API HTTPS Mailtrap dan membatasi waktu tunggu SMTP agar penyimpanan transaksi tidak menggantung.
- Jumlah commit: **6** · PR dibuat: **minimal 2 (PR #1 dan #2)** · PR di-review: **belum terverifikasi**.

### Alfa Mahmud Khair — Backend Developer
- Area tanggung jawab yang relevan dengan struktur proyek: model pengguna dan transaksi, controller, validasi input melalui FormRequest, autentikasi, serta pengujian fitur backend.
- Komponen terkait yang tersedia: `app/Models/`, `app/Http/Controllers/`, `app/Http/Requests/`, dan `tests/Feature/`.
- Jumlah commit: **0 tercatat** · PR dibuat: **belum terverifikasi** · PR di-review: **belum terverifikasi**.

### Yoga Rifki Pratama — Database Engineer
- Area tanggung jawab yang relevan dengan struktur proyek: perancangan dan pengelolaan skema database melalui migration, relasi antartabel, serta pengisian data awal melalui seeder.
- Skema transaksi mencakup jenis, jumlah, tanggal, bentuk/metode pembayaran, deskripsi, kategori, bukti, lingkup, relasi pengguna, dan soft delete.
- Tabel referensi `kategori_transaksi` dan `metode_pembayaran` digunakan untuk relasi kategori dan metode pembayaran.
- Seeder yang tersedia: `DatabaseSeeder.php` dan `LaporanDemoSeeder.php`.
- Model data yang tersedia mencakup `Transaksi`, `KategoriTransaksi`, `MetodePembayaran`, dan `User`.
- Jumlah commit: **0 tercatat** · PR dibuat: **belum terverifikasi** · PR di-review: **belum terverifikasi**.

### Rizky Rasyid Pratama — API & Security Engineer
- Area tanggung jawab yang relevan dengan struktur proyek: REST API, autentikasi token dengan Laravel Sanctum, pembatasan akses berdasarkan role, dan pengamanan operasi transaksi.
- Endpoint dan proses API tersedia pada `routes/api.php` dan `app/Http/Controllers/ApiController.php`.
- Pengujian autentikasi, hak akses, CRUD API, dan soft delete tersedia pada `tests/Feature/ApiRoleTest.php`.
- Berdasarkan informasi pada dokumen awal, meninjau dan menyetujui PR #6 terkait pembatasan CORS ke origin terdaftar dan pengujian pencegahan N+1.
- Jumlah commit: **0 tercatat** · PR dibuat: **belum terverifikasi** · PR di-review: **minimal 1 (PR #6, sesuai catatan awal)**.

## Pull Request Penting

| PR | Judul | Pembuat | Reviewer |
|---|---|---|---|
| #1 | Tambah beranda, registrasi, dan CRUD tanpa reload | Muhammad Figo Darmawan | Belum terverifikasi dari arsip |
| #2 | Tutup pendaftaran akun (satu pengguna sesuai permintaan mitra) | Muhammad Figo Darmawan | Belum terverifikasi dari arsip |
| #6 | Batasi CORS ke origin terdaftar dan jaga N+1 dengan tes | Muhammad Figo Darmawan | Rizky Rasyid Pratama (sesuai catatan awal) |
| #7 | Rilis dev ke main | Belum terverifikasi | Belum terverifikasi |

## Cara memperbarui jumlah commit

Jalankan di folder proyek:

```bash
git shortlog -sn --all --no-merges
```

Perintah tersebut menghitung seluruh ref yang tersedia, termasuk kemungkinan commit pada stash. Untuk menghitung hanya commit pada branch lokal proyek, gunakan:

```bash
git log --branches --no-merges --format='%an' | sort | uniq -c | sort -nr
```

Pastikan tiap anggota memakai nama dan email Git yang konsisten dengan identitas kontribusinya. Untuk jumlah PR dibuat dan di-review, periksa tab **Pull requests** di GitHub karena data tersebut tidak seluruhnya tersimpan dalam arsip ZIP.
