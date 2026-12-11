# Roadmap dan checklist

Centang pekerjaan setelah hasilnya diperiksa. Checklist fase berikut adalah rencana kerja.

## Phase 0 — Project Documentation

- [x] Periksa workspace dan lingkup dokumentasi.
- [x] Buat dan tinjau kesembilan file dokumentasi dan konfigurasi Git ignore.
- [x] Verifikasi tautan internal, contoh JSON, 23 endpoint, 4 entitas dan 4 relasi pada sumber Mermaid, serta 27 contoh path Git ignore. Contoh environment dan data dummy lolos pengecualian.
- [x] Catat konfirmasi yang masih terbuka.

Phase 0 selesai berdasarkan pemeriksaan dokumen dan aturan Git ignore. ERD diperiksa pada sumber Mermaid. Pengujian aplikasi dan deployment dijadwalkan pada fase masing-masing. Mulai Phase 1 setelah ada instruksi pengguna.

## Phase 1 — Project Initialization

- [x] Pilih versi stabil dan periksa persyaratan platform untuk dependensi terpasang.
- [x] Inisialisasi Laravel, React Vite, Tailwind CSS, dan dependensi proyek.
- [x] Siapkan contoh environment, middleware `web` untuk API, proxy Vite, dan konfigurasi Laravel tanpa database.
- [x] Verifikasi driver dan penulisan sesi file, baca/tulis cache file, serta eksekusi queue sinkron.
- [x] Jalankan pengujian backend. Hasilnya 2 tes lulus dengan 5 asersi.
- [x] Uji `GET /api/health` langsung dan melalui proxy Vite. Keduanya mengembalikan HTTP 200 dengan `data.status` bernilai `ok`. Uji juga respons JSON 404 melalui proxy.
- [x] Periksa penyajian HTML, transformasi JSX, dan utilitas Tailwind di Vite. Production build berhasil.
- [x] Periksa kedua `.env.example` dan 24 contoh path Git ignore, termasuk lockfile, data dummy, sesi, dan hasil build.

Phase 1 selesai. Mulai Phase 2 setelah ada instruksi pengguna.

## Phase 2 — Backend Development

### Phase 2A — JSON Storage Foundation

- [x] Jalankan ulang kedua tes Phase 1 sebelum memulai implementasi.
- [x] Buat empat seed yang mengikuti ERD dan pisahkan direktori data aktif.
- [x] Buat perintah Artisan untuk melengkapi file yang hilang dengan hash kata sandi dari prompt tersembunyi.
- [x] Implementasikan CRUD internal, alokasi ID, validasi relasi, file locking, dan atomic write di `JsonStorageService`.
- [x] Uji inisialisasi ulang, file hilang dan rusak, konflik relasi, dan dua proses yang menulis bersamaan menggunakan direktori sementara.
- [x] Pastikan Git melacak empat seed dan mengabaikan file runtime beserta file penguncinya.

Phase 2A selesai. Pengujian backend meluluskan 9 tes dengan 60 asersi. Inisialisasi diuji di direktori sementara. Data aktif workspace dibuat saat operator menjalankan perintah secara interaktif.

### Phase 2B — Authentication & Authorization

- [x] Jalankan ulang tes Phase 2A sebelum memulai implementasi.
- [x] Implementasikan penerbitan kode oleh pengelola dan registrasi penghuni yang diverifikasi melalui kode.
- [x] Implementasikan login, sesi file, cookie HttpOnly, CSRF, logout, middleware role, dan rate limiting.
- [x] Uji kedua role, validasi registrasi, klaim kode bersamaan, proteksi CSRF, serta invalidasi sesi dengan JSON dan sesi sementara.
- [x] Uji alur autentikasi melalui proxy Vite dengan cache dan sesi file.

Phase 2B selesai. Pengujian backend meluluskan 19 tes dengan 197 asersi. Uji HTTP melalui Vite meluluskan alur CSRF, login, penerbitan kode, registrasi, pemeriksaan sesi, penolakan role, dan logout.

### Phase 2C — CRUD REST API

- [x] Jalankan ulang tes Phase 2A dan 2B sebelum memulai implementasi.
- [x] Implementasikan CRUD penghuni, tugas, dan jadwal serta perubahan status dengan middleware yang tersedia.
- [x] Validasi atribut, referensi, konflik penghapusan, sinkronisasi nama akun, dan satu jadwal per penghuni per minggu.
- [x] Uji ketiga entitas menggunakan JSON sementara, termasuk hak akses, perubahan status, pergantian minggu, dan penulisan bersamaan.

Phase 2C selesai. Pengujian backend meluluskan 33 tes dengan 382 asersi.

