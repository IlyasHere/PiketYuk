# Persiapan Vercel dan Neon

Panduan ini menyiapkan satu origin `piketyuk-hosting.vercel.app` untuk React dan Laravel. `Dockerfile.vercel` membangun React dan Laravel, lalu FrankenPHP dan Caddy melayani keduanya melalui Vercel Container Runtime. PostgreSQL Neon tetap menyimpan data aktif. Jangan mengunggah `.env`, JSON aktif, foto, atau kata sandi ke GitHub.

## Penyimpanan

`PIKET_STORAGE_DRIVER=json` mempertahankan empat file JSON untuk pengembangan lokal. `PIKET_STORAGE_DRIVER=pgsql` memakai empat dokumen JSONB pada `piket_documents`; bentuk `next_id`, `records`, metadata undangan, ID, dan timestamp tetap sama. Pembacaan beberapa dokumen memakai satu query sehingga mendapat satu snapshot PostgreSQL tanpa kunci baca; penulisan mengunci baris `piket_storage_lock` secara eksklusif dalam transaksi, lalu memvalidasi relasi dan aturan mingguan sebelum commit. Foto privat disimpan pada `piket_evidence.photo` (`BYTEA`, maksimum 2 MB), diakses melalui endpoint yang sama dan pemeriksaan sesi/kepemilikan yang ada. Pergantian atau penghapusan foto lama berlangsung dalam transaksi perubahan jadwal. Sesi, cache, rate limit, dan kunci session blocking memakai tabel PostgreSQL.

Neon menyediakan koneksi **pooled** untuk aplikasi serverless dan koneksi **direct** untuk administrasi skema. Pada project ini, direct connection sudah berhasil pada pengujian pengguna sebelumnya; pooler pernah menghasilkan SQLSTATE 25P02. Gunakan direct connection untuk Preview awal dengan beban kecil. Jangan beralih ke pooler sebelum penyebab dan kompatibilitasnya teruji. Pantau batas koneksi Neon. Penguncian di aplikasi berupa `SELECT ... FOR UPDATE` di dalam transaksi; jangan menggantinya dengan session-level advisory lock pada pooler.

## Menyiapkan Neon (hanya untuk database baru)

Jika database Neon project yang ada sudah berisi data, lewati seluruh langkah inisialisasi dan impor berikut. Pertahankan `APP_KEY` dan `DB_URL` lama melalui Vercel Environment Variables.

1. Buat proyek dan database Neon di region terdekat dengan region fungsi Vercel. Simpan connection string secara privat.
2. Gunakan koneksi **direct** pada komputer admin untuk menjalankan [init.sql](../backend/database/init.sql), misalnya `psql "$NEON_DIRECT_URL" -f backend/database/init.sql`. Skrip aman dijalankan ulang karena memakai `IF NOT EXISTS`, tetapi jangan menganggapnya sebagai migrasi perubahan skema berikutnya.
3. Pilih salah satu cara inisialisasi data:
   - **Kosong dengan akun dummy awal:** dari `backend/`, atur environment PostgreSQL dan jalankan `php artisan piketyuk:initialize-data` secara interaktif. Operator menetapkan kata sandi akun melalui prompt tersembunyi. Jalankan sebelum melayani request.
   - **Memindahkan data aktif:** cadangkan empat file JSON aktif dan foto privat. Dari `backend/`, jalankan `php artisan piketyuk:import-json --source=PATH_DATA --photo-root=PATH_PRIVATE`. `PATH_DATA` berisi `penghuni.json`, `tugas.json`, `users.json`, `jadwal.json`; `PATH_PRIVATE` berisi subdirektori `bukti-piket`. Perintah menolak database yang sudah berisi dokumen atau foto, memvalidasi relasi dan foto, dan membatalkan seluruh transaksi bila ada kegagalan. Gunakan `APP_KEY` yang sama dengan data sumber agar kode registrasi yang masih aktif tetap dapat diverifikasi.
4. Periksa jumlah record, akses bukti privat, dan hasil login sebelum mengarahkan pengguna ke Vercel. Jangan jalankan impor berulang pada database produksi.

## Variabel lingkungan Vercel

Setel pada Project Settings → Environment Variables untuk Preview atau Production sesuai kebutuhan. Jangan memberi awalan `VITE_` pada rahasia backend.

| Variabel | Nilai |
| --- | --- |
| `APP_NAME` | `PiketYuk` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Kunci Laravel `base64:...` yang tetap sama antar deployment; gunakan kunci lama jika mengimpor data aktif |
| `APP_URL` | `https://piketyuk-hosting.vercel.app` untuk Production; URL Preview yang sesuai untuk pengujian Preview |
| `APP_LOCALE` | `id` |
| `PIKET_STORAGE_DRIVER` | `pgsql` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Connection string **direct** Neon dengan TLS untuk Preview awal; hanya di environment backend. Pooled hanya setelah diuji. |
| `PIKET_DB_PERSISTENT` | `false` pada Vercel |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_HTTP_ONLY` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` |
| `QUEUE_FAILED_DRIVER` | `null` |
| `LOG_CHANNEL` | `stderr` |
| `VITE_API_URL` | `/api` (nilai publik, dipakai pada build frontend) |

