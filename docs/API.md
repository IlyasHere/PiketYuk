# Kontrak REST API

Gunakan base URL `/api` dan header `Accept: application/json`. Untuk request JSON gunakan `Content-Type: application/json`. Unggah foto memakai `multipart/form-data`. Semua `{id}` adalah integer positif.

## Bentuk respons

```json
{
  "message": "Jadwal berhasil dibuat.",
  "data": {
    "id_jadwal": 15,
    "id_penghuni": 4,
    "id_tugas": 2,
    "created_by": 1,
    "tanggal_piket": "2026-12-07",
    "status_pengerjaan": "belum_dikerjakan",
    "bukti_foto": null,
    "submitted_at": null,
    "verified_at": null,
    "verified_by": null,
    "catatan_verifikasi": null,
    "created_at": "2026-11-25T13:00:00Z",
    "updated_at": "2026-11-25T13:00:00Z",
    "penghuni": {
      "id_penghuni": 4,
      "nama_penghuni": "Sinta Contoh",
      "nomor_kamar": "04"
    },
    "tugas": {
      "id_tugas": 2,
      "nama_tugas": "Bersihkan dapur",
      "deskripsi_tugas": "Lap meja dan bersihkan wastafel.",
      "lokasi_tugas": "Dapur bersama"
    },
    "pengelola": {
      "id_user": 1,
      "nama": "Pengelola Contoh"
    }
  }
}
```

Daftar memakai array di `data`, termasuk `[]` saat kosong. Logout dan penghapusan yang berhasil memakai `data: null`. Kesalahan memakai `message` dalam Bahasa Indonesia. Validasi `422` juga mengembalikan `errors` berisi array pesan per field.

```json
{
  "message": "Data tidak valid.",
  "errors": {
    "tanggal_piket": ["Periode piket harus tanggal yang valid dengan format YYYY-MM-DD."]
  }
}
```

Representasi penghuni, tugas, dan jadwal mengikuti field entitas di [arsitektur](ARCHITECTURE.md). Representasi akun berisi `id_user`, `id_penghuni`, `nama`, `email`, `role`, `created_at`, dan `updated_at`. Password, hash, dan metadata undangan bersifat internal.

## Sesi dan CSRF

1. Panggil `GET /api/csrf-token` sebelum request pertama yang mengubah data. Respons `200` berisi `data: null` dan Laravel mengirim cookie sesi `HttpOnly` serta cookie `XSRF-TOKEN`.
2. Axios membaca `XSRF-TOKEN` dan menyertakannya di header `X-XSRF-TOKEN` untuk `POST`, `PUT`, `PATCH`, dan `DELETE`, termasuk login, registrasi, dan logout. Browser mengirim cookie sesi secara same-origin. Laravel menerima metadata permintaan `Sec-Fetch-Site: same-origin` dan memeriksa token sesi saat metadata origin yang diterima tidak tersedia.
3. Gunakan cookie terbaru setelah login atau logout. Jika CSRF gagal dengan `419`, ambil cookie baru dan periksa sesi melalui `/api/me`. Minta pengguna mengirim ulang aksi bila sesi masih aktif. Jika sesi habis, arahkan ke login.
4. Respons API memakai `Cache-Control: no-store`. Pada deployment HTTPS, aktifkan `SESSION_SECURE_COOKIE=true`.

Akses publik tersedia tanpa login. Endpoint register dan login ditujukan untuk tamu dan mengembalikan `409` jika sesi sudah aktif.

## Autentikasi

| Metode dan path | Akses | Body | Sukses dan isi `data` |
| --- | --- | --- | --- |
| `GET /api/csrf-token` | Publik | — | `200`, null dan cookie CSRF |
| `POST /api/register` | Tamu | `kode_registrasi`, `email`, `password`, `password_confirmation` | `201`, akun penghuni. Pengguna kemudian login |
| `POST /api/login` | Tamu | `email`, `password` | `200`, akun dan cookie sesi yang diregenerasi |
| `POST /api/logout` | Kedua role | — | `200`, null dan sesi lama diinvalidasi |
| `GET /api/me` | Kedua role | — | `200`, akun |
| `POST /api/penghuni/{id}/kode-registrasi` | Pengelola | — | `200`, `kode_registrasi` dan `kedaluwarsa_pada` (ISO 8601 UTC) |

