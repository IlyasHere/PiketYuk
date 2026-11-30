# Kebutuhan produk

PiketYuk mengatur piket kebersihan dalam satu lingkungan kos. Pengelola membuat penugasan berdasarkan penghuni, tugas, dan tanggal. Penghuni dapat memeriksa penugasan dan mencatat pengerjaannya.

## Fitur per role

| Fitur | Pengelola | Penghuni |
| --- | --- | --- |
| Autentikasi | Login dan logout dengan akun inisialisasi | Registrasi dengan kode undangan, login, dan logout |
| Dashboard | Ringkasan penghuni, tugas, dan semua status jadwal | Ringkasan status serta jadwal milik sendiri |
| Data penghuni | Tambah, lihat, ubah, hapus, dan terbitkan kode registrasi | — |
| Tugas piket | Tambah, lihat, cari, ubah, hapus | Lihat daftar beserta nama, deskripsi, dan lokasi |
| Jadwal piket | Kelola jadwal, lihat bukti, serta setujui atau tolak bukti | Lihat jadwal sendiri, ubah status awal, unggah foto, dan kirim ulang bukti yang ditolak |

Backend memeriksa sesi, role, dan kepemilikan. Halaman login digunakan bersama dan pengguna diarahkan sesuai role setelah masuk.

## Alur pengguna

1. **Pengelola** masuk, membuka dashboard, lalu menambahkan data penghuni dan tugas. Pengelola memilih penghuni, tugas, dan tanggal saat membuat jadwal, kemudian memantau atau memperbarui status.
2. **Registrasi penghuni** dimulai ketika pengelola memverifikasi identitas penghuni, membuat kode enam karakter berawalan `PY`, dan membagikannya secara privat. Kode berlaku tujuh hari dan dapat dipakai sekali. Penghuni mendaftar dengan kode, email, dan kata sandi, lalu masuk lewat halaman login bersama.
3. **Penghuni** melihat jadwal pribadi dan riwayat, lalu dapat memulai piket serta mengunggah satu foto JPG, JPEG, atau PNG hingga 2 MB (2048 KiB). Status berubah menjadi `menunggu_verifikasi`. Pengelola menyetujui bukti untuk menyelesaikan jadwal atau menolaknya dengan catatan. Penghuni dapat membaca alasan penolakan dan mengirim ulang foto.

## Aturan penjadwalan

Setiap penghuni dapat memiliki paling banyak satu jadwal dari Senin hingga Minggu pada minggu yang sama di zona waktu Asia/Jakarta, meskipun tugas atau tanggal berbeda. Saat jadwal diubah, hitungan mengecualikan jadwal yang sedang diedit.

## Batasan

- Aplikasi mencakup satu kos dengan penjadwalan manual.
- Rancangan teknis mengikuti [panduan proyek](../AGENTS.md). Data dummy hardcoded menjadi sumber awal dan operasi CRUD dirancang memakai file JSON lokal.
- Rancangan awal tugas menggunakan data in-memory. Kesesuaian penyimpanan permanen menggunakan JSON lokal perlu dikonfirmasi kepada dosen.
