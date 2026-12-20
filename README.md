# PawCare · Antrean Klinik Hewan

**Yandri Utama · 25781025 · Manajemen Informatika 3A**

UAS Praktikum Pemrograman API · PMI 1326 · Kasus 1

Petugas mencari pasien berdasarkan nama hewan atau nomor HP pemilik, mencatat keluhan dan mengelola antrean. Pasien darurat didahulukan. Pasien dengan urgensi rendah dan sedang dilayani sesuai urutan kedatangan. Setiap kunjungan tetap tercatat, termasuk yang batal.

## Berkas pengumpulan

| Yang diperiksa | Lokasi |
|---|---|
| Daftar kebutuhan dari rekaman Klinik Hewan | [KEBUTUHAN.md](KEBUTUHAN.md) |
| Kode sumber website dan API PHP | [Antarmuka dan rute API](public/) · [Login, validasi dan OmniRoute](src/) · [Persiapan dan proses AI](bin/) |
| Struktur tabel MySQL dan data contoh | [database.sql](database.sql) · [Pengisian data latihan](bin/setup.php) |
| Metode, alamat, fungsi, contoh permintaan dan jawaban | [14 operasi API](ENDPOINT.md) |
| Pengujian dan demonstrasi | [Collection Postman](PawCare.postman_collection.json) · [Tes integrasi](tests/run.php) · [Alur demo](DEMO.md) |

