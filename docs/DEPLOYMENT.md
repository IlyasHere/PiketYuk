# Rencana AWS EC2 Linux

Pekerjaan pada dokumen ini dijadwalkan untuk Phase 6. Catat region, AMI Linux, tipe instance, kondisi biaya, dan tenggat cleanup saat ketentuan tugas serta akses AWS tersedia. Gunakan satu EC2 dan volume EBS yang diperlukan.

## Persiapan

- Gunakan security group proyek. Batasi SSH (TCP 22) ke IP publik operator. Buka port HTTP atau HTTPS sesuai akses yang diperlukan untuk demo. Simpan private key di luar repo.
- Siapkan pengguna deploy, Nginx, PHP-FPM dan ekstensi yang kompatibel, serta Composer. Bangun frontend dengan Node.js dan npm versi proyek di lingkungan build. Dokumentasikan versi, paket, dan langkah menjalankan ulang.
- Siapkan direktori privat yang hanya dapat ditulis oleh proses yang memerlukannya untuk JSON runtime, foto bukti, sesi, cache, dan log. Gunakan penyimpanan persisten agar penggantian rilis mempertahankan JSON serta foto. Sajikan foto melalui API berotorisasi.
- API menerima foto hingga 2 MB (2048 KiB). Setel `upload_max_filesize=3M` dan `post_max_size=4M` di PHP-FPM serta `client_max_body_size 4m` di Nginx untuk memberi ruang bagi body multipart.

## Deploy

1. Ambil revisi GitHub yang akan didemokan. Pasang dependensi backend produksi dari lockfile dengan Composer. Isi `.env` di server menurut [arsitektur](ARCHITECTURE.md), tetapkan `APP_ENV=production` dan `APP_DEBUG=false`, lalu buat `APP_KEY` untuk instalasi baru. Jaga `APP_KEY` saat memperbarui rilis.
2. Saat instalasi awal, inisialisasi JSON dan akun dummy secara interaktif dengan pengguna yang menjalankan PHP-FPM. Cadangkan JSON dan foto bukti bersama saat penulisan dihentikan sementara. [Cara inisialisasi](../README.md#inisialisasi-data-lokal)
3. Dari `frontend/`, pasang dependensi dari lockfile dan jalankan `npm run build` dengan `VITE_API_URL=/api`. Layani `dist/` sebagai root publik Nginx. Gunakan fallback ke `index.html` untuk route React.
4. Teruskan `/api` dan `/api/` dengan path asli ke `backend/public/index.php` melalui PHP-FPM. Batasi akses publik pada build React dan endpoint API. Pastikan URL API yang tidak dikenal mendapat respons JSON Laravel. Uji konfigurasi Nginx dengan `nginx -t` sebelum reload. [Dokumentasi FastCGI Nginx](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html)
5. Uji melalui Public IP. Utamakan HTTPS untuk penggunaan normal agar cookie sesi memakai `Secure`. Jika demo harus memakai HTTP melalui IP, batasi ingress ke alamat penguji, gunakan akun serta data dummy, dan nonaktifkan `Secure` hanya untuk sesi demo itu.
6. Verifikasi refresh URL React, respons JSON, registrasi, login dan logout, CRUD, akses antar-role, CSRF, serta kondisi JSON setelah restart. Simpan bukti uji dengan data sensitif disamarkan.

## Rencana skrip pemantauan Bash

Skrip akan mencatat waktu, load CPU, penggunaan memori dan disk, status layanan Nginx dan PHP-FPM, serta hasil HTTP probe lokal ke `/api/health`. Beri exit code nonnol saat layanan atau probe gagal. Simpan log di server dan dokumentasikan cara eksekusi manual, lokasi log, serta contoh hasil. Jadwal eksekusi mengikuti kebutuhan tugas.

## Cleanup

Simpan bukti demo dan cadangan yang diizinkan sebelum mengakhiri instance. Verifikasi pengaturan `DeleteOnTermination` untuk volume EBS dan akhiri instance setelah penilaian. Hapus volume, snapshot, security group, dan key pair khusus proyek yang tersisa jika dibuat. Lepaskan Elastic IP jika sempat dialokasikan. Periksa region yang dipakai serta status resource dan biaya setelah pembersihan. [Panduan penghentian EC2](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/terminating-instances.html)
