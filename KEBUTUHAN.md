# Kebutuhan pengguna · Kasus 1, Klinik Hewan

Yandri Utama · 25781025 · Manajemen Informatika 3A · PMI 1326

Tujuan aplikasi adalah mengganti buku antrean dan memudahkan petugas menemukan riwayat pasien lama. Pemilik menyampaikan keluhan kepada petugas. Hanya petugas yang mengoperasikan aplikasi.

## Keputusan akhir rekaman

| Bagian rekaman | Kebutuhan dan cara membuktikannya |
|---|---|
| 00:09–00:39 | Data tersimpan di MySQL. Setelah memuat ulang atau masuk kembali, petugas masih dapat menemukan pasien dan kunjungannya. |
| 00:40–01:06 | Simpan nama hewan, jenis, umur, nama dan nomor HP pemilik. Pencarian menerima nama hewan maupun nomor HP. Dua pasien bernama Milo dengan pemilik berbeda tetap dua pasien. |
| 01:06–01:17 | Setiap pasien punya riwayat bertanggal, keluhan asli dan status. Identitas pasien dihubungkan melalui ID, bukan nama. |
| 01:17–01:30 | Saat pasien datang petugas memilih pasien lama atau mendaftarkan pasien baru. Keluhan dan urgensi dicatat saat membuat kunjungan. Status awal menunggu. |
| 01:30–01:55 | Darurat terlihat jelas dan berada paling atas. Rendah dan sedang bergabung dalam satu urutan kedatangan. Urutan kedatangan juga berlaku di antara beberapa pasien darurat. |
| 01:55–02:20 | AI meringkas keluhan panjang menjadi satu atau dua kalimat dan mengusulkan rendah, sedang atau darurat. Aplikasi merangkai satu atau dua kalimat dari maksimal enam pengamatan terstruktur. |
| 02:20–02:30 | Petugas atau dokter memutuskan urgensi akhir. Saran bisa ditolak. Ringkasan hanya disimpan setelah ditinjau. Dokter dapat mengoreksi urgensi dari detail antrean. AI dilarang memberi diagnosis atau menyebut obat. |
| 02:30–02:42 | Ketika koneksi putus, layanan lambat atau jawaban tidak valid, tampilkan pemberitahuan. Teks keluhan tetap ada dan pasien bisa didaftarkan secara manual. |
| 03:00–03:10 | Kunjungan dapat diubah dari antrean menjadi diperiksa atau selesai. Selesai dan batal dikeluarkan dari antrean aktif. |
| 03:10–03:34 | Kesalahan input ditandai batal. Riwayat tetap utuh. Tidak ada tombol hapus dan DELETE ditolak API. |
| 03:48–04:09 | Petugas masuk dengan nama pengguna dan kata sandi. Pemilik tidak memiliki akun. Sandi disimpan sebagai hash di MySQL. |

## Yang dikeluarkan dari lingkup

- 02:42–03:00 — pembayaran QR, struk dan laporan keuangan tetap ditangani mesin kasir yang sudah ada.
- 03:34–03:48 — pemberitahuan WhatsApp otomatis ditunda ke tahap berikutnya.
- Urutan murni waktu kedatangan direvisi untuk memberi pengecualian bagi darurat. Usulan menghapus kunjungan dibatalkan dalam percakapan.
- Kata sandi Wi-Fi yang disebut di akhir percakapan tidak digunakan sebagai kredensial aplikasi.

## Keputusan implementasi

- Umur disimpan sebagai bulan agar umur hewan di bawah satu tahun dapat dicatat. Angka ini adalah umur saat didaftarkan. Nomor HP disimpan sebagai teks, dinormalisasi dari awalan +62 atau 62 menjadi 0.
- Waktu Jakarta dipakai pada server. Waktu kedatangan adalah saat pendaftaran kunjungan disimpan. Jika waktu sama hingga mikrodetik, ID lebih kecil didahulukan.
- Semua petugas yang masuk dapat mengelola kunjungan. Selesai dan batal adalah status akhir. Perubahan kunjungan aktif menyertakan nomor versi agar dua layar tidak saling menimpa.
- Satu pasien boleh memiliki banyak kunjungan. Antrean memuat seluruh kunjungan aktif termasuk yang belum ditutup pada hari sebelumnya.
- Data contoh bersifat fiktif. Gunakan hanya data latihan untuk demonstrasi dan hindari identitas pemilik di kolom keluhan.