**Menjalankan demo** — Unduh atau clone [repositori](https://github.com/iyann22-afk/Pawcare-Klinik-Hewan). Di Windows dengan PHP dan MySQL Laragon, jalankan `MULAI.bat`. Buka [PawCare](http://127.0.0.1:8085) di komputer yang menjalankan PHP. Akun awal `petugas` memakai sandi yang dibuat di komputer tersebut. Langkah lengkap dan alternatif MySQL tersedia di bawah. Kredensial OmniRoute perlu diatur sendiri untuk menguji layanan AI secara langsung.

![Antrean PawCare dengan data latihan](docs/antrean.png)

## PawCare 1.3

Pada halaman masuk, maskot merespons fokus dan hasil autentikasi. Menampilkan kata sandi membuat maskot menutup mata. Pengaturan pengurangan gerakan sistem menonaktifkan animasi. Di Antrean, pilih salah satu kartu **Menunggu**, **Diperiksa** atau **Darurat** untuk menyaring daftar. Klik lagi untuk melihat semua status. Darurat adalah urgensi sehingga jumlahnya bisa termasuk pasien yang juga tercatat menunggu atau diperiksa.

Jika tab lama masih terbuka, salin isian yang belum disimpan sebelum memuat ulang. Buka [aplikasi versi 1.3](http://127.0.0.1:8085/?v=1.3) dan periksa penanda versi di kaki tabel.

## Menjalankan di Windows dengan Laragon

Gunakan PHP CLI 8.2 atau lebih baru dengan pdo_mysql, mbstring dan curl. Periksa dengan `php -v` serta `php -m`. Skrip mencari MySQL 8 di folder bawaan Laragon pada drive C, kemudian di PATH. PHP perlu tersedia di PATH. Lingkungan uji memakai PHP 8.5 dan MySQL 8.4.

1. Ekstrak proyek ke folder lokal yang tidak dipublikasikan dan sebaiknya di luar folder sinkronisasi. Buka **MULAI.bat** satu kali. Biarkan terminal terbuka.
2. Skrip memulai MySQL khusus proyek di 127.0.0.1 port 3316, menyiapkan skema dan data contoh, lalu menjalankan PHP di port 8085. Tidak perlu menyalakan Apache. Data MySQL proyek disimpan di `.runtime/data`.
3. Buka [PawCare lokal](http://127.0.0.1:8085). Masukkan nama pengguna `petugas`. Salin kata sandi acak dari `.runtime/petugas.txt` tanpa membagikan layar. File ini dibuat sekali pada instalasi baru.
4. Untuk menghentikan server yang dibuka lewat MULAI, tekan Ctrl+C di terminal PHP. Jika ingin mematikan MySQL proyek juga, jalankan `powershell -NoProfile -ExecutionPolicy Bypass -File .\STOP_MYSQL.ps1` dari folder proyek. Jangan menghapus folder data.

Jika aplikasi sudah berjalan, langsung buka alamatnya. Jika koneksi ditolak, periksa terminal, ketersediaan port dan `.runtime/startup.log`. Selalu gunakan 127.0.0.1 agar cookie sesi konsisten. Jalankan aplikasi melalui PHP dengan root **public**. Jangan membuka app.html melalui file manager atau mengekspos seluruh folder ke web.

## Memakai server MySQL yang sudah ada

Lewati langkah ini jika memakai MULAI.bat. Buat database yang dikhususkan untuk proyek dan beri pengguna MySQL hak SELECT, INSERT, UPDATE, CREATE dan REFERENCES pada database tersebut. Database kedua hanya diperlukan untuk tes otomatis.

```sql
CREATE DATABASE IF NOT EXISTS klinik_25781025 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS klinik_25781025_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Contoh PowerShell dari direktori proyek, sesuaikan alamat, port dan pengguna. Gunakan sesi terminal pribadi.

```powershell
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3306'
$env:DB_NAME='klinik_25781025'
$env:DB_USER='klinik'
$env:DB_PASS=(Get-Credential -UserName $env:DB_USER -Message 'Kredensial MySQL').GetNetworkCredential().Password
php bin/setup.php --demo
php -S 127.0.0.1:8085 -t public public/index.php
```

Setup menjalankan database.sql, membuat akun pertama jika tabel petugas kosong dan mengisi enam pasien serta delapan kunjungan jika tabel hewan kosong. Hilangkan `--demo` jika tidak membutuhkan contoh. Variabel opsional `KLINIK_PASSWORD` menentukan sandi awal 10–72 byte. Jika diberikan, sandi tidak ditulis ke file. Setup tidak mengganti sandi akun yang sudah ada.

## Mengaktifkan AI dari ruang ujian

1. Setelah memperoleh kredensial resmi, buka **ATUR_AI.bat**. Ketik nama model, kemudian masukkan API key tanpa awalan Bearer. Isian key disembunyikan. Jika nama model kosong, skrip mencoba meminta daftar model dan hanya memilih otomatis bila ada tepat satu. Jika daftar tidak tersedia atau ada beberapa pilihan, gunakan nama yang ditetapkan dosen.
2. Di Windows, skrip menyimpan kredensial dalam file privat pengguna `%LOCALAPPDATA%\PawCare-25781025\omni.json`, di luar folder proyek. Jangan bagikan file ini. Hapus setelah ujian jika tidak diperlukan. Jika LOCALAPPDATA tidak tersedia, lokasi cadangan adalah `.runtime/omni.json`. PHP membaca file setiap permintaan. Alternatifnya tetapkan `OMNIROUTE_API_KEY` dan `OMNIROUTE_MODEL` pada proses server sebelum menjalankannya. Variabel lingkungan didahulukan.
3. Di **Daftar kunjungan**, pilih pasien lalu isi “Sejak kemarin lemas dan tadi pagi muntah.” Klik **Ringkas dengan AI**. PHP mengirim teks keluhan ke `https://omni.ib-center.com/v1/chat/completions`. Hindari memasukkan identitas pemilik ke kolom ini.
4. Periksa ringkasan dan saran. Centang persetujuan ringkasan hanya jika sesuai. Pilih urgensi akhir secara mandiri. Simpan lalu periksa detail kunjungan. Mengubah keluhan membatalkan saran di layar.
5. Jika model belum tersedia, respons tidak valid atau koneksi terputus, baca pesan di formulir dan lanjutkan secara manual. Keluhan asli tetap tersimpan saat pendaftaran berhasil.

Model hanya boleh mengirim kode pengamatan, waktu dan satu dari tiga urgensi. PHP menyusun kalimat dari kosakata terbatas untuk menghindari diagnosis dan nama obat. Keluhan yang tidak terwakili perlu diperiksa manual. Pengujian simulasi memeriksa logika tersebut secara lokal. Pada instalasi baru, gunakan kredensial sendiri untuk menguji layanan langsung.

### Hasil uji langsung · 20 Desember 2026

Pada pengujian awal, dua panggilan melalui POST /api/ai/ringkas berhasil dengan HTTP 200 menggunakan OmniRoute. Pada uji browser, PawCare merespons dalam 2,06 detik. Untuk contoh pasien Milo, AI mengusulkan urgensi sedang. Kotak persetujuan kosong dan petugas bisa memilih urgensi lain. Mengubah keluhan menghapus saran lama dari formulir.

![Hasil uji OmniRoute melalui formulir kunjungan](docs/omni-live.png)

Pada uji integrasi terpisah di database khusus tes, petugas menerima ringkasan dan memilih urgensi rendah untuk menguji perbedaan dengan saran sedang. POST /api/kunjungan mengembalikan 201. Pembacaan ulang membuktikan keluhan asli, ringkasan dan urgensi pilihan petugas tersimpan. Setelah pembatalan, kunjungan hilang dari antrean dan tetap ada di riwayat pasien. Semua data uji fiktif. Gambar ini adalah bukti uji aplikasi sebelum presentasi.

### Keluhan lebih panjang dan waktu tunggu

Uji tambahan menemukan dua kendala. Batas 9 detik bisa berakhir sebelum ada respons dan batas 300 token bisa memotong JSON. Batas baru adalah 35 detik dan 1.200 token. Respons terpotong tetap ditolak. Di server PHP bawaan dengan proc_open aktif, permintaan berjalan di proses terpisah. Setelah 5 detik, formulir menampilkan lama tunggu. Petugas dapat menyimpan manual kapan saja. Jika server lain tidak mendukung mode ini, permintaan berlangsung langsung dengan batas waktu yang sama.

Pada uji ulang di Edge dengan keluhan panjang, jawaban model kadang terpotong atau menyertakan lima pengamatan. Versi 1.3 meminta format singkat, memeriksa sampai enam pengamatan dan menyamakan variasi kode yang bermakna sama. Petugas tetap perlu memeriksa keluhan asli karena ringkasan bisa menghilangkan rincian seperti frekuensi dan warna. Hasil valid terakhir dapat dipakai ulang dalam sesi yang sama selama lima menit jika pasien dan keluhan cocok dan kunjungan belum disimpan.

![Uji keluhan panjang pada Edge](docs/edge-ai.png)

Pada dua uji langsung dengan keluhan yang sama di sesi Edge terpisah, hasil tersedia dalam 2,71 dan 3,77 detik. Pada uji kontrol rutin terpisah, model menyarankan rendah. Petugas memilih sedang, menyetujui ringkasan lalu membatalkan kunjungan. Uji memastikan catatan tetap terlihat di riwayat. Hasil dan waktu bisa berubah mengikuti model, jaringan dan kapasitas layanan.

### Jika saran gagal

- Periksa bahwa kolom keluhan terisi dan akun masih aktif. Gunakan satu klik dan perhatikan pesan di bawah tombol. Bila masih menunggu, petugas tetap bisa menyimpan manual.
- Kode 429 menandakan layanan membatasi permintaan. Hindari klik berulang. Untuk 401 atau 403 dari OmniRoute, periksa konfigurasi. Jika respons terpotong atau tidak terbaca, aplikasi menolak hasil tersebut.
- Buka `.runtime/ai.log` secara lokal untuk mencocokkan waktu, tahap, status HTTP, durasi dan nomor kesalahan cURL. Entri OmniRoute 200 diikuti format 502 berarti layanan menjawab tetapi isi tidak lolos pemeriksaan. Log AI tidak mencatat keluhan, jawaban mentah, identitas, sandi atau key.
- Pemeriksaan otomatis `php tests/run.php` mencakup 83 pemeriksaan, termasuk variasi ejaan dan penolakan data yang tidak sesuai. Collection diperiksa dengan Newman, 21 permintaan dan 32 pengujian. Hasil pengujian lokal tidak menentukan nilai dosen.

## Menguji hasil

### Alur singkat di web

| Uji | Hasil yang perlu dilihat |
|---|---|
| Cari Milo di Pasien, lalu cari 080000000001 | Dua Milo dapat dibedakan. Nomor tersebut memilih Milo milik Ayu. |
| Lihat antrean awal | Luna yang darurat ada di atas. Milo yang rendah datang lebih dahulu daripada Bimo yang sedang. |
| Buat kunjungan sedang, lalu ubah ke darurat | Urutan berubah menggunakan waktu kedatangan asli. |
| Ubah ke diperiksa lalu selesai, batalkan kunjungan lain | Keduanya keluar dari antrean dan tetap muncul di Riwayat setelah halaman dimuat ulang. |
| Keluar lalu akses /api/antrean | Server menjawab 401. |

### Pengujian otomatis dan Postman

- Dengan MySQL aktif, jalankan `php tests/run.php` di terminal kedua dengan konfigurasi database yang sama. Skrip menjalankan server sementara, menggunakan **klinik_25781025_test**, mengganti sandi akun petugas khusus tes dan menambahkan data uji. Jangan gunakan database tersebut untuk demo. Tes ini tidak menghubungi OmniRoute.
- Impor [collection](PawCare.postman_collection.json) ke Postman. Buat environment lokal dan isi variabel **password** dengan sandi akun petugas. Gunakan nilai lokal saja dan tandai sebagai rahasia. Pilih environment tersebut. Collection menyediakan `username` dan `baseUrl`. Aktifkan cookie.
- Gunakan **Run collection** satu iterasi sesuai urutan, dari login sampai logout. Token CSRF dan ID dibuat saat run. Periksa hasil pengujian, termasuk penolakan DELETE dengan 405. Runner menambahkan data ke database tujuan dan riwayat dipertahankan. Collection tidak menggunakan kuota AI. Uji AI secara terpisah melalui formulir atau bagian AI di [kontrak API](ENDPOINT.md).
- Gunakan data latihan. Jangan ekspor environment, cookie, respons login atau file konfigurasi. Tangkapan layar aplikasi di atas hanya menunjukkan tampilan data contoh. Bukti ujian diambil ketika presentasi berlangsung.

## Peta kode dan keamanan

| File | Tanggung jawab |
|---|---|
| public/index.php | Rute JSON, otorisasi, pendaftaran, urutan antrean dan pembaruan berversi |
| src/base.php | PDO dengan parameter terikat, validasi, sesi petugas, verifikasi hash dan token CSRF |
| bin/ringkas.php | Proses PHP terpisah untuk AI. Mengembalikan hasil hanya ke sesi dan permintaan yang masih aktif |
| src/ai.php | Permintaan server ke OmniRoute, pembatasan waktu dan validasi respons |
| public/app.html dan public/assets/app.js | Tampilan, pemanggilan API, formulir, peninjauan saran dan pembaruan antrean |
| database.sql dan bin/setup.php | Relasi tabel, akun pertama dan data latihan |
| tests/run.php | Pemeriksaan integrasi dan validasi keluaran model |

Aplikasi disiapkan untuk demonstrasi lokal. Sandi dan konfigurasi dalam `.runtime` tersimpan di disk dan harus dijaga privat. Gunakan Git atau `git archive` untuk membagikan sumber. Jangan mengunggah folder kerja secara utuh. Periksa akses dosen ke repositori sebelum mengumpulkan.

Aset dimuat secara lokal. Lisensi [Plus Jakarta Sans](LICENSE-Jakarta.txt) dan [Lucide](LICENSE-Lucide.txt) disertakan.
