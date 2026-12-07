# Panduan pengembangan PiketYuk

- Kerjakan fase yang diminta. Perubahan stack atau struktur memerlukan persetujuan. Baca dokumen yang relevan saja dan hindari perubahan di luar lingkup.
- Tulis kode sederhana dan modular. Pisahkan tampilan, logika bisnis, serta penyimpanan. Gunakan nama yang jelas, fungsi dengan satu tanggung jawab, dan komponen bersama ketika ada pemakaian ulang. Hindari duplikasi, kondisi bertingkat, fungsi panjang, dan abstraksi yang belum diperlukan.
- Ikuti konvensi Laravel dan React. Gunakan PascalCase untuk komponen React dan camelCase untuk variabel serta fungsi JavaScript. Berikan komentar singkat pada logika yang sulit dipahami.
- Gunakan Bahasa Indonesia untuk antarmuka dan dokumentasi. Periksa autentikasi, role, kepemilikan, dan validasi data di backend.
- Gunakan REST API dan pertahankan JSON lokal serta file session untuk pengembangan. Opsi deployment Vercel dan Neon yang disetujui memakai PostgreSQL untuk data, sesi, cache, dan foto privat; jangan gunakan Eloquent untuk penyimpanan aplikasi, TypeScript, Redux, Redis, Docker, atau microservices.
- Jaga kredensial, private key, file environment, dan data runtime di luar Git. Simpan hanya contoh konfigurasi dan data dummy yang aman.
- Verifikasi hasil sebelum mencentang pekerjaan di [TASKS.md](docs/TASKS.md). Bedakan rencana, implementasi, dan hasil pengujian.

## Indeks

- [README](README.md) untuk gambaran proyek dan rencana menjalankan aplikasi.
- [PRD](docs/PRD.md) untuk fitur, role, alur, dan lingkup.
- [ARCHITECTURE](docs/ARCHITECTURE.md) untuk struktur, penyimpanan, relasi, dan autentikasi.
- [API](docs/API.md) untuk kontrak dan hak akses endpoint.
- [DESIGN](docs/DESIGN.md) untuk halaman, komponen, dan kebutuhan interaksi.
- [TASKS](docs/TASKS.md) untuk roadmap, status, dan verifikasi.
- [DEPLOYMENT](docs/DEPLOYMENT.md) untuk rencana AWS EC2, pemantauan, dan pembersihan.
