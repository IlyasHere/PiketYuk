# Hasil pengujian Phase 5

Catatan ini mendokumentasikan alur yang diuji pada Phase 5. Hasil pengujian unggah langsung dan verifikasi setelah revisi tercatat pada [roadmap](TASKS.md#penyederhanaan-alur-pengerjaan-piket).

Uji integrasi dijalankan pada 30 November 2026 dengan Edge 158, PHP 8.4.28, dan Node.js 25.9.0. Browser mengakses Laravel melalui proxy Vite pada loopback. Pengujian memakai akun dummy, JSON, sesi, cache, dan foto yang disimpan di direktori sementara. Pemeriksaan build juga memakai Vite Preview lokal.

## Alur aplikasi

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- |
| Login dan kelola penghuni | Pengelola masuk, memvalidasi form, menambah, mencari, membuka detail, mengedit, dan membuat kode untuk penghuni baru. | Kata sandi salah tampil sebagai pesan `401`. Data baru dan hasil edit tampil. Kode enam karakter hanya terlihat di dialog saat diterbitkan. | Lulus |
| Registrasi dan login penghuni | Kode valid membuat akun penghuni. Akun baru dapat membuka dashboard dan halaman pribadi. | Registrasi mengarahkan ke login. Dashboard, jadwal, dan riwayat menampilkan keadaan kosong sebelum penugasan. | Lulus |
| Kelola tugas dan jadwal | Pengelola dapat menambah, mengedit, memfilter atau mencari, serta menghapus data yang tidak ditahan oleh relasi. | Tugas dan jadwal dipakai dalam alur utama. Edit serta hapus jadwal, tugas, dan penghuni sementara menghasilkan perubahan yang sesuai. | Lulus |
| Mulai piket dan kirim bukti | Pemilik jadwal dapat memulai piket, mengganti pratinjau, dan mengirim satu foto. | Status berubah menjadi Sedang dikerjakan lalu Menunggu verifikasi. Pratinjau lama dilepas. Kegagalan unggah simulasi mempertahankan foto pilihan dan dua klik hanya memicu satu request selama pengiriman berlangsung. | Lulus |
| Tolak dan kirim ulang | Pengelola melihat foto privat dan wajib mengisi alasan penolakan. Penghuni membaca alasan lalu dapat mengirim ulang. | Alasan kosong ditolak. Alasan yang disimpan tampil di jadwal penghuni. Unggahan ulang mengosongkan alasan lama dan menghasilkan versi bukti baru. | Lulus |
| Setujui dan cocokkan hasil | Persetujuan pengelola mengubah status menjadi Selesai. Ringkasan dan data historis sesuai dengan tanggal serta kepemilikan. | Kedua dashboard mencatat satu piket selesai pada minggu berjalan. Riwayat penghuni dan minggu lampau di halaman jadwal pengelola menampilkan jadwal historis yang disetujui. | Lulus |

## Hak akses, validasi, dan integritas

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- |
| Sesi dan CSRF melalui HTTP | Refresh mempertahankan sesi. Logout membatalkan sesi lama. Request tulis tanpa metadata origin dan tanpa token sesi yang valid ditolak. | Refresh mempertahankan sesi pengelola dan penghuni. Setelah logout, cookie lama mendapat `401`. Uji tanpa token menghasilkan `419`. Pada uji pemulihan CSRF, isian edit tetap ada dan pengiriman ulang berhasil. | Lulus |
| Kode registrasi dan rate limiting | Kode salah, kedaluwarsa, atau terpakai ditolak. Percobaan berlebih dibatasi. | Ketiga kasus mendapat `422`. Kedaluwarsa diuji dengan memundurkan batas waktu pada data sementara. Uji HTTP mendapat `429` dengan `Retry-After`. Tes Laravel juga memeriksa batas login, penerbitan kode, dan registrasi global. | Lulus |
| Akses tamu dan antar-role | Tamu tidak dapat membaca data yang dilindungi. Penghuni tidak boleh mengelola data atau memverifikasi foto sendiri. Pemilik lain tidak dapat membaca atau mengubah jadwal maupun bukti. | Tamu mendapat `401`, aksi pengelola dari penghuni mendapat `403`, dan akses lintas kepemilikan mendapat `404`. Percobaan menetapkan Selesai melalui endpoint status mendapat `422`. | Lulus |
| Konflik jadwal dan relasi | Jadwal kedua untuk penghuni yang sama dalam minggu yang sama, penghapusan data yang masih terhubung, dan verifikasi versi foto usang ditolak. | Duplikasi jadwal, penghapusan tugas atau penghuni yang masih berelasi, dan keputusan atas versi usang mendapat `409`. Form menampilkan pesan konflik. | Lulus |
| Format dan batas foto | JPG, JPEG, atau PNG hingga 2.097.152 byte diterima. Format lain dan kelebihan satu byte ditolak. | Browser menolak GIF dan ukuran di atas batas. Backend menolak GIF yang diklaim PNG dan ukuran 2.097.153 byte dengan `422`. Bukti tepat 2.097.152 byte diterima dan dibaca kembali oleh pemilik dengan ukuran yang sama. | Lulus |
| File privat dan kredensial | JSON, file environment, dan foto tidak tersaji sebagai file publik. Akses bukti resmi memeriksa sesi serta kepemilikan. | URL file langsung di Laravel menghasilkan `404`. Origin Vite menolak permintaan atau mengirim shell HTML aplikasi. Endpoint bukti mengirim foto untuk sesi berhak dengan `Cache-Control: private, no-store`. Git mengabaikan environment dan data runtime. | Lulus |
| Penulisan bersamaan, kegagalan, dan restart | ID tetap unik, klaim kode dan jadwal mingguan konsisten, serta JSON dan bukti tetap utuh. | Tes dua proses lulus untuk alokasi ID, klaim kode, dan konflik minggu. Simulasi kegagalan penyimpanan membersihkan foto baru tanpa mengubah jadwal. Setelah proses Laravel lokal dijalankan ulang, empat JSON dan foto memiliki checksum yang sama dan sesi aktif tetap berfungsi. | Lulus |

## Antarmuka dan build

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- |
| Lebar 1440, 1280, 768, 390, dan 360 px | Halaman, form, dan dialog berada di dalam viewport. Navigasi dan aksi tabel tetap dapat dijangkau. | Edge meluluskan 50 kombinasi halaman dan lebar serta 31 pemeriksaan dialog dan menu. Halaman tidak bergulir horizontal. Tabel yang lebar bisa digulir di dalam wadah hingga aksi terakhir. | Lulus |
| Status UI dan konsol | Loading, kondisi kosong, pesan validasi, konfirmasi, sukses, dan pemulihan error dapat digunakan tanpa error aplikasi. | Uji memeriksa pesan status, aksi Coba lagi setelah `503` simulasi, konfirmasi hapus, dan Escape. Konsol tidak mencatat exception JavaScript atau error aplikasi. Respons gagal pada request browser sesuai dengan skenario negatif. | Lulus |
| Backend, lint, dan build produksi | Suite backend, lint frontend, dan kompilasi produksi lulus. Build dapat dibuka dari URL langsung. | `php artisan test` lulus dengan 46 tes dan 909 asersi. `npm.cmd run lint` dan `npm.cmd run build` berhasil. Vite Preview menyajikan aset build, meneruskan API, dan mengarahkan tamu ke login, serta mempertahankan sesi pengelola dan penghuni saat dashboard dimuat ulang. | Lulus |

## Bug dan cakupan regresi

- Fokus keyboard jatuh ke `body` setelah penerbitan kode memuat ulang tabel dan menghapus tombol pembuka dialog. `Modal.jsx` kini memindahkan fokus ke konten utama saat fokus kembali ke `body`. Uji ulang memastikan fokus menuju konten utama setelah penerbitan kode dan tetap kembali ke tombol pembuka ketika dialog detail ditutup dengan Escape.
- Phase 4E mencatat 46 tes dan 909 asersi. Phase 4F mencatat 46 tes dan 908 asersi karena pemeriksaan error struktur unggahan terlalu besar diganti dengan pemeriksaan pesan spesifik pada `errors.bukti_foto.0`. Respons `422`, penerimaan tepat di batas, dan pemeriksaan penyimpanan tetap tercakup. Phase 5 menambah asersi bahwa status tetap `belum_dikerjakan` setelah unggahan ditolak.
- Matriks responsif dijalankan di Edge dengan emulasi viewport. Pemeriksaan build dilakukan secara lokal. Pengujian Nginx, HTTPS, dan AWS tetap berada dalam lingkup deployment.