Email wajib valid dan maksimal 254 karakter. Saat registrasi, email harus unik setelah normalisasi. Kata sandi registrasi minimal 8 karakter dan harus cocok dengan `password_confirmation`. Kata sandi registrasi dan login maksimal 72 byte UTF-8 dan tidak boleh mengandung karakter null. Kredensial keliru mengembalikan `401` dengan pesan “Email atau kata sandi salah.” Login dan registrasi masing-masing dibatasi lima percobaan per menit per IP. Registrasi juga dibatasi 30 percobaan per menit dan 300 percobaan per 24 jam untuk seluruh aplikasi. Penerbitan kode dibatasi 10 per menit per IP. Respons `429` menyertakan `Retry-After`.

Kode registrasi terdiri dari prefix `PY` dan empat huruf kapital atau angka acak, dengan pengecualian `0`, `O`, `1`, `I`, dan `L`. Contohnya `PY8K2X`. Kode berlaku tujuh hari, unik, dan hanya dapat dipakai sekali. Kode asli hanya dikirim sebagai respons saat dibuat atau dibuat ulang. Penerbitan ulang langsung membatalkan kode sebelumnya. Kode versi lama perlu diterbitkan ulang.

Jika penghuni sudah memiliki akun, penerbitan mengembalikan `409`. Registrasi mengambil nama dan ID dari penghuni yang terkait kode serta menetapkan role `penghuni`. Server menormalkan input kode menjadi huruf kapital. Body dengan `role` atau `id_penghuni` mengembalikan `422`. Kode tidak valid, kedaluwarsa, atau sudah dipakai mendapat pesan validasi yang sama.

## Dashboard

`GET /api/dashboard` mengembalikan `200` untuk kedua role dengan sesi aktif dan `401` untuk tamu. Isi `data` selalu mencakup `periode` dengan `mulai`, `akhir`, `hari_ini` (`YYYY-MM-DD`), dan `zona_waktu` bernilai `Asia/Jakarta`. Periode berjalan dari Senin hingga Minggu, keduanya inklusif.

`total_jadwal`, `total_belum_dikerjakan`, `total_menunggu_verifikasi`, `total_ditolak`, dan `total_selesai` menghitung semua jadwal minggu ini untuk pengelola dan jadwal pribadi minggu ini untuk penghuni.

| Role | Field tambahan di `data` | Isi |
| --- | --- | --- |
| Pengelola | `total_penghuni`, `total_tugas` | Jumlah seluruh penghuni dan jenis tugas, terlepas dari periode. |
| Pengelola | `persentase_penyelesaian` | Persentase jadwal minggu ini yang selesai, dibulatkan hingga dua desimal. Nilainya `0` jika belum ada jadwal. |
| Pengelola | `jadwal_hari_ini`, `jadwal_minggu_ini` | `jadwal_hari_ini` memuat piket berstatus Belum dikerjakan atau Ditolak pada periode aktif. `jadwal_minggu_ini` memuat semua jadwal dalam periode tersebut. Keduanya menyertakan relasi seperti pada respons CRUD. |
| Pengelola | `penghuni_belum_terjadwal` | Penghuni tanpa jadwal minggu ini. Tiap objek berisi `id_penghuni`, `nama_penghuni`, dan `nomor_kamar`. |
| Penghuni | `jadwal_pribadi_minggu_ini` | Daftar jadwal milik akun aktif untuk minggu ini, dengan relasi yang sama seperti respons CRUD. |
| Penghuni | `jadwal_bersama` | Agenda kos minggu ini. Tiap objek hanya berisi `tanggal_piket`, `status_pengerjaan`, dan `tugas` dengan `id_tugas`, `nama_tugas`, serta `lokasi_tugas`. Hak akses detail jadwal tetap mengikuti kepemilikan. |
| Penghuni | `riwayat_piket` | Jadwal pribadi dari periode yang telah berakhir, dengan semua status, diurutkan dari tanggal dan ID terbaru. |