### Phase 2D — Dashboard API

- [x] Implementasikan dashboard untuk kedua role dari satu snapshot JSON dan periode Senin–Minggu di zona Asia/Jakarta.
- [x] Uji statistik, pergantian hari lokal, kepemilikan, agenda tanpa identitas, riwayat, kondisi kosong, dan respons untuk tamu.
- [x] Dokumentasikan kontrak API dan keterbatasan penulisan lintas file JSON.

Phase 2D dan Phase 2 selesai. Seluruh pengujian backend lulus dengan 37 tes dan 435 asersi. Pengujian dashboard menggunakan JSON sementara.

## Phase 3 — Frontend Foundation

### Phase 3A — Frontend Foundation

- [x] Susun folder frontend dan pusatkan Axios pada `VITE_API_URL` dengan proxy `/api`.
- [x] Buat layanan autentikasi, dashboard, penghuni, tugas, dan jadwal sesuai kontrak backend.
- [x] Buat AuthContext, React Router, dan protected routes kedua role dengan tampilan pengujian sederhana.
- [x] Tangani loading, validasi, sesi berakhir, akses ditolak, konflik data, dan pembaruan CSRF setelah `419`.
- [x] Uji alur lewat Chrome dan proxy Vite dengan JSON sementara. Login, registrasi, pemulihan sesi setelah reload, logout, batas role, dan konflik jadwal mingguan berhasil diverifikasi.
- [x] Jalankan `npm run lint`, `npm run build`, dan pengujian backend. Semua lulus dengan 37 tes backend dan 435 asersi.

Phase 3A selesai.

### Phase 3B — UI Foundation

- [x] Buat `DashboardLayout`, `AuthLayout`, navigasi sesuai role, dan komponen UI dengan Tailwind CSS serta Lucide React.
- [x] Hubungkan ringkasan dashboard dan pratinjau baca-saja ke layanan Phase 3A.
- [x] Verifikasi layout di Chrome pada lebar 320, 390, 768, dan 1440 px. Periksa navigasi kedua role, gulir tabel, Escape, pemulihan fokus, serta form dan tombol keluar.
- [x] Jalankan lint, production build, dan pengujian backend. Semua lulus dengan 37 tes backend dan 435 asersi.

Phase 3B selesai. Pilihan visual sementara tercatat di [DESIGN.md](DESIGN.md).

### Phase 3C — Upload Bukti Piket dan Verifikasi

- [x] Tambahkan atribut bukti, unggah privat, akses foto terotorisasi, dan verifikasi pengelola untuk lima status jadwal.
- [x] Lindungi endpoint status lama dan tangani pengiriman ulang, versi bukti, serta penghapusan foto setelah commit.
- [x] Perbarui Dashboard API, service frontend, ERD, kontrak API, dan dokumentasi konfigurasi unggahan.
- [x] Uji tipe dan ukuran aktual, akses antar-role, transisi, pemulihan saat gagal simpan, serta pembersihan file. Verifikasi Git mengabaikan data dan foto runtime.
- [x] Uji unggahan HTTP tepat 5 MiB melalui proxy Vite, pembacaan privat, dan persetujuan pengelola. Jalankan backend test, lint, dan production build.

Phase 3C selesai. Backend meluluskan 43 tes dengan 528 asersi. Lint dan production build lulus. Phase 4 menunggu instruksi.

## Phase 4 — Feature Development

### Phase 4A — Login dan Register

- [x] Lengkapi form login bersama dan registrasi penghuni dengan `AuthLayout`, validasi, loading, pesan per kolom, dan tombol tampilkan kata sandi.
- [x] Gunakan AuthContext dan alur undangan backend untuk login, registrasi, logout, pemulihan sesi, dan pengalihan sesuai role.
- [x] Uji di Chrome dengan data sementara melalui proxy Vite. Login kedua role, registrasi dengan undangan, penolakan kode tidak valid, logout, reload sesi, dan protected routes lulus.
- [x] Jalankan lint dan production build. Verifikasi ulang Phase 3C melalui 43 tes backend dengan 528 asersi.

Phase 4A selesai.

### Phase 4B — Dashboard Pengelola

- [x] Tampilkan empat total utama, persentase penyelesaian, dan jumlah bukti menunggu verifikasi dari Dashboard API.
- [x] Tampilkan jadwal hari ini, jadwal minggu ini, dan penghuni yang belum terjadwal dengan komponen tabel bersama.
- [x] Uji data sementara melalui proxy Vite, layout desktop dan mobile, serta kondisi loading, kosong, dan error dengan percobaan ulang.
- [x] Jalankan lint dan production build.

Phase 4B selesai.

