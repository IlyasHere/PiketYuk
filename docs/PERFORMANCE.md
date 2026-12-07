# Revisi kelancaran PiketYuk — Vercel dan Neon

## Perubahan

- Halaman autentikasi dan pemuatan komponen tidak lagi mengembalikan layar kosong. Pemuatan awal menampilkan status; daftar yang sudah ada dipertahankan saat revalidasi, dengan aksi sementara dinonaktifkan supaya tidak mengirim perubahan atas data lama. Data lama tidak ditampilkan apabila responsnya 401, 403, atau 404.
- Data daftar dalam memori dibatasi 32 entri dengan TTL 60 detik, dipisahkan berdasarkan akun dan jenis data. Setiap navigasi tetap membaca API aktual; tidak memakai localStorage, tidak menyimpan foto privat di cache, dan cache dibersihkan ketika sesi berubah. Mutasi sukses menginvalidasi cache dan memicu revalidasi daftar yang masih terpasang tanpa remount. Respons dari request yang dibatalkan/versi lama tidak menimpa daftar baru.
- Timeout baca 25 detik, tulis 45 detik. GET dapat dicoba ulang sekali untuk gangguan jaringan, timeout atau 502/503/504. Tidak ada auto-retry POST/PUT/PATCH/DELETE; pesan kegagalan ambigu meminta operator memeriksa data sebelum mengirim ulang. Guard aksi mencegah klik ganda selama request.
- Pada GET terautentikasi dengan penyimpanan PostgreSQL, dokumen yang diperlukan dibaca dalam satu snapshot bersama untuk autentikasi dan controller. Snapshot hanya berlaku selama satu request dan tidak dipakai transaksi tulis; JSON lokal tidak berubah. Tidak ada perubahan skema database atau kontrak API.
- Penguncian sesi tetap berlaku untuk melindungi request paralel dan logout. Lease kunci 75 detik dan waktu tunggu 15 detik; kegagalan menunggu lock menjadi 503 dengan Retry-After. Region fungsi Vercel diminta `sin1`, dekat dengan Neon Singapore, maxDuration 60 detik. Dukungan konfigurasi community runtime perlu dibuktikan pada Preview.
- Skrip PowerShell server lokal memilih php.ini secara eksplisit, memeriksa pdo_pgsql jika memakai Neon, dan menolak memulai server duplikat pada port yang sudah digunakan. Mode sesi/cache file lokal dipertahankan; produksi harus menggunakan database.

## Penggunaan ZIP revisi

Arsip source bersih sengaja tidak berisi `.env`, data aktif JSON, foto privat, session, log, vendor, node_modules, dist atau cache hasil build. Cadangkan folder lama. Ekstrak ke folder baru atau overlay source ke salinan folder lama, pertahankan `.env` backend dan frontend secara privat. Jika memakai ZIP baru yang bersih, salin konfigurasi `.env` lama dengan DB_URL Neon direct yang sudah berfungsi, lalu jalankan `composer install` pada backend dan `npm.cmd ci` pada frontend menggunakan PHP/Node yang sesuai. `backend/.env.example` tetap contoh, bukan tempat rahasia. Jangan membuat akun ulang atau menjalankan init.sql lagi pada database yang sudah terisi. Database lama tidak diubah oleh paket ini.

Dari root proyek pada terminal PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\start-backend-local.ps1
```

Terminal lain dari root:

```powershell
cd frontend
npm.cmd run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

Buka `http://127.0.0.1:5173/`. Jika port terpakai, hentikan hanya server lama yang sesuai. Sebelum upload, jalankan `php artisan test` pada backend dengan PHP 8.4+ dan driver yang benar, `npm.cmd run lint`, `node --test tests/performance.test.mjs` serta `npm.cmd run build` pada frontend. Gunakan database uji atau data dummy, bukan data pengguna nyata. Uji login dua role, CRUD, pindah halaman, refresh, unggah dan baca foto, tolak dan setujui, riwayat, logout, dan persistensi setelah restart/redeploy. Jangan mengubah file lock dependency tanpa review.

## Status verifikasi revisi

- ESLint frontend: lulus menggunakan dependency JavaScript dari arsip sumber.
- Node unit tests kebijakan retry/invalidation/cache: 3 tes lulus.
- PHP syntax lint aplikasi, konfigurasi, route, test dan entrypoint: lulus.
- PHPUnit penuh belum dapat dijalankan di lingkungan penyusunan karena PHP Linux tidak memiliki dom, mbstring, xmlwriter. Dua tes snapshot PostgreSQL dengan DB mock ditambahkan. Jalankan di laptop; hasil historis 51 tes/966 asersi bukan hasil revisi ini.
- Build Vite belum dapat divalidasi: arsip dependency sumber berisi binding native Windows, lingkungan penyusunan Linux membutuhkan binding Linux, dan akses registry npm tidak tersedia. Jalankan build pada laptop atau Vercel.
- Koneksi Neon nyata, latency before/after, PowerShell pada Windows, dan deployment Vercel belum diuji. Tidak mengakses database pengguna. Cold start Neon, koneksi internet, dan runtime komunitas Vercel masih dapat menimbulkan penundaan; tidak ada jaminan waktu respons.
- Dependency dan lockfile dipertahankan. Peringatan keamanan npm sebelumnya tidak diselesaikan pada revisi performa ini; tinjau `npm audit` sebelum publikasi.
