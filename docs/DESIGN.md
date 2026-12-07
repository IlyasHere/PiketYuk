# Panduan UI dan UX

Antarmuka dirancang modern, bersih, minimalis, responsif, dan berbahasa Indonesia. Gunakan struktur yang konsisten supaya penghuni cepat menemukan jadwal dan pengelola dapat bekerja dari daftar data.

## Fondasi Phase 5B

- `DashboardLayout` memuat sidebar biru, navbar dengan tombol keluar, dan konten halaman. Mulai lebar 1024 px sidebar tampil tetap. Di bawahnya, tombol menu membuka panel yang dapat ditutup dengan Escape atau setelah memilih tautan. Konten memakai surface putih, border slate tipis, dan aksen biru.
- Sidebar pengelola memuat Dashboard, Data Penghuni, Tugas Piket, dan Jadwal Piket. Sidebar penghuni memuat Dashboard, Tugas Piket, Jadwal Piket, dan Riwayat Piket.
- `AuthLayout` memakai panel identitas biru dan panel formulir pada desktop. Pada layar kecil, formulir menjadi satu kartu dengan identitas di bagian atas.
- Komponen umum di `frontend/src/components/ui/` meliputi Button, Input, Card, Table, Badge, dan Modal. Tabel tampil sebagai kartu berlabel pada layar sempit. Pada layar lebih besar, tabel yang melebar menampilkan penggeser horizontal di bawahnya. Status tetap ditampilkan sebagai teks dan badge berwarna yang konsisten.

## Design system Phase 5B

- **Warna:** primary `#2563EB`, secondary `#0D9488`, tertiary `#10B981`, neutral `#64748B`; background `#F8FAFC`, surface `#FFFFFF`, teks utama `#0F172A`, border `#E2E8F0`.
- **Tipografi:** Inter sebagai font utama dengan fallback system sans-serif; heading halaman 24–28 px, heading section 18–20 px, body 14–16 px, caption 12 px.
- **Komponen:** radius 8–12 px untuk kontrol dan 12–16 px untuk kartu/modal, border slate tipis, shadow ringan, tombol tinggi minimum 44 px, dan focus ring primary yang terlihat.
- **Status piket:** Belum dikerjakan `#F1F5F9/#475569`, Menunggu verifikasi `#FEF3C7/#92400E`, Ditolak `#FEE2E2/#B91C1C`, Selesai `#D1FAE5/#047857`. Label status tidak berubah.
- **Responsif:** sidebar desktop mulai 1024 px, menu modal pada mobile, tabel berubah menjadi kartu berlabel hingga 640 px, kartu dan modal dibatasi viewport, serta layout memakai grid/flex yang dapat menyusut sampai 320 px.

Perubahan Phase 5B hanya menyentuh presentasi pada `frontend/src/index.css`, komponen UI/common, layout, dan halaman. API, routing, context, service, utilitas, validasi, dan perilaku fitur dipertahankan.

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
| Warna | Latar `#F8FAFC`, permukaan putih, teks `#0F172A`, primary `#2563EB`, dan garis `#E2E8F0`. |
| Tipografi | Inter dengan fallback system sans-serif, hierarki heading dan body yang konsisten. |
| Komponen | Radius moderat, border tipis, shadow ringan, dan ikon Lucide React. |
| Identitas | Nama PiketYuk dengan ikon checklist dan aksen primary biru. |
