# Kebutuhan produk

PiketYuk mengatur piket kebersihan dalam satu lingkungan kos. Pengelola membuat penugasan berdasarkan penghuni, tugas, dan periode mingguan. Penghuni dapat memeriksa penugasan dan mencatat pengerjaannya.

## Fitur per role

| Fitur | Pengelola | Penghuni |
| --- | --- | --- |
| Autentikasi | Login dan logout dengan akun inisialisasi | Registrasi dengan kode undangan, login, dan logout |
| Dashboard | Ringkasan penghuni, tugas, dan semua status jadwal | Ringkasan status serta jadwal milik sendiri |
| Data penghuni | Tambah, lihat, ubah, hapus, dan terbitkan kode registrasi | — |
| Tugas piket | Tambah, lihat, cari, ubah, hapus | Lihat daftar beserta nama, deskripsi, dan lokasi |
| Jadwal piket | Kelola jadwal, lihat bukti, serta setujui atau tolak dengan alasan | Lihat jadwal sendiri, unggah satu foto bukti, dan kirim ulang jika ditolak |

Backend memeriksa sesi, role, dan kepemilikan. Halaman login digunakan bersama dan pengguna diarahkan sesuai role setelah masuk.

## Alur pengguna

1. **Pengelola** masuk, membuka dashboard, lalu menambahkan data penghuni dan tugas. Pengelola memilih penghuni, tugas, dan periode saat membuat jadwal, kemudian memantau status dan membuka foto bukti.
2. **Registrasi penghuni** dimulai ketika pengelola memverifikasi identitas penghuni, membuat kode enam karakter berawalan `PY`, dan membagikannya secara privat. Kode berlaku tujuh hari dan dapat dipakai sekali. Penghuni mendaftar dengan kode, email, dan kata sandi, lalu masuk lewat halaman login bersama.
3. **Penghuni** melihat jadwal pribadi dan riwayat. Pada jadwal Belum dikerjakan dalam periode aktif, penghuni dapat mengirim langsung satu foto JPG, JPEG, atau PNG hingga 2 MB (2048 KiB) setelah melihat pratinjau. Unggahan berhasil mengubah status menjadi Menunggu verifikasi. Pengelola dan pemilik jadwal dapat membuka foto bukti.
4. **Pengelola** menyetujui bukti untuk menandai piket Selesai atau mengisi alasan untuk menandainya Ditolak. Penghuni dapat membaca alasan dan mengirim ulang bukti yang ditolak. Unggahan ulang terkunci saat bukti masih menunggu verifikasi atau piket telah selesai.

## Aturan penjadwalan

Setiap penghuni dapat memiliki paling banyak satu jadwal per periode Senin–Minggu di zona waktu Asia/Jakarta, meskipun tugas berbeda. Saat jadwal diubah, hitungan mengecualikan jadwal yang sedang diedit. Penghuni mengirim bukti pertama selama periode tersebut. Bukti yang ditolak dapat dikirim ulang setelah periode berakhir.

## Batasan

- Aplikasi mencakup satu kos dengan penjadwalan manual.
- Rancangan teknis mengikuti [panduan proyek](../AGENTS.md). Data dummy hardcoded menjadi sumber awal dan operasi CRUD dirancang memakai file JSON lokal.
- Rancangan awal tugas menggunakan data in-memory. Kesesuaian penyimpanan permanen menggunakan JSON lokal perlu dikonfirmasi kepada dosen.