Daftar jadwal minggu ini diurutkan berdasarkan `tanggal_piket` lalu ID menaik. Daftar tanpa data mengembalikan `[]` dan hitungan tanpa data mengembalikan `0`.

## Penghuni

Seluruh endpoint di tabel ini khusus pengelola.

| Metode dan path | Body | Sukses dan isi `data` |
| --- | --- | --- |
| `GET /api/penghuni` | — | `200`, daftar penghuni |
| `GET /api/penghuni/{id}` | — | `200`, detail penghuni |
| `POST /api/penghuni` | `nama_penghuni`, `nomor_kamar`, `nomor_telepon` | `201`, penghuni baru |
| `PUT /api/penghuni/{id}` | `nama_penghuni`, `nomor_kamar`, `nomor_telepon` | `200`, penghuni terbaru |
| `DELETE /api/penghuni/{id}` | — | `200`, null |

Pada create dan update, semua field wajib. Nama maksimal 100 karakter dan nomor kamar maksimal 20 karakter. Nomor telepon berupa string dengan 8–15 digit dan awalan `+` opsional. Pembaruan nama juga menyelaraskan akun yang terhubung. Penghuni yang terkait akun atau jadwal gagal dihapus dengan `409`.

Daftar dan detail penghuni menyertakan `status_akun` (`aktif` atau `belum_terdaftar`), `kode_registrasi_aktif` (boolean), dan `kode_kedaluwarsa_pada` (ISO 8601 UTC atau null). Kolom ini dihitung dari data akun dan metadata undangan. Kode asli dan hash bersifat privat.

## Tugas piket

| Metode dan path | Akses | Body | Sukses dan isi `data` |
| --- | --- | --- | --- |
| `GET /api/tugas` | Kedua role | — | `200`, daftar tugas |
| `GET /api/tugas/{id}` | Kedua role | — | `200`, detail tugas |
| `POST /api/tugas` | Pengelola | `nama_tugas`, `deskripsi_tugas`, `lokasi_tugas` | `201`, tugas baru |
| `PUT /api/tugas/{id}` | Pengelola | `nama_tugas`, `deskripsi_tugas`, `lokasi_tugas` | `200`, tugas terbaru |
| `DELETE /api/tugas/{id}` | Pengelola | — | `200`, null |

Pada create dan update, semua field wajib berupa string. Nama dan lokasi maksimal 100 karakter per field, deskripsi maksimal 1.000 karakter. Tugas yang masih dipakai jadwal gagal dihapus dengan `409`.

## Jadwal piket

| Metode dan path | Akses | Body | Sukses dan isi `data` |
| --- | --- | --- | --- |
| `GET /api/jadwal` | Kedua role | — | `200`, daftar jadwal sesuai akses |
| `GET /api/jadwal/{id}` | Kedua role | — | `200`, detail jadwal sesuai akses |
| `POST /api/jadwal` | Pengelola | `id_penghuni`, `id_tugas`, `tanggal_piket` | `201`, jadwal baru |
| `PUT /api/jadwal/{id}` | Pengelola | `id_penghuni`, `id_tugas`, `tanggal_piket` | `200`, jadwal terbaru |
| `DELETE /api/jadwal/{id}` | Pengelola | — | `200`, null |

Pada create dan update, semua field dalam tabel wajib. Kedua ID harus berupa integer JSON positif yang merujuk ke record yang ada. `tanggal_piket` menerima tanggal kalender berformat `YYYY-MM-DD` dan disimpan sebagai Senin dari minggu tersebut. Jadwal lama dengan tanggal selain Senin tetap dibaca sebagai bagian dari periode yang sama. Referensi atau field yang tidak valid, termasuk field di luar body yang ditentukan, menghasilkan `422`.

