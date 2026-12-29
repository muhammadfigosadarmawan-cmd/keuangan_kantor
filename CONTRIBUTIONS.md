# Kontribusi Tim

Aplikasi **Keuangan Kantor — Griya Daksinapati Asri** (Pemrograman Web 2, TK-01, Studi Kasus B).
Dokumen ini mencatat peran dan kontribusi tiap anggota. Kolom jumlah commit dan PR diisi dari
riwayat Git (lihat "Cara memperbarui" di bagian bawah), bukan dari perkiraan.

## Ringkasan Peran

| Nama | NPM | Peran | Akun GitHub | Area tanggung jawab utama |
|---|---|---|---|---|
| Muhamad Dzaki Al Farizi | [ISI] | Project Manager / Tech Lead | @dzakialfarizi23 | Repository, review PR, dokumentasi, laporan |
| Muhammad Figo Darmawan | [ISI] | Frontend Developer | @muhammadfigosadarmawan-cmd | Antarmuka, Fetch API, UX, deployment |
| Alfa Mahmud Khair | [ISI] | Backend Developer | @[ISI] | Model, controller, validasi, tes |
| Yoga Rifki Pratama | [ISI] | Database Engineer | @[ISI] | ERD, migrasi, seeder, optimasi query |
| Rizky Rasyid Pratama | [ISI] | API & Security Engineer | @rizkyrasyidpratama | REST API, token, keamanan, review PR |

## Rincian Kontribusi per Anggota

### Muhamad Dzaki Al Farizi — Project Manager
- Tanggung jawab: [ISI, mis. mengelola repository dan papan tugas, menyusun laporan]
- Kontribusi (isi sesuai commit dan PR): [ISI]
- Jumlah commit: [ISI] · PR dibuat: [ISI] · PR di-review: [ISI]

### Muhammad Figo Darmawan — Frontend Developer
- Menyiapkan dan mengatur deployment website live di Railway (HTTPS, database MySQL cloud).
- Menutup pendaftaran akun sesuai permintaan mitra (PR #2).
- Memperbaiki penyimpanan transaksi dan integrasi email lewat API HTTPS Mailtrap.
- Membatasi CORS dan menambah tes jumlah query untuk mencegah N+1 (PR #6).
- Jumlah commit: [ISI] · PR dibuat: [ISI] · PR di-review: [ISI]

### Alfa Mahmud Khair — Backend Developer
- Tanggung jawab: [ISI, mis. model, controller, validasi FormRequest, tes]
- Kontribusi (isi sesuai commit dan PR): [ISI]
- Jumlah commit: [ISI] · PR dibuat: [ISI] · PR di-review: [ISI]

### Yoga Rifki Pratama — Database Engineer
- Tanggung jawab: [ISI, mis. ERD 3NF, migrasi, seeder]
- Kontribusi (isi sesuai commit dan PR): [ISI]
- Jumlah commit: [ISI] · PR dibuat: [ISI] · PR di-review: [ISI]

### Rizky Rasyid Pratama — API & Security Engineer
- Meninjau dan menyetujui PR #6 (CORS terbatas dan tes N+1), lalu menggabungkannya ke `dev`.
- Kontribusi lain (isi sesuai commit dan PR): [ISI]
- Jumlah commit: [ISI] · PR dibuat: [ISI] · PR di-review: [ISI]

## Pull Request Penting

| PR | Judul | Pembuat | Reviewer |
|---|---|---|---|
| #1 | Tambah beranda, registrasi, dan CRUD tanpa reload | [ISI] | [ISI] |
| #2 | Tutup pendaftaran akun (satu pengguna sesuai permintaan mitra) | Muhammad Figo Darmawan | [ISI] |
| #6 | Batasi CORS ke origin terdaftar dan jaga N+1 dengan tes | Muhammad Figo Darmawan | Rizky Rasyid Pratama |
| #7 | Rilis dev ke main | [ISI] | [ISI] |

## Cara memperbarui jumlah commit

Jalankan di folder proyek, lalu salin angkanya ke tabel di atas:

```bash
git shortlog -sn --all --no-merges
```

Pastikan tiap anggota memakai nama dan email Git yang sama dengan akun GitHub-nya, supaya
commit tercatat sebagai satu orang.