Frontend sudah memakai `/api` melalui `VITE_API_URL=/api`. Nilai ini bukan rahasia. `APP_KEY` dapat dibuat sekali di lingkungan aman dengan `php artisan key:generate --show`; jangan membuat kunci baru pada setiap deployment. Untuk data aktif yang sudah punya kode undangan, pertahankan kunci sebelumnya.

## Menyiapkan Vercel

1. Buat repository GitHub **setelah** memeriksa `.gitignore`. Jangan commit `.env`, `backend/storage/app/data/`, `backend/storage/app/private/bukti-piket/`, `vendor/`, `node_modules/`, session, atau log. `composer.lock` dan `package-lock.json` tetap disertakan.
2. Gunakan project Vercel yang sudah ada dengan Root Directory pada root proyek dan Framework Preset **Container**. `Dockerfile.vercel` juga memprioritaskan preset Container. `vercel.json` memilih region `sin1` (Singapore). Hapus Build Command, Output Directory, atau Install Command lama yang tersimpan di Project Settings jika menimpa preset Container.
3. Setel variabel lingkungan di atas. Gunakan domain produksi bawaan `*.vercel.app`; bila URL berubah, perbarui `APP_URL` lalu redeploy.
4. Jalankan deployment **Preview** secara manual, tanpa mengubah database atau menjalankan `init.sql`. Periksa `GET /api/health` (JSON), `/login` (HTML SPA), refresh `/jadwal`, dan `/assets/...` (asset statis). Lanjutkan dengan CSRF dan cookie HTTPS, login kedua role, CRUD, kalender mingguan, unggah 2 MB, foto privat, verifikasi, penolakan, pengiriman ulang, riwayat, dan logout. Ulangi setelah redeploy untuk memastikan data dan sesi bertahan.
5. Promosikan ke Production hanya setelah seluruh skenario lulus. Jangan jalankan inisialisasi skema maupun impor pada setiap request fungsi.

Dengan Vercel CLI, jalankan `vercel link` dari root proyek dan pilih project `piketyuk-hosting` yang sudah ada; periksa nama project sebelum melanjutkan. Jika preset lama masih aktif, ubah melalui Project Settings atau `vercel project update --framework container --yes`. Setelah variabel Preview siap, jalankan `vercel deploy` untuk Preview. Periksa hasilnya, lalu jalankan `vercel deploy --prod` untuk Production setelah seluruh skenario lulus. Domain Production tetap `piketyuk-hosting.vercel.app` pada project yang sama.

Container Runtime tersedia pada paket Hobby sebagai fungsi beta dengan kuota Functions dan Container Registry; paket berbayar tidak diperlukan untuk memulai pengujian Preview. Pantau kuota Hobby serta batas durasi dan koneksi database. Jangan melakukan upgrade otomatis.

## Pengujian container lokal

Jalankan dari root proyek setelah Docker Desktop aktif. Jangan gunakan database produksi untuk uji tulis. Siapkan environment uji lokal secara privat (misalnya `backend/.env`, yang tidak masuk build context) atau berikan variabel dengan `--env-file` di luar Git.

```powershell
docker build -f Dockerfile.vercel -t piketyuk-vercel:local .
docker run --rm -p 8080:8080 --env-file .\backend\.env -e PORT=8080 -e PIKET_STORAGE_DRIVER=pgsql -e SESSION_DRIVER=database -e CACHE_STORE=database piketyuk-vercel:local
```

Di terminal lain, periksa `http://localhost:8080/api/health`, `http://localhost:8080/login`, refresh halaman React, dan URL asset dari HTML. Untuk pengujian cookie Secure/CSRF yang setara produksi, gunakan deployment Preview HTTPS; HTTP lokal tidak mengirim cookie Secure.

## Batas pengujian saat persiapan

PHP 8.4 dengan `pdo_pgsql` tersedia melalui instalasi WinGet, walaupun perintah `php` pada PATH terminal yang diperiksa masih menunjuk ke PHP 8.3.9. Pada verifikasi migrasi ini, 51 tes Laravel lulus (966 assertion); dua tes `PostgresReadSnapshotTest` gagal karena `Mockery` tidak terpasang pada `backend/vendor` lokal. Dependency dan lockfile tidak diubah. Build image dan pengujian routing container belum dapat dijalankan karena Docker daemon tidak aktif. Persistensi setelah redeploy, cookie HTTPS, dan batas unggah pada runtime Vercel tetap harus dibuktikan di Preview. Untuk mempercepat pengembangan lokal saat Neon dipakai, jalankan backend melalui `scripts/start-backend-local.ps1`; skrip ini memakai sesi/cache file hanya pada proses lokal dan mengaktifkan OPcache, tanpa mengubah konfigurasi deployment.
Skrip lokal juga mengaktifkan `PIKET_DB_PERSISTENT=true` agar proses server dapat memakai ulang koneksi PostgreSQL. Pada Vercel, biarkan variabel ini tidak disetel (nilai bawaan `false`).


## Revisi performa dan langkah aman

Baca [PERFORMANCE.md](PERFORMANCE.md) sebelum upload. Tidak perlu menjalankan ulang `init.sql`, migration, maupun inisialisasi apabila empat dokumen sudah ada. Gunakan DB_URL dan konfigurasi lokal secara privat. Sebelum publikasi, rotasi password database yang pernah diperlihatkan, dan rencanakan rotasi APP_KEY yang pernah diperlihatkan (sesi lama dan undangan berbasis kunci perlu diperbarui).
