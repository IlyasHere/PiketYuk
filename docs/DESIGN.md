# Panduan UI dan UX

Antarmuka dirancang modern, bersih, minimalis, responsif, dan berbahasa Indonesia. Gunakan struktur yang konsisten supaya penghuni cepat menemukan jadwal dan pengelola dapat bekerja dari daftar data.

## Fondasi sementara Phase 3B

- `DashboardLayout` memuat sidebar, navbar dengan tombol keluar, dan konten halaman. Mulai lebar 1024 px sidebar tampil tetap. Di bawahnya, tombol menu membuka panel yang dapat ditutup dengan Escape atau setelah memilih tautan.
- Sidebar pengelola memuat Dashboard, Data Penghuni, Tugas Piket, dan Jadwal Piket. Sidebar penghuni memuat Dashboard, Tugas Piket, Jadwal Piket, dan Riwayat Piket.
- `AuthLayout` menyediakan satu kartu untuk form login dan registrasi yang sudah tersambung ke sesi Phase 3A.
- Komponen umum di `frontend/src/components/ui/` meliputi Button, Input, Card, Table, Badge, dan Modal. Tabel dapat digulir secara horizontal pada layar sempit. Status tetap ditampilkan sebagai teks.

## Rencana halaman fitur

| Halaman | Isi dan tindakan utama |
| --- | --- |
| Login | Form email dan kata sandi bersama untuk semua pengguna. Sediakan tautan registrasi penghuni. |
| Register | Form kode undangan, email, kata sandi, dan konfirmasi. Setelah berhasil, arahkan ke login dengan pesan konfirmasi. |
| Dashboard Pengelola | Kartu jumlah penghuni, tugas, jadwal minggu ini, dan piket selesai. Tampilkan persentase penyelesaian, jumlah bukti menunggu verifikasi, jadwal hari ini dan minggu ini, serta penghuni yang belum terjadwal. Pengelola membuat jadwal dari menu Jadwal Piket. |
| Dashboard Penghuni | Periode minggu berjalan di WIB, jumlah jadwal pribadi per status, dan nama tugas, lokasi, tanggal, serta status jadwal minggu ini. Tautan cepat membuka Daftar Tugas, Jadwal Pribadi, dan Riwayat Piket. |
| Data Penghuni | Tabel nama, kamar, telepon, status akun, dan aksi. Pencarian memakai nama atau nomor kamar. Kode enam karakter tampil di dialog penerbitan dengan aksi salin dan informasi masa berlaku. |
| Tugas Piket | Tabel menampilkan nama, deskripsi, dan lokasi. Pengelola dapat mencari pada ketiga kolom serta menambah, mengedit, dan menghapus tugas melalui dialog. Konfirmasi penghapusan menyebut nama tugas dan menampilkan pesan konflik jika tugas dipakai jadwal. Penghuni dapat membaca daftar tugas. |
| Jadwal Piket | Pengelola melihat penghuni, tugas, lokasi, tanggal, dan status untuk periode Senin–Minggu (WIB). Panah berpindah minggu, filter tanggal memilih hari dan minggu, serta filter status membatasi hasil. Tambah, edit, hapus, dan verifikasi tersedia melalui dialog. Foto dimuat dari API privat. Pengelola dapat menyetujui atau menolak bukti yang menunggu verifikasi setelah foto tampil. Catatan wajib saat penolakan. |
| Jadwal Pribadi dan Riwayat Piket | Penghuni melihat seluruh jadwal miliknya di Jadwal Piket. Riwayat memuat jadwal sebelum hari ini menurut waktu Jakarta. Mulai piket tersedia saat belum dikerjakan. Dialog menampilkan pratinjau satu foto JPG, JPEG, atau PNG hingga 2 MB dan memungkinkan penggantian pilihan sebelum dikirim. Setelah verifikasi, kartu menampilkan status terbaru dan alasan penolakan jika ada. Penghuni dapat membuka foto yang dikirim dari endpoint privat, mengirim ulang bukti yang ditolak, dan memuat ulang daftar untuk melihat perubahan status. |

## Layout dan interaksi

- Gunakan sidebar untuk navigasi desktop dan panel navigasi yang dapat dibuka dari navbar pada perangkat kecil. Navbar memuat judul halaman dan menu akun. Batasi menu sesuai role.
- Gunakan ulang komponen kartu ringkasan, tabel, form, modal, badge, dan tombol. Pertahankan label kolom dan aksi utama ketika tabel ditampilkan sebagai daftar atau digulir pada layar kecil.
- Tampilkan loading awal, empty state, serta pesan gagal dengan opsi coba lagi untuk operasi baca. Nonaktifkan tombol saat request tulis berlangsung dan pertahankan input saat validasi gagal. Tampilkan pesan per field dan pesan umum dari server jika diperlukan.
- Tampilkan konfirmasi penghapusan dengan nama record dan tampilkan alasan saat penghapusan terhalang relasi. Gunakan teks bersama badge status agar makna dapat dibaca tanpa bergantung pada warna.
- Gunakan label field yang terhubung ke input, fokus keyboard yang terlihat, serta modal yang mengembalikan fokus saat ditutup. Padukan ikon Lucide dengan label atau nama aksesibel untuk aksi.

## Pilihan visual sementara

| Bagian | Pilihan sementara |
| --- | --- |
| Warna | Latar `zinc-50`, permukaan putih, teks `zinc-900`, dan garis netral. |
| Tipografi | Font sistem sans-serif dengan judul semibold dan teks isi sederhana. |
| Komponen | Radius moderat, batas tipis, dan ikon Lucide React. |
| Identitas | Nama PiketYuk dan ikon checklist sementara. Identitas final mengikuti referensi desain. |
