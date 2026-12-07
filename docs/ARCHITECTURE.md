# Arsitektur

Browser menjalankan React dan mengakses Laravel melalui HTTP REST API. Vite meneruskan `/api` saat development. Pada EC2, Nginx melayani build React dan meneruskan `/api` ke PHP-FPM pada origin yang sama. Laravel memakai satu instance dengan file JSON dan file session lokal. Data dan sesi lokal tidak otomatis tersinkronisasi antar-instance.

## Struktur rencana

```text
backend/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── InitializeJsonData.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── BuktiPiketController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── PenghuniController.php
│   │   │   ├── TugasController.php
│   │   │   └── JadwalController.php
│   │   └── Middleware/
│   └── Services/
│       ├── JsonStorageService.php
│       ├── BuktiPiketService.php
│       └── AuthService.php
├── routes/
│   ├── api.php
│   └── web.php
├── storage/app/
│   ├── private/bukti-piket/  # Foto privat per ID jadwal
│   ├── seeds/               # Empat file JSON dummy
│   └── data/                # Dibuat saat inisialisasi
│       ├── users.json
│       ├── penghuni.json
│       ├── tugas.json
│       └── jadwal.json
└── tests/

frontend/
├── public/
├── src/
│   ├── assets/
│   ├── components/
│   │   ├── ui/
│   │   └── common/
│   ├── layouts/
│   ├── pages/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── penghuni/
│   │   ├── tugas/
│   │   └── jadwal/
│   ├── services/
│   ├── context/
│   ├── routes/
│   ├── utils/
│   ├── App.jsx
│   ├── main.jsx
│   └── index.css
├── .env.example
└── vite.config.js
```

Controller menerima input tervalidasi dan mengembalikan JSON. Middleware memeriksa sesi dan role. `AuthService` menangani registrasi dan autentikasi. `JsonStorageService` memusatkan baca, cari, tambah, ubah, dan hapus data. Di React, Axios terpusat menangani request dan React Context menyimpan status autentikasi bagi layout dan protected routes.

## ERD

PK dan FK adalah referensi logis antarfile JSON. `created_by` hanya dapat merujuk ke akun dengan role `pengelola`.

```mermaid
erDiagram
    USERS o|--o| PENGHUNI : terhubung
    PENGHUNI ||--o{ JADWAL : ditugaskan
    TUGAS ||--o{ JADWAL : dijadwalkan
    USERS ||--o{ JADWAL : membuat
    USERS o|--o{ JADWAL : memverifikasi
    USERS {
        int id_user PK
        int id_penghuni FK "nullable, unik bila terisi"
        string nama
        string email UK
        string password "hash Laravel"
        string role "pengelola atau penghuni"
        datetime created_at
        datetime updated_at
    }
    PENGHUNI {
        int id_penghuni PK
        string nama_penghuni
        string nomor_kamar
        string nomor_telepon
        datetime created_at
        datetime updated_at
    }
    TUGAS {
        int id_tugas PK
        string nama_tugas
        string deskripsi_tugas
        string lokasi_tugas
        datetime created_at
        datetime updated_at
    }
    JADWAL {
        int id_jadwal PK
        int id_penghuni FK
        int id_tugas FK
        int created_by FK
        date tanggal_piket
        string status_pengerjaan
        string bukti_foto "path privat, nullable"
        datetime submitted_at "nullable"
        datetime verified_at "nullable"
        int verified_by FK "nullable"
        string catatan_verifikasi "nullable"
        datetime created_at
        datetime updated_at
    }
```

## Data dictionary

| File | Aturan |
| --- | --- |
| `users.json` | Email dinormalisasi dengan trim dan huruf kecil sebelum diperiksa keunikannya. Kata sandi memakai Laravel Hash dan dikeluarkan dari respons API. `id_penghuni` wajib null untuk pengelola. Akun penghuni wajib memiliki FK penghuni yang valid dan unik. |
| `penghuni.json` | Nama penghuni, nomor kamar, dan nomor telepon berupa string. Format string mempertahankan nol awal. |
| `tugas.json` | Nama, deskripsi, dan lokasi tugas berupa string. |
| `jadwal.json` | FK penghuni dan tugas wajib valid. `created_by` diambil dari akun pengelola saat pembuatan. API menyimpan awal periode (Senin) ke field `tanggal_piket` dalam format `YYYY-MM-DD` di zona `Asia/Jakarta`. Tanggal lama dipetakan ke periode Senin–Minggu. Status piket meliputi `belum_dikerjakan`, `menunggu_verifikasi`, `ditolak`, dan `selesai`. |
| Bukti pada `jadwal.json` | `bukti_foto` menyimpan path relatif pada disk privat dan `submitted_at` mencatat waktu unggah. `verified_by` dan `verified_at` mencatat pengelola dan waktu keputusan. `catatan_verifikasi` menyimpan alasan penolakan. |

