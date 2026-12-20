# Demonstrasi dan latihan tanya jawab

**Yandri Utama · 25781025 · Manajemen Informatika 3A**

## Persiapan sebelum berbagi layar

1. Buka http://127.0.0.1:8085 dan masuk dengan akun petugas. Jika belum aktif, jalankan MULAI.bat. Pastikan terminal tetap terbuka.
2. Buka editor di public/index.php, src/ai.php dan public/assets/app.js. Tutup file sandi, konfigurasi lokal, percakapan Zoom dan semua respons login. Bagikan hanya jendela yang diperlukan.
3. Gunakan data latihan. Saat presentasi berlangsung, ambil screenshot asli dengan Win + Shift + S. Gambar aplikasi di README hanya pratinjau.
4. Sebelum batas waktu commit, cek git status dan git log -1. Publikasikan hanya setelah menentukan repositori tujuan dan akses dosen. Periksa akses dengan akun yang sesuai sebelum menyerahkan URL.

## Alur demo sekitar empat menit

| Waktu | Yang dilakukan | Yang dijelaskan |
|---|---|---|
| 0:00–0:30 | Tunjukkan menu Antrean, Pasien dan Riwayat | Petugas menggantikan buku catatan. Hanya pengguna yang masuk bisa membuka data. |
| 0:30–1:00 | Di Pasien cari Milo, lalu 080000000001 | Ada dua Milo dengan pemilik berbeda. Nomor HP menyaring hasil. Klik Milo milik Ayu untuk melihat tanggal, keluhan dan status sebelumnya. |
| 1:00–1:40 | Daftar kunjungan → Tambah pasien baru. Contoh Kiki, kucing, 1 tahun 4 bulan, pemilik Rani, 081234567800. Tulis “Sejak kemarin lemas dan tadi pagi muntah.” | Umur disimpan sebagai 16 bulan. Pasien dan kunjungan dipisah agar satu pasien bisa punya banyak riwayat. |
| 1:40–2:10 | Klik Ringkas dengan AI. Bila berhasil, periksa kalimatnya, centang jika tepat dan tentukan urgensi sendiri. Jika gagal, tunjukkan pesan dan lanjutkan manual. | Model mengusulkan pengamatan dan urgensi. Backend mengecek hasil. Petugas memutuskan. Jika layanan belum siap, sampaikan kondisi sebenarnya. |
| 2:10–2:50 | Untuk menguji antrean, beri Kiki urgensi sedang, lalu klik barisnya dan ubah menjadi darurat. Periksa urutan. | Kiki awalnya di belakang pasien rendah yang datang lebih dulu. Setelah koreksi, Kiki naik ke kelompok darurat, setelah Luna yang lebih awal. Perubahan status tidak mengganti waktu datang. |
| 2:50–3:20 | Ubah ke diperiksa lalu selesai. Cari Kiki di Riwayat. Buat satu kunjungan tambahan dan batalkan. | Selesai dan batal hilang dari antrean. Keduanya masih terlihat di riwayat. |
| 3:20–4:00 | Tunjukkan ENDPOINT.md, database.sql dan hasil pengujian | Beri contoh relasi hewan_id dengan hewan.id, aturan pengurutan dan pengujian DELETE yang harus menghasilkan 405. |

## Jika ditanya dosen

**Mengapa tidak mengurutkan langsung berdasarkan urgensi?**

Rendah dan sedang wajib satu kelompok. Ekspresi SQL `(k.urgensi='darurat') DESC` menghasilkan satu untuk darurat dan nol untuk yang lain. Sesudah itu `datang ASC, id ASC` menjaga urutan kedatangan.

**Kenapa perubahan dilakukan lewat PATCH?**

Hanya bagian yang berubah dikirim, misalnya status. Keluhan dan waktu datang tetap. UPDATE memakai id dan versi. Jika petugas lain lebih dahulu menyimpan, kondisi versi tidak cocok dan server menjawab 409.

**Apa bedanya 401, 403 dan 422?**

401 terjadi saat sesi tidak ada atau kredensial salah. 403 saat sesi tersedia tetapi token CSRF tidak cocok. 422 saat JSON dapat dibaca namun isinya tidak valid. Contohnya urgensi di luar pilihan.

**Di mana data disimpan?**