### Phase 4C — Data Penghuni dan Kode Registrasi

- [x] Tampilkan status akun, pencarian, detail, tambah, edit, dan hapus penghuni dengan pesan konflik relasi.
- [x] Terbitkan, salin, dan buat ulang kode berawalan `PY`. Simpan HMAC di JSON, catat pemakaian sekali, dan batasi percobaan.
- [x] Sesuaikan form registrasi dan uji kode baru, kode lama, kedaluwarsa, pemakaian ulang, dan hak akses.
- [x] Uji alur CRUD dan registrasi di Chrome pada desktop dan mobile dengan data sementara. Backend meluluskan 45 tes dan 573 asersi. Lint dan production build lulus.

Phase 4C selesai.

### Phase 4D — Revisi & Tugas Piket

- [x] Verifikasi format kode registrasi enam karakter, penyimpanan HMAC, masa berlaku tujuh hari, pemakaian sekali, pembatalan saat dibuat ulang, dan hak akses penerbitan.
- [x] Tambahkan batas registrasi global 300 percobaan per 24 jam. Verifikasi batas per IP, batas global per menit dan per 24 jam, serta penolakan login pengelola dengan kata sandi salah (`401`).
- [x] Hubungkan halaman Tugas Piket ke API untuk melihat nama, deskripsi, dan lokasi. Pengelola dapat mencari, menambah, mengedit, dan menghapus. Penghuni dapat membaca daftar.
- [x] Validasi isian dan tampilkan konfirmasi penghapusan, pesan konflik `409`, indikator pemuatan, kondisi kosong, dan pesan gagal memuat dengan opsi coba lagi.
- [x] Uji di Edge melalui proxy Vite dan JSON sementara. CRUD, pencarian, validasi, konflik jadwal, hak akses, login, registrasi, serta tampilan desktop dan layar 360 px lulus.
- [x] Jalankan `php artisan test`, `npm.cmd run lint`, dan `npm.cmd run build`. Semua lulus dengan 46 tes backend dan 909 asersi.

Phase 4D selesai.

### Phase 4E — Jadwal & Verifikasi

- [x] Tampilkan jadwal pengelola per minggu (Senin–Minggu, Asia/Jakarta) dengan lokasi, navigasi minggu, filter tanggal dan status, serta kondisi memuat, kosong, dan gagal.
- [x] Hubungkan form tambah dan edit ke pilihan penghuni dan tugas dari API. Terapkan validasi, konfirmasi hapus, dan tampilkan konflik `409` dari aturan jadwal mingguan.
- [x] Tampilkan foto dari endpoint privat. Gunakan versi bukti saat menyetujui atau menolak, validasi alasan penolakan, dan sediakan pemuatan ulang jadwal ketika bukti sudah berubah.
- [x] Uji CRUD, filter, konflik lintas tahun, akses foto berdasarkan sesi dan kepemilikan, versi bukti usang, persetujuan, dan penolakan di Edge melalui proxy Vite dengan data sementara. Tampilan desktop dan mobile 360 px lulus.
- [x] Jalankan `php artisan test`, `npm.cmd run lint`, dan `npm.cmd run build`. Semua lulus dengan 46 tes backend dan 909 asersi.

Phase 4E selesai.

### Phase 4F — Halaman Penghuni

- [x] Hubungkan dashboard ke ringkasan pribadi dan jadwal minggu ini. Sediakan tautan ke tugas, jadwal pribadi, dan riwayat.
- [x] Tampilkan jadwal pribadi dan riwayat. Hubungkan aksi mulai piket, pratinjau dan penggantian foto, unggah multipart, status verifikasi, alasan penolakan, serta kirim ulang.
- [x] Samakan batas satu foto JPG, JPEG, atau PNG hingga 2 MB pada frontend, backend, dan dokumentasi. Uji ukuran tepat 2.097.152 byte, penolakan satu byte di atas batas, dan penolakan format yang tidak didukung.
- [x] Uji alur di Edge pada desktop 1440 px dan mobile 360 px melalui proxy Vite dengan data sementara. Verifikasi kondisi kosong, percobaan ulang, pencegahan pengiriman ganda, penolakan, pengiriman ulang, persetujuan, dan akses privat berdasarkan kepemilikan.
- [x] Jalankan `php artisan test`, `npm.cmd run lint`, dan `npm.cmd run build`. Semua lulus dengan 46 tes backend dan 908 asersi.

Phase 4F selesai.

## Phase 5 — Integration & Testing