Server menetapkan `created_by` dari sesi pengelola dan status awal `belum_dikerjakan`. `PUT` mempertahankan `created_by`, `created_at`, dan status. Jika bukti sudah tersedia, perubahan penghuni, tugas, atau periode ditolak dengan `409`. Unggahan mengubah status menjadi `menunggu_verifikasi`. Piket berstatus `selesai` setelah pengelola menyetujui bukti.

Pada create dan update, satu penghuni hanya dapat memiliki satu jadwal dalam minggu yang sama (Senin–Minggu, zona `Asia/Jakarta`). Update mengecualikan jadwal yang sedang diedit. Benturan periode mengembalikan `409` dengan pesan konflik.

Pengelola dapat melihat semua jadwal. Daftar penghuni disaring berdasarkan `id_penghuni` dari akun aktif. Detail jadwal milik penghuni lain mengembalikan `404`.

Respons daftar, detail, pembuatan, pembaruan, dan perubahan status mencantumkan ringkasan objek `penghuni`, `tugas`, dan `pengelola` seperti pada contoh JSON.

### Bukti piket

| Metode dan path | Akses | Request | Sukses |
| --- | --- | --- | --- |
| `POST /api/jadwal/{id}/bukti` | Penghuni pemilik | Multipart dengan satu file `bukti_foto` | `201`, jadwal berstatus `menunggu_verifikasi` |
| `GET /api/jadwal/{id}/bukti` | Penghuni pemilik atau pengelola | — | `200`, foto biner `image/jpeg` atau `image/png` |
| `PATCH /api/jadwal/{id}/verifikasi` | Pengelola | `keputusan` (`setujui` atau `tolak`), `versi_bukti`, `catatan_verifikasi` | `200`, jadwal berstatus `selesai` atau `ditolak` |

- Unggah satu foto JPG, JPEG, atau PNG hingga 2 MB (2048 KiB atau 2.097.152 byte). Server memeriksa MIME dan tipe gambar aktual. Penghuni dapat langsung mengunggah saat statusnya `belum_dikerjakan` pada periode Senin–Minggu WIB. Jika statusnya `ditolak`, penghuni dapat mengirim ulang setelah periode berakhir. Unggahan pertama di luar periode dan unggahan saat bukti masih menunggu verifikasi atau sudah disetujui mengembalikan `409`.
- Pengelola memverifikasi bukti berstatus `menunggu_verifikasi` dengan `versi_bukti` dari respons jadwal. Bukti tidak tersedia, versi kedaluwarsa, atau status yang sudah berubah mengembalikan `409`. Catatan maksimal 500 karakter dan wajib diisi saat menolak. Pemilik jadwal dapat membaca catatan penolakan dari `catatan_verifikasi`.
- Respons jadwal mengembalikan `bukti_foto` sebagai URL API relatif atau null. `versi_bukti` disertakan jika ada bukti. Akses foto jadwal orang lain oleh penghuni atau foto yang tidak tersedia mengembalikan `404`. Respons foto memakai `Cache-Control: private, no-store`. Agenda bersama hanya menampilkan ringkasan jadwal.
- Jadwal lama `sedang_dikerjakan` dibaca sebagai `belum_dikerjakan` dan disimpan dengan status tersebut saat jadwal diperbarui. Bukti lama tetap dapat dibuka sesuai hak akses. [Penyimpanan dan kompatibilitas](ARCHITECTURE.md#bukti-piket)

## Kode HTTP

| Kode | Makna |
| --- | --- |
| `200` | Baca, ubah, hapus, atau aksi selesai |
| `201` | Record baru dibuat |
| `400` | Body JSON tidak dapat diparsing |
| `401` | Sesi tidak aktif atau kredensial salah |
| `403` | Role tidak diizinkan |
| `404` | Endpoint atau record tidak ditemukan atau jadwal di luar kepemilikan penghuni |
| `405` | Metode HTTP tidak didukung endpoint |
| `409` | Konflik dengan relasi, status akun saat ini, atau aturan jadwal |
| `419` | Pemeriksaan token CSRF gagal |
| `422` | Input tidak lolos validasi |
| `429` | Batas percobaan terlampaui |
| `500` | Kesalahan internal atau kegagalan penyimpanan, dengan pesan publik generik |
