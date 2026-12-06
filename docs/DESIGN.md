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
| Dashboard Pengelola | Kartu jumlah penghuni, tugas, jadwal minggu ini, dan piket selesai. Tampilkan persentase penyelesaian, jumlah piket belum dikerjakan dan menunggu verifikasi, piket yang bisa dikerjakan, semua jadwal periode berjalan, serta penghuni yang belum terjadwal. Pengelola membuat jadwal dan memverifikasi bukti dari menu Jadwal Piket. |
| Dashboard Penghuni | Periode minggu berjalan di WIB, jumlah jadwal pribadi per status, dan nama tugas, lokasi, rentang tanggal, serta status jadwal minggu ini. Tautan cepat membuka Daftar Tugas, Jadwal Pribadi, dan Riwayat Piket. |
| Data Penghuni | Tabel nama, kamar, telepon, status akun, dan aksi. Pencarian memakai nama atau nomor kamar. Kode enam karakter tampil di dialog penerbitan dengan aksi salin dan informasi masa berlaku. |
| Tugas Piket | Tabel menampilkan nama, deskripsi, dan lokasi. Pengelola dapat mencari pada ketiga kolom serta menambah, mengedit, dan menghapus tugas melalui dialog. Konfirmasi penghapusan menyebut nama tugas dan menampilkan pesan konflik jika tugas dipakai jadwal. Penghuni dapat membaca daftar tugas. |
| Jadwal Piket | Pengelola melihat penghuni, tugas, lokasi, periode, dan status Belum dikerjakan, Menunggu verifikasi, Ditolak, atau Selesai. Form tambah, edit, dan filter periode memakai kalender bulanan dalam popover. Kalender menyorot seluruh minggu Senin–Minggu, termasuk lintas bulan atau tahun. Pilihan menampilkan rentang WIB, misalnya 7–13 Desember 2026. Form edit membuka kembali periode tersimpan. Dialog bukti memuat foto dari API privat. Saat statusnya Menunggu verifikasi, dialog menyediakan persetujuan dan penolakan dengan alasan. |
| Jadwal Pribadi dan Riwayat Piket | Kartu jadwal menampilkan rentang tanggal, status, dan alasan penolakan jika ada. Riwayat memuat periode yang telah berakhir. Kirim bukti tersedia langsung saat status Belum dikerjakan pada periode aktif. Dialog menampilkan pratinjau satu foto JPG, JPEG, atau PNG hingga 2 MB dan pilihan menggantinya sebelum dikirim. Unggahan berhasil menampilkan Menunggu verifikasi dan aksi Lihat bukti. Penghuni dapat mengirim ulang jika ditolak dan melihat status Selesai setelah disetujui. |

## Layout dan interaksi

- Gunakan sidebar untuk navigasi desktop dan panel navigasi yang dapat dibuka dari navbar pada perangkat kecil. Navbar memuat judul halaman dan menu akun. Batasi menu sesuai role.
- Gunakan ulang komponen kartu ringkasan, tabel, form, modal, badge, dan tombol. Pertahankan label kolom dan aksi utama ketika tabel ditampilkan sebagai daftar atau digulir pada layar kecil.
- Tampilkan loading awal, empty state, serta pesan gagal dengan opsi coba lagi untuk operasi baca. Nonaktifkan tombol saat request tulis berlangsung dan pertahankan input saat validasi gagal. Tampilkan pesan per field dan pesan umum dari server jika diperlukan.
- Tampilkan konfirmasi penghapusan dengan nama record dan tampilkan alasan saat penghapusan terhalang relasi. Gunakan teks bersama badge status agar makna dapat dibaca tanpa bergantung pada warna.
- Gunakan label field yang terhubung ke input, fokus keyboard yang terlihat, serta modal yang mengembalikan fokus saat ditutup. Padukan ikon Lucide dengan label atau nama aksesibel untuk aksi.
- Di kalender, tombol panah memindahkan fokus antarhari, Home dan End menuju awal dan akhir minggu, serta Page Up dan Page Down berpindah bulan. Enter atau Spasi memilih periode. Escape menutup kalender dan mengembalikan fokus ke tombol periode.

## Pilihan visual sementara

| Bagian | Pilihan sementara |
| --- | --- |
| Warna | Latar `zinc-50`, permukaan putih, teks `zinc-900`, dan garis netral. |
| Tipografi | Font sistem sans-serif dengan judul semibold dan teks isi sederhana. |
| Komponen | Radius moderat, batas tipis, dan ikon Lucide React. |
| Identitas | Nama PiketYuk dan ikon checklist sementara. Identitas final mengikuti referensi desain. |