ID merupakan integer positif yang unik per entitas dan tidak berubah atau digunakan ulang. Timestamp dibuat server dalam ISO 8601 UTC. Hapus penghuni hanya jika tidak terhubung dengan akun maupun jadwal. Hapus tugas hanya jika tidak dipakai jadwal. Penghapusan akun berada di luar API fase awal.

## Penyimpanan dan integritas

- Seed dan data aktif memakai objek berisi `next_id` dan `records`. `JsonStorageService` menyediakan `all`, `find`, `create`, `update`, dan `delete`. Pencarian atau pembaruan record yang tidak ada menghasilkan `null`, sedangkan penghapusan record yang tidak ada menghasilkan `false`. File hilang, JSON rusak, atau struktur file tidak valid menghasilkan kesalahan.
- `storage/app/seeds/` berisi empat file dummy yang dapat dilacak Git. `storage/app/data/` berisi data aktif dan file pendukung yang diabaikan Git. Inisialisasi memvalidasi relasi dengan data aktif dan hanya mengisi file yang belum ada. Hash acak di seed diganti dengan hash Laravel dari kata sandi yang ditetapkan operator. [Cara menjalankan inisialisasi](../README.md#inisialisasi-data-lokal)
- `JsonStorageService` memakai satu file pengunci `.storage.lock`. Pembacaan memakai shared lock. Penulisan memakai exclusive lock selama pembacaan, validasi relasi dan keunikan, alokasi ID, dan penyimpanan. Alokasi ID dan record baru tersimpan dalam satu penulisan. Penggantian file dilakukan dengan rename atomik dari file sementara di direktori yang sama.
- Saat membuat atau mengedit jadwal, penyimpanan memeriksa satu jadwal per penghuni per minggu kalender (Senin–Minggu) di bawah exclusive lock. Jadwal yang diedit dikecualikan berdasarkan ID. Respons jadwal merangkai relasi dari snapshot yang sama dan file jadwal hanya menyimpan ID referensi.
- Dashboard membaca semua tabel dari satu snapshot dengan shared lock. Selama proses berjalan, pembaca menunggu hingga exclusive lock penulisan dilepas.
- Pembaruan nama penghuni menyentuh `penghuni.json` dan `users.json` dalam satu lock. Rename atomik berlaku per file. Jika penulisan file kedua gagal, penyimpanan mencoba memulihkan file pertama. Proses yang terhenti di antara dua rename dapat meninggalkan nama berbeda. Jalankan ulang pembaruan penghuni untuk menyelaraskan nama, atau pulihkan cadangan jika file rusak.
- Jalankan inisialisasi sebelum melayani request. Jika inisialisasi terhenti saat menulis, jalankan ulang untuk melengkapi file yang belum ada. Jika file data aktif hilang atau rusak setelah dipakai, pulihkan dari cadangan sebelum melanjutkan. Seed berisi data dummy.
- Penyimpanan JSON permanen masih perlu dikonfirmasi kepada dosen karena rancangan awal menggunakan data in-memory.

## Bukti piket

- Simpan foto di disk lokal Laravel pada `storage/app/private/bukti-piket/{id_jadwal}/` dengan nama acak dan ekstensi dari tipe aktual. Akses file lewat endpoint yang memeriksa sesi, role, dan kepemilikan. Path penyimpanan tetap internal.
- Unggahan memeriksa kepemilikan, status, dan periode di bawah exclusive lock. Path, waktu unggah, dan status `menunggu_verifikasi` tersimpan dalam satu penulisan JSON. Jika penulisan gagal, foto baru dibersihkan. Setelah pengiriman ulang untuk jadwal `ditolak` berhasil disimpan, foto sebelumnya dihapus. Penghapusan jadwal juga membersihkan foto setelah penulisan berhasil.
- Verifikasi memeriksa status, ketersediaan file, dan versi bukti di bawah exclusive lock. Persetujuan pengelola mengubah status menjadi `selesai`. Penolakan menyimpan alasan dan memungkinkan pengiriman ulang, termasuk setelah periode berakhir.
- Foto dan JSON memakai operasi file terpisah. Jika proses terhenti di sela operasi, foto yang tidak dirujuk bisa tertinggal di penyimpanan privat. Kegagalan penghapusan dicatat di log. Cadangkan foto dan JSON bersama.
- `sedang_dikerjakan` pada jadwal lama dibaca sebagai `belum_dikerjakan` dan disimpan dengan status tersebut saat jadwal diperbarui. `menunggu_verifikasi`, `ditolak`, dan `selesai` tetap berlaku sesuai catatan, termasuk jadwal lama yang selesai sebelum metadata verifikasi tersedia. Bukti yang tercatat tetap tersedia sesuai hak akses. Field bukti yang belum ada pada jadwal lama dibaca sebagai null.

## Registrasi dan sesi

Pengelola memverifikasi penghuni melalui interaksi langsung, lalu menerbitkan kode acak berformat `PY` dan empat karakter untuk penghuni tanpa akun. `penghuni.json` menyimpan HMAC-SHA-256 berkunci `APP_KEY` dan waktu kedaluwarsa Unix dalam metadata `registration_invites`. Metadata `issued_invite_hashes` mencatat hash yang pernah diterbitkan agar kode unik di bawah lock. Kode asli hanya muncul pada respons penerbitan. Kode berlaku tujuh hari dan penerbitan ulang menggantikan kode sebelumnya. Pertahankan `APP_KEY` saat deploy. Perubahan kunci dan kode dari format lama memerlukan penerbitan ulang.

Saat registrasi, server mencocokkan HMAC serta memeriksa masa berlaku, email, dan ketiadaan akun dengan exclusive lock. Server menyimpan akun penghuni dan `used_invite_hashes` dalam satu penulisan atomik `users.json`. Penerbitan, login, dan registrasi memakai rate limiter Laravel dengan cache file. Daftar dan detail penghuni menghitung status akun serta kode aktif dari satu snapshot JSON.

`routes/api.php` berjalan melalui grup middleware `web` agar cookie, file session, dan perlindungan CSRF Laravel aktif. Login memverifikasi Laravel Hash, mengganti ID sesi, menghapus sesi lama, dan menyimpan ID akun. Middleware membaca akun terkini dari JSON dan memeriksa role. Logout menginvalidasi sesi dan meregenerasi token CSRF. Session blocking Laravel menyelaraskan request dengan ID sesi yang sama sehingga request paralel tidak menyimpan ulang sesi lama selama logout. Cookie sesi memakai `HttpOnly`, `SameSite=Lax`, path `/`, dan `Secure` melalui HTTPS. [Kontrak API](API.md) · [Dokumentasi Laravel](https://laravel.com/framework/docs/csrf)

```env
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

```env
VITE_API_URL=/api
```

## Opsi penyimpanan PostgreSQL untuk Vercel

Deployment Vercel memakai `PIKET_STORAGE_DRIVER=pgsql` dan Neon PostgreSQL; mode lokal JSON tetap tersedia. Empat dokumen (`penghuni`, `tugas`, `users`, `jadwal`) disimpan sebagai JSONB tanpa mengubah bentuk record dan metadata. Baris `piket_storage_lock` dikunci dalam transaksi untuk mempertahankan alokasi ID, validasi relasi, dan aturan satu jadwal per penghuni per minggu. Foto bukti privat disimpan sebagai BYTEA maksimum 2 MB. Tabel `sessions`, `cache`, dan `cache_locks` menggantikan file session dan cache pada deployment serverless.

Skema dan prosedur impor ada di [panduan Vercel dan Neon](VERCEL_NEON.md). Akses file JSON lokal tidak dipakai ketika driver PostgreSQL aktif. Seluruh endpoint dan bentuk respons API tetap sama.
