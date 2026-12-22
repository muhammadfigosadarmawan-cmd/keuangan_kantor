# Panduan Deploy (Cloud Database + Hosting HTTPS)

Panduan ini memakai **Railway** (database MySQL dan aplikasi sekaligus). Tampilan dashboard Railway bisa berubah, jadi ikuti nama menunya secara garis besar.

## 1. Siapkan repository
1. Pastikan `.env` dan `*.sql` tidak ikut (sudah ada di `.gitignore`).
2. Push ke GitHub (branch `main`).

## 2. Buat project di Railway
1. Login di railway.app dengan akun GitHub, lalu **New Project → Deploy from GitHub repo**.
2. Di project yang sama, klik **+ New → Database → MySQL**.

## 3. Isi Environment Variables (menu Variables pada service aplikasi)
```
APP_NAME="Griya Daksinapati Asri"
APP_ENV=production
APP_DEBUG=false
APP_KEY=            # hasil: php artisan key:generate --show
APP_URL=https://<domain-railway-kamu>
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
SESSION_DRIVER=database
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_NOTIFY_TO=...
```
`APP_DEBUG` wajib `false` di production.

## 4. Migrasi dan seeder
Buka shell/command service aplikasi lalu jalankan:
```
php artisan migrate --force --seed
```

## 5. Domain HTTPS
Settings → Networking → **Generate Domain**. Salin URL-nya ke `APP_URL`, README, dan spreadsheet kelas.

## 6. Cek sebelum presentasi
- Buka URL dari HP (bukan dari jaringan kampus).
- Tambah satu transaksi, lalu cek datanya ada di database cloud.
- Buka `https://<url>/.env`. Hasilnya harus 403 atau 404.
- Ganti password akun admin demo.
