# PiketYuk

Sistem Manajemen Piket Anak Kos untuk tugas kelompok mata kuliah Komputasi Awan dan Terdistribusi. PiketYuk membantu pengelola satu kos mengatur penghuni, tugas kebersihan, dan jadwal, serta membantu penghuni melihat dan menyelesaikan piket mereka.

## Stack

| Bagian | Teknologi |
| --- | --- |
| Frontend | React 19.3.1, Vite 8.3.8 (JavaScript), Tailwind CSS 4.3.5, React Router, Axios, Lucide React |
| Backend | Laravel 13.44.1 (PHP), REST API, Laravel Validation, Middleware, dan penyimpanan JSON lokal |
| Infrastruktur | GitHub, AWS EC2 Linux, Nginx |

Proyek diuji dengan PHP 8.4.1, Composer 2.8.12, Node.js 22.14.0, dan npm 10.9.2. Lockfile backend memerlukan PHP 8.4.1 atau lebih baru. Untuk frontend, gunakan Node.js 22 mulai dari 22.13.0, atau Node.js 24 ke atas.

## Struktur proyek

```text
PiketYuk/
├── AGENTS.md
├── README.md
├── .gitignore
├── docs/
│   ├── PRD.md
│   ├── ARCHITECTURE.md
│   ├── API.md
│   ├── DESIGN.md
│   ├── TASKS.md
│   └── DEPLOYMENT.md
├── backend/     # Laravel REST API
└── frontend/    # React, Vite, dan Tailwind CSS
```

## Menjalankan proyek

Untuk salinan baru, jalankan `composer install` di `backend/` dan `npm ci` di `frontend/`. Salin `.env.example` ke `.env` di masing-masing direktori jika `.env` belum ada. Untuk backend baru, jalankan `php artisan key:generate` sekali. Backend memakai sesi dan cache berbasis file serta queue sinkron. Konfigurasi ini berjalan tanpa database.

Jalankan Laravel dan Vite di dua terminal dari root proyek.

```sh
cd backend
php -d upload_max_filesize=3M -d post_max_size=4M -S 127.0.0.1:8000 -t public
```

Pengaturan PHP pada perintah ini memberi ruang untuk unggahan multipart. API menerima satu foto bukti JPG, JPEG, atau PNG hingga 2 MB (2048 KiB).

```sh
cd frontend
npm run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

Buka `http://127.0.0.1:5173/` untuk masuk ke PiketYuk. Uji proxy dengan `curl http://127.0.0.1:5173/api/health`. Respons yang diharapkan adalah HTTP 200 dengan `data.status` bernilai `ok`.

## Inisialisasi data lokal

Dari `backend/`, jalankan `php artisan piketyuk:initialize-data` secara interaktif. Saat `users.json` belum tersedia, masukkan dan konfirmasi kata sandi untuk kedua akun dummy melalui prompt tersembunyi. Perintah menyimpan hash Laravel dan mengisi file yang belum ada di `storage/app/data/` dari `storage/app/seeds/`. File aktif yang sudah ada dipertahankan. [Rancangan penyimpanan dan pemulihan](docs/ARCHITECTURE.md#penyimpanan-dan-integritas)

## Autentikasi API

Setelah inisialisasi, ambil cookie dari `GET /api/csrf-token` melalui origin Vite dan gunakan sesi yang sama saat memanggil login, registrasi, dan logout. Akun pengelola awal memakai email `pengelola@example.test` dan kata sandi yang ditetapkan saat inisialisasi. Untuk registrasi, pengelola menerbitkan kode sekali pakai bagi penghuni yang telah diverifikasi. [Kontrak autentikasi dan alur CSRF](docs/API.md#sesi-dan-csrf)

## Pengujian

Jalankan `php artisan test` dari `backend/`. Dari `frontend/`, jalankan `npm run lint` dan `npm run build`. Hasil build tersedia di `frontend/dist/`. [Skenario dan hasil uji integrasi](docs/TESTING.md) · [Roadmap](docs/TASKS.md)