Tabel petugas menyimpan hash kata sandi. Tabel hewan menyimpan identitas hewan dan pemilik. Tabel kunjungan menyimpan relasi pasien dan petugas, keluhan, ringkasan yang disetujui, urgensi, status, versi dan waktu. Lihat database.sql. Pada HeidiSQL pilih koneksi MySQL 127.0.0.1 port 3316, pengguna klinik, sandi lokal dari .runtime/db.key. Jangan tampilkan sandi.

```sql
SELECT k.id, h.nama, k.urgensi, k.status, k.datang
FROM kunjungan k JOIN hewan h ON h.id=k.hewan_id
WHERE k.status IN ('menunggu','diperiksa')
ORDER BY (k.urgensi='darurat') DESC, k.datang, k.id;
```

**Bagaimana jika AI menulis diagnosis atau obat?**

Di src/ai.php model diminta mengembalikan JSON berisi kode pengamatan, waktu dan urgensi. periksaAI menolak kolom tambahan, urgensi yang tidak sah serta format rusak. Kode pengamatan asing tidak pernah dicetak. Jika hanya sebagian kode bisa dibaca, ada peringatan untuk meninjau keluhan asli. Jika semua tidak dikenali, petugas dapat melanjutkan manual. Kalimat dibentuk dari kamus server. Teks bebas model tidak masuk tampilan maupun database. Keterbatasannya, keluhan di luar kamus perlu dinilai manual. Hasil AI tetap harus diperiksa karena pemilihan pengamatan bisa keliru.

**Kenapa ada HTTP 202 sebelum AI menampilkan saran?**

202 berarti permintaan sudah diterima. PHP menjalankan bin/ringkas.php secara terpisah agar server bisa menerima pendaftaran manual sambil menunggu. Browser mengecek hasil dengan GET menggunakan ID proses dan cookie sesi. Hanya hasil 200 yang lolos pemeriksaan yang ditampilkan sebagai saran. Jika petugas sudah menyimpan manual, hasil lama tidak bisa menimpa data tersebut.

**Mengapa AI pernah gagal padahal server menjawab 200?**

200 dari OmniRoute berarti layanan memberi respons. PawCare masih harus memeriksa isinya. Misalnya, jawaban yang terpotong atau tidak memiliki pengamatan yang dikenal ditolak dengan 502. Untuk mengurangi kegagalan, versi ini meminta kode pendek, menerima sampai enam pengamatan dan memetakan jarang_minum serta kurang_minum ke frasa yang sama. Saran tersimpan sementara di sesi. Hanya ringkasan yang dicentang petugas yang masuk ke MySQL.

**Bagaimana animasi masuk bekerja?**

Cari setPose di public/assets/app.js. Fokus dan status login mengubah atribut data-pose. Aturan di public/assets/buddy.css menggerakkan bagian ilustrasi SVG di public/app.html. Kesalahan autentikasi 401 memicu tepuk jidat. Jempol muncul setelah PHP mengonfirmasi login. Maskot tidak menerima isi kata sandi.

**Mengapa pembayaran dan WhatsApp tidak tersedia?**

Pembayaran tetap di mesin kasir. WhatsApp diputuskan sebagai tahap berikutnya.

## Latihan perubahan di tempat

- **Ganti interval pembaruan.** Cari setInterval di akhir public/assets/app.js. Ubah 20000 menjadi 10000 untuk 10 detik. Simpan lalu Ctrl+F5. Buka tab Network untuk memeriksa jarak dua GET /api/antrean.
- **Tambah jenis hewan di daftar saran.** Cari datalist dengan id jenis di public/assets/app.js. Tambahkan satu option bernama Hamster. Buka Tambah pasien, ketik Ham. Input jenis sudah menerima teks bebas.
- **Tampilkan jumlah antrean di judul.** Pada render() di public/assets/app.js, di dalam blok `if (queue) {`, tambahkan `$('listTitle').textContent = 'Antrean aktif (' + rows.length + ')';`. Coba selesaikan satu kunjungan lalu lihat jumlah berkurang.
- **Ubah batas keluhan.** Cari batas 2000 pada textarea dan penghitung karakter di public/assets/app.js serta dua validasi keluhan di public/index.php. Jika diminta mengurangi menjadi 1000, ubah bagian tersebut, batas tes di tests/run.php serta dokumentasi. Tes tepat 1000 dan 1001 karakter. Pastikan POST manual dan AI konsisten.