- [x] Uji alur penuh melalui UI dan REST API, dari penerbitan kode dan registrasi sampai persetujuan bukti pengganti serta pencocokan dashboard dan riwayat.
- [x] Uji CSRF dan sesi melalui HTTP, pembatasan role dan kepemilikan, rate limiting, konflik relasi, serta batas dan privasi bukti.
- [x] Uji penulisan bersamaan, kegagalan penyimpanan, dan integritas JSON serta foto setelah restart lokal.
- [x] Uji halaman dan dialog pada 1440, 1280, 768, 390, dan 360 px. Perbaiki fokus saat dialog ditutup setelah tabel dimuat ulang, lalu verifikasi ulang.
- [x] Bandingkan cakupan Phase 4E dan 4F. Jalankan `php artisan test`, `npm.cmd run lint`, dan `npm.cmd run build`. Backend lulus 46 tes dengan 909 asersi. Lint dan build lulus.

Phase 5 selesai. [Skenario, hasil aktual, dan batas pengujian](TESTING.md).

### Revisi periode piket

- [x] Gunakan rentang Senin–Minggu WIB pada form, filter, tabel, dashboard, jadwal pribadi, dan riwayat. Simpan awal periode ke `tanggal_piket` saat membuat atau mengedit jadwal. Tafsirkan tanggal lama sesuai minggu asalnya tanpa migrasi JSON.
- [x] Verifikasi batas pergantian minggu WIB, konflik satu jadwal per penghuni, riwayat setelah periode berakhir, dan penolakan aksi di luar periode. Uji persetujuan, penolakan, dan pengiriman ulang setelah periode berakhir.
- [x] Uji di Edge dengan data sementara. Tambah, edit, filter, dan konflik periode lulus. Tampilan jadwal pribadi dan riwayat pada lebar 360 px serta pembacaan jadwal lama lulus.
- [x] Jalankan `php artisan test`, `npm.cmd run lint`, dan `npm.cmd run build`. Backend lulus 48 tes dengan 933 asersi. Lint dan build lulus.

### Kalender periode piket

- [x] Ganti pilihan periode dengan kalender bulanan popover pada form tambah, edit, dan filter. Sorot satu minggu penuh dan tampilkan rentangnya setelah pemilihan.
- [x] Uji di Edge memakai data sementara pada lebar 1440, 360, dan 320 px. Navigasi keyboard, penutupan popover, kembalinya fokus, bukaan periode tersimpan, dan pemilihan lintas bulan serta tahun lulus.
- [x] Verifikasi aturan periode dan kompatibilitas jadwal lama melalui `php artisan test` dengan 48 tes dan 933 asersi. Lint dan production build lulus.

### Penyederhanaan alur pengerjaan piket

- [x] Hapus aksi Mulai Piket dan endpoint perubahan status. Jadwal, riwayat, dashboard, dan filter memakai Belum dikerjakan, Menunggu verifikasi, Ditolak, dan Selesai. Penghuni langsung mengirim bukti dan pengelola dapat menyetujui atau menolak dengan alasan.
- [x] Uji kompatibilitas jadwal lama. `sedang_dikerjakan` dibaca sebagai `belum_dikerjakan` dan dinormalisasi saat record diperbarui. Pemeriksaan baca-saja tidak menemukan status tersebut pada data aktif. Hash JSON tetap sama dan foto privat jadwal Menunggu verifikasi tetap tersedia.
- [x] Uji hak akses, verifikasi versi bukti, validasi foto, batas minggu WIB, pengiriman ulang setelah penolakan, penolakan unggahan ganda, pemulihan kegagalan simpan, dan akses bukti lama. Suite `php artisan test` lulus dengan 51 tes dan 966 asersi.
- [x] Uji di Edge pada lebar 360 px untuk penghuni dan 1440 px untuk pengelola dengan data sementara. Penghuni mengganti pratinjau, mengirim bukti langsung, menerima alasan penolakan, mengirim ulang, dan melihat status Selesai setelah pengelola menyetujui bukti. Pengelola dapat memfilter empat status dan membuka foto privat. `npm.cmd run lint` dan `npm.cmd run build` lulus.

## Phase 6 — AWS Deployment

- [ ] Siapkan EC2 Linux, konfigurasi server, Nginx, dan skrip Bash pemantauan.
- [ ] Deploy Laravel dan React, lalu uji melalui Public IP.
- [ ] Dokumentasikan pengujian dan bersihkan resource setelah tugas selesai.

## Konfirmasi terbuka

- Dosen perlu mengonfirmasi penggunaan JSON lokal permanen mengingat rancangan awal memakai data in-memory.
- Referensi desain dari pengguna diperlukan sebelum menetapkan token visual.
- Ketentuan AWS, termasuk durasi demo dan cleanup, dikonfirmasi sebelum Phase 6.
