# Persiapan Vercel dan Neon

Panduan ini menyiapkan satu origin `*.vercel.app` untuk React dan Laravel. Konfigurasi memakai PHP community runtime `vercel-php@0.9.0` (PHP 8.5) dan PostgreSQL Neon. Runtime tersebut dikelola komunitas, sehingga hasil build dan alur HTTP harus diuji pada deployment Preview sebelum produksi. Jangan mengunggah `.env`, JSON aktif, foto, atau kata sandi ke GitHub.

## Penyimpanan

`PIKET_STORAGE_DRIVER=json` mempertahankan empat file JSON untuk pengembangan lokal. `PIKET_STORAGE_DRIVER=pgsql` memakai empat dokumen JSONB pada `piket_documents`; bentuk `next_id`, `records`, metadata undangan, ID, dan timestamp tetap sama. Pembacaan beberapa dokumen memakai satu query sehingga mendapat satu snapshot PostgreSQL tanpa kunci baca; penulisan mengunci baris `piket_storage_lock` secara eksklusif dalam transaksi, lalu memvalidasi relasi dan aturan mingguan sebelum commit. Foto privat disimpan pada `piket_evidence.photo` (`BYTEA`, maksimum 2 MB), diakses melalui endpoint yang sama dan pemeriksaan sesi/kepemilikan yang ada. Pergantian atau penghapusan foto lama berlangsung dalam transaksi perubahan jadwal. Sesi, cache, rate limit, dan kunci session blocking memakai tabel PostgreSQL.

Neon menyediakan koneksi **pooled** untuk aplikasi serverless dan koneksi **direct** untuk administrasi skema. Pada project ini, direct connection sudah berhasil pada pengujian pengguna sebelumnya; pooler pernah menghasilkan SQLSTATE 25P02. Gunakan direct connection untuk Preview awal dengan beban kecil. Jangan beralih ke pooler sebelum penyebab dan kompatibilitasnya teruji. Pantau batas koneksi Neon. Penguncian di aplikasi berupa `SELECT ... FOR UPDATE` di dalam transaksi; jangan menggantinya dengan session-level advisory lock pada pooler.

## Menyiapkan Neon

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
| `APP_URL` | `https://NAMA-PROYEK.vercel.app` |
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

Frontend sudah memakai `/api` melalui `VITE_API_URL=/api`. Nilai ini bukan rahasia. `APP_KEY` dapat dibuat sekali di lingkungan aman dengan `php artisan key:generate --show`; jangan membuat kunci baru pada setiap deployment. Untuk data aktif yang sudah punya kode undangan, pertahankan kunci sebelumnya.

## Menyiapkan Vercel

1. Buat repository GitHub **setelah** memeriksa `.gitignore`. Jangan commit `.env`, `backend/storage/app/data/`, `backend/storage/app/private/bukti-piket/`, `vendor/`, `node_modules/`, session, atau log. `composer.lock` dan `package-lock.json` tetap disertakan.
2. Hubungkan repository ke Vercel dengan Root Directory pada root proyek. `vercel.json` memilih region fungsi `sin1` (Singapore) agar dekat dengan database Neon dan meminta maxDuration 60 detik (verifikasi dukungan runtime/plan pada Preview). Konfigurasi membangun `frontend/dist`, menempatkan fungsi PHP di `api/index.php`, meneruskan `/api/*` ke Laravel, dan menyediakan fallback SPA ke `index.html`.
3. Setel variabel lingkungan di atas. Gunakan domain produksi bawaan `*.vercel.app`; bila URL berubah, perbarui `APP_URL` lalu redeploy.
4. Jalankan deployment **Preview** secara manual. Periksa `GET /api/health`, CSRF dan cookie HTTPS, login kedua role, CRUD, kalender mingguan, unggah 2 MB, foto privat, verifikasi, penolakan, pengiriman ulang, riwayat, dan logout. Ulangi setelah redeploy untuk memastikan data dan sesi bertahan.
5. Promosikan ke Production hanya setelah seluruh skenario lulus. Jangan jalankan inisialisasi skema maupun impor pada setiap request fungsi.

`vercel-php` bukan runtime resmi Vercel. Bila build community runtime tidak kompatibel dengan versi PHP atau pola monorepo ini, pertahankan Laravel dan pindahkan hanya backend ke host PHP persisten yang didukung; frontend React tetap dapat berada di Vercel dengan proxy `/api` ke backend tersebut. Keputusan ini memerlukan pengujian deployment Preview, bukan asumsi dari build lokal.

## Batas pengujian saat persiapan

PHP 8.4.28 dengan `pdo_pgsql` tersedia melalui instalasi WinGet, walaupun perintah `php` pada PATH terminal yang diperiksa masih menunjuk ke PHP 8.3.9. Uji Laravel dengan path PHP 8.4 eksplisit berhasil: 51 tes dan 966 assertion. Pengujian persistensi setelah redeploy, cookie HTTPS, dan batas unggah pada runtime Vercel tetap harus dibuktikan di Preview. Untuk mempercepat pengembangan lokal saat Neon dipakai, jalankan backend melalui `scripts/start-backend-local.ps1`; skrip ini memakai sesi/cache file hanya pada proses lokal dan mengaktifkan OPcache, tanpa mengubah konfigurasi deployment.
Skrip lokal juga mengaktifkan `PIKET_DB_PERSISTENT=true` agar proses server dapat memakai ulang koneksi PostgreSQL. Pada Vercel, biarkan variabel ini tidak disetel (nilai bawaan `false`).


## Revisi performa dan langkah aman

Baca [PERFORMANCE.md](PERFORMANCE.md) sebelum upload. Tidak perlu menjalankan ulang `init.sql`, migration, maupun inisialisasi apabila empat dokumen sudah ada. Gunakan DB_URL dan konfigurasi lokal secara privat. Sebelum publikasi, rotasi password database yang pernah diperlihatkan, dan rencanakan rotasi APP_KEY yang pernah diperlihatkan (sesi lama dan undangan berbasis kunci perlu diperbarui).
