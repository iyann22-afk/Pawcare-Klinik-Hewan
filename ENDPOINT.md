# Daftar endpoint PawCare

**Yandri Utama · 25781025 · Manajemen Informatika 3A · Kasus 1**

Alamat dasar saat demo adalah `http://127.0.0.1:8085`. Ada 14 operasi. Contoh menggunakan pasien fiktif dan waktu WIB. ID, waktu, token, saran AI, dan hasil pencarian dapat berbeda. Pada daftar, beberapa kolom dan baris diringkas supaya mudah dibaca.

| No. | Metode | Alamat relatif | Fungsi |
|---:|---|---|---|
| [1](#operasi-1) | POST | `/api/login` | Masuk sebagai petugas dan membuat sesi |
| [2](#operasi-2) | GET | `/api/sesi` | Memeriksa sesi yang masih aktif |
| [3](#operasi-3) | POST | `/api/hewan` | Mendaftarkan pasien baru |
| [4](#operasi-4) | GET | `/api/hewan` | Mencari pasien berdasarkan nama hewan, pemilik atau nomor HP |
| [5](#operasi-5) | GET | `/api/hewan/{id}` | Membuka identitas satu pasien |
| [6](#operasi-6) | POST | `/api/ai/ringkas` | Meminta ringkasan keluhan dan usulan urgensi |
| [7](#operasi-7) | GET | `/api/ai/ringkas/{proses}` | Mengambil hasil AI yang diproses di latar belakang |
| [8](#operasi-8) | POST | `/api/kunjungan` | Menyimpan keluhan dan urgensi pilihan petugas |
| [9](#operasi-9) | GET | `/api/antrean` | Menampilkan kunjungan aktif dalam urutan pelayanan |
| [10](#operasi-10) | GET | `/api/kunjungan/{id}` | Membaca detail kunjungan dan versi terkini |
| [11](#operasi-11) | PATCH | `/api/kunjungan/{id}` | Mengubah status, urgensi atau keduanya |
| [12](#operasi-12) | GET | `/api/hewan/{id}/riwayat` | Membaca riwayat pasien, termasuk kunjungan batal |
| [13](#operasi-13) | GET | `/api/kunjungan` | Menampilkan semua kunjungan dari yang terbaru |
| [14](#operasi-14) | POST | `/api/logout` | Mengakhiri sesi dan menghapus cookie |

## Cara mencoba di Postman

1. Jalankan server dan isi variabel lokal `baseUrl` dengan alamat dasar. Gunakan nama akun `petugas` dan isi `password` hanya pada environment lokal.
2. Izinkan penyimpanan cookie. Gunakan host yang sama di semua permintaan. Pada contoh di bawah, tambahkan alamat dasar di depan setiap path.
3. Untuk contoh HTTP, baris kosong memisahkan header dan body. Jika ada JSON, pilih Body → raw → JSON. Login menghasilkan cookie sesi dan token CSRF. Postman mengirim cookie secara otomatis. POST selain login dan semua PATCH memerlukan `X-CSRF-Token`.
4. [Collection Postman](PawCare.postman_collection.json) mengatur CSRF serta ID dalam satu putaran Runner. Uji kedua operasi AI secara terpisah agar pengujian berulang tidak menghabiskan kuota.

<a id="operasi-1"></a>

## 1. POST `/api/login`

Masuk sebagai petugas dan membuat sesi.

**Contoh permintaan**

```http
POST /api/login HTTP/1.1
Host: 127.0.0.1:8085
Content-Type: application/json

{
  "username": "petugas",
  "password": "{{password}}"
}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "petugas": {
    "id": 1,
    "username": "petugas",
    "nama": "Yandri Utama"
  },
  "csrf": "{{csrf}}"
}
```

Simpan cookie `klinik25781025` yang dikirim server dan salin nilai `csrf` ke variabel lokal `csrf`. Contoh menampilkan penanda variabel. Nilai asli selalu dibuat oleh server.

<a id="operasi-2"></a>

## 2. GET `/api/sesi`

Memeriksa sesi yang masih aktif.

**Contoh permintaan**

```http
GET /api/sesi HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "petugas": {
    "id": 1,
    "username": "petugas",
    "nama": "Yandri Utama"
  },
  "csrf": "{{csrf}}"
}
```

<a id="operasi-3"></a>

## 3. POST `/api/hewan`

Mendaftarkan pasien baru.

**Contoh permintaan**

```http
POST /api/hewan HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
X-CSRF-Token: {{csrf}}
Content-Type: application/json

{
  "nama": "Milo",
  "jenis": "Kucing",
  "umur_bulan": 18,
  "pemilik": "Dina",
  "hp": "081234567890"
}
```

**Contoh jawaban HTTP 201 Created**

```json
{
  "id": 7,
  "nama": "Milo",
  "jenis": "Kucing",
  "umur_bulan": 18,
  "pemilik": "Dina",
  "hp": "081234567890",
  "dibuat": "2026-12-20 14:30:00"
}
```

Umur dalam bulan bernilai 0–2400. Batas nama hewan 80 karakter, jenis 40, pemilik 100. Simpan nomor HP sebagai teks. Server menyamakan awalan +62 atau 62 dengan 0.

<a id="operasi-4"></a>

## 4. GET `/api/hewan`

Mencari pasien berdasarkan nama hewan, pemilik atau nomor HP.

**Contoh permintaan**

```http
GET /api/hewan?q=081234567890 HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "data": [
    {
      "id": 7,
      "nama": "Milo",
      "jenis": "Kucing",
      "umur_bulan": 18,
      "pemilik": "Dina",
      "hp": "081234567890",
      "terakhir": null
    }
  ]
}
```

Contoh pencarian lain menggunakan `GET /api/hewan?q=Milo`. Hilangkan `q` untuk menampilkan semua pasien. Gunakan `%2B62` untuk awalan +62.

<a id="operasi-5"></a>

## 5. GET `/api/hewan/{id}`

Membuka identitas satu pasien.

**Contoh permintaan**

```http
GET /api/hewan/7 HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "id": 7,
  "nama": "Milo",
  "jenis": "Kucing",
  "umur_bulan": 18,
  "pemilik": "Dina",
  "hp": "081234567890",
  "dibuat": "2026-12-20 14:30:00"
}
```

<a id="operasi-6"></a>

## 6. POST `/api/ai/ringkas`

Meminta ringkasan keluhan dan usulan urgensi.

**Contoh permintaan**

```http
POST /api/ai/ringkas HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
X-CSRF-Token: {{csrf}}
Content-Type: application/json

{
  "hewan_id": 7,
  "keluhan": "Sejak kemarin lemas dan tadi pagi muntah."
}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "ringkasan": "Menurut pemilik, hewan tampak lemas sejak kemarin dan muntah pagi ini.",
  "urgensi": "sedang"
}
```

PHP mengirim teks keluhan ke `https://omni.ib-center.com/v1/chat/completions`. Server memeriksa hasil sebelum mengirim saran. API key hanya dipakai di server. Permintaan biasa menunggu respons langsung. Untuk proses di latar belakang, tambahkan `Prefer: respond-async`. Saat proses dimulai, server menjawab 202 dengan `{"proses":"1234567890abcdef1234567890abcdef"}`. Lanjutkan ke operasi 7 hanya jika menerima 202.

<a id="operasi-7"></a>

## 7. GET `/api/ai/ringkas/{proses}`

Mengambil hasil AI yang diproses di latar belakang.

**Contoh permintaan**

```http
GET /api/ai/ringkas/1234567890abcdef1234567890abcdef HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "ringkasan": "Menurut pemilik, hewan tampak lemas sejak kemarin dan muntah pagi ini.",
  "urgensi": "sedang"
}
```

Gunakan ID proses dari respons 202 dalam sesi yang sama. Selama masih berjalan, respons 202 berisi ID proses yang sama. Ulangi GET setelah sekitar satu detik hingga menerima 200 atau pesan kegagalan. Hasil hanya dapat diambil sekali. Bila AI gagal, lanjutkan dengan pendaftaran manual.

<a id="operasi-8"></a>

## 8. POST `/api/kunjungan`

Menyimpan keluhan dan urgensi pilihan petugas.

**Contoh permintaan**

```http
POST /api/kunjungan HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
X-CSRF-Token: {{csrf}}
Content-Type: application/json

{
  "hewan_id": 7,
  "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
  "urgensi": "sedang",
  "pakai_ringkasan": false
}
```

**Contoh jawaban HTTP 201 Created**

```json
{
  "id": 9,
  "hewan_id": 7,
  "petugas_id": 1,
  "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
  "ringkasan": null,
  "urgensi": "sedang",
  "status": "menunggu",
  "datang": "2026-12-20 14:31:00.000000",
  "diperbarui": "2026-12-20 14:31:00.000000",
  "versi": 1,
  "nama": "Milo",
  "pemilik": "Dina",
  "hp": "081234567890",
  "umur_bulan": 18,
  "jenis": "Kucing",
  "petugas": "Yandri Utama"
}
```

Contoh ini memperlihatkan pendaftaran manual. Untuk memakai saran, periksa ringkasan terlebih dahulu, pertahankan ID pasien dan teks keluhan yang sama lalu atur `pakai_ringkasan` menjadi `true`. Petugas tetap memilih urgensi akhir. Keluhan wajib 1–2000 karakter dan urgensi harus `rendah`, `sedang` atau `darurat`.

<a id="operasi-9"></a>

## 9. GET `/api/antrean`

Menampilkan kunjungan aktif dalam urutan pelayanan.

**Contoh permintaan**

```http
GET /api/antrean HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "data": [
    {
      "id": 10,
      "hewan_id": 8,
      "nama": "Luna",
      "urgensi": "darurat",
      "status": "menunggu",
      "datang": "2026-12-20 14:34:00.000000"
    },
    {
      "id": 9,
      "hewan_id": 7,
      "nama": "Milo",
      "urgensi": "sedang",
      "status": "menunggu",
      "datang": "2026-12-20 14:31:00.000000"
    }
  ]
}
```

Hanya kunjungan menunggu dan diperiksa yang muncul. Darurat selalu lebih dahulu. Rendah dan sedang berada dalam satu kelompok menurut waktu datang. Bila waktu sama, ID terkecil didahulukan.

<a id="operasi-10"></a>

## 10. GET `/api/kunjungan/{id}`

Membaca detail kunjungan dan versi terkini.

**Contoh permintaan**

```http
GET /api/kunjungan/9 HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "id": 9,
  "hewan_id": 7,
  "petugas_id": 1,
  "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
  "ringkasan": null,
  "urgensi": "sedang",
  "status": "menunggu",
  "datang": "2026-12-20 14:31:00.000000",
  "diperbarui": "2026-12-20 14:31:00.000000",
  "versi": 1,
  "nama": "Milo",
  "pemilik": "Dina",
  "hp": "081234567890",
  "umur_bulan": 18,
  "jenis": "Kucing",
  "petugas": "Yandri Utama"
}
```

<a id="operasi-11"></a>

## 11. PATCH `/api/kunjungan/{id}`

Mengubah status, urgensi atau keduanya.

**Contoh permintaan**

```http
PATCH /api/kunjungan/9 HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
X-CSRF-Token: {{csrf}}
Content-Type: application/json

{
  "status": "diperiksa",
  "urgensi": "darurat",
  "versi": 1
}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "id": 9,
  "hewan_id": 7,
  "petugas_id": 1,
  "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
  "ringkasan": null,
  "urgensi": "darurat",
  "status": "diperiksa",
  "datang": "2026-12-20 14:31:00.000000",
  "diperbarui": "2026-12-20 14:35:00.000000",
  "versi": 2,
  "nama": "Milo",
  "pemilik": "Dina",
  "hp": "081234567890",
  "umur_bulan": 18,
  "jenis": "Kucing",
  "petugas": "Yandri Utama"
}
```

Selalu ambil `versi` terbaru agar perubahan yang bersamaan terdeteksi. Setelah contoh di atas, untuk membatalkan kunjungan kirim `PATCH /api/kunjungan/9` lagi dengan `{"status":"batal","versi":2}`. Server membalas 200 dengan `status` batal dan `versi` 3. Untuk menyelesaikan kunjungan gunakan `selesai`. Kedua status akhir mengeluarkan kunjungan dari antrean dan mengunci data. DELETE ditolak dengan 405.

<a id="operasi-12"></a>

## 12. GET `/api/hewan/{id}/riwayat`

Membaca riwayat pasien, termasuk kunjungan batal.

**Contoh permintaan**

```http
GET /api/hewan/7/riwayat HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "hewan": {
    "id": 7,
    "nama": "Milo",
    "jenis": "Kucing",
    "umur_bulan": 18,
    "pemilik": "Dina",
    "hp": "081234567890",
    "dibuat": "2026-12-20 14:30:00"
  },
  "data": [
    {
      "id": 9,
      "hewan_id": 7,
      "petugas_id": 1,
      "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
      "ringkasan": null,
      "urgensi": "darurat",
      "status": "batal",
      "datang": "2026-12-20 14:31:00.000000",
      "diperbarui": "2026-12-20 14:38:00.000000",
      "versi": 3,
      "nama": "Milo",
      "pemilik": "Dina",
      "hp": "081234567890",
      "umur_bulan": 18,
      "jenis": "Kucing",
      "petugas": "Yandri Utama"
    }
  ]
}
```

Contoh ini mengikuti langkah pembatalan. Kunjungan tetap terlihat lengkap di riwayat pasien yang sesuai, sekalipun ada pasien lain bernama sama.

<a id="operasi-13"></a>

## 13. GET `/api/kunjungan`

Menampilkan semua kunjungan dari yang terbaru.

**Contoh permintaan**

```http
GET /api/kunjungan HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "data": [
    {
      "id": 10,
      "hewan_id": 8,
      "nama": "Luna",
      "urgensi": "darurat",
      "status": "selesai",
      "datang": "2026-12-20 14:34:00.000000"
    },
    {
      "id": 9,
      "hewan_id": 7,
      "petugas_id": 1,
      "keluhan": "Sejak kemarin lemas dan tadi pagi muntah.",
      "ringkasan": null,
      "urgensi": "darurat",
      "status": "batal",
      "datang": "2026-12-20 14:31:00.000000",
      "diperbarui": "2026-12-20 14:38:00.000000",
      "versi": 3,
      "nama": "Milo",
      "pemilik": "Dina",
      "hp": "081234567890",
      "umur_bulan": 18,
      "jenis": "Kucing",
      "petugas": "Yandri Utama"
    }
  ]
}
```

<a id="operasi-14"></a>

## 14. POST `/api/logout`

Mengakhiri sesi dan menghapus cookie.

**Contoh permintaan**

```http
POST /api/logout HTTP/1.1
Host: 127.0.0.1:8085
Cookie: klinik25781025={{id_sesi}}
X-CSRF-Token: {{csrf}}
```

**Contoh jawaban HTTP 200 OK**

```json
{
  "pesan": "Anda sudah keluar."
}
```

Sesudah keluar, permintaan ke rute terlindungi akan mendapatkan 401.

## Penggunaan ulang saran di versi 1.3

Bila POST diulang untuk pasien dan keluhan yang sama dalam sesi tersebut, proses aktif bisa kembali dengan ID yang sama. Hasil valid terakhir yang berumur kurang dari lima menit dapat langsung dikembalikan dengan 200 dan `"tersimpan_di_sesi":true`. Pendaftaran menghapus saran dari sesi. Mengedit keluhan di formulir membatalkan persetujuan. Server tetap membandingkan ID pasien dan keluhan saat petugas memilih menyimpan ringkasan.

Jika hanya sebagian kode pengamatan atau waktu dikenali, respons memuat `"sebagian":true` beserta ringkasan dari kode yang lolos. Petugas menerima peringatan dan dapat melewati penyimpanan ringkasan. Tanpa pengamatan valid, API mengembalikan 502.

## Galat yang perlu dibaca

Semua status gagal memiliki bentuk `{"error":"pesan"}`. Contoh 401 adalah `{"error":"Silakan masuk kembali sebagai petugas."}`.

| HTTP | Makna | Tindakan |
|---|---|---|
| 400 / 415 | JSON rusak atau tipe konten keliru | Gunakan objek JSON dan header yang benar |
| 401 / 403 | Sesi berakhir, kredensial salah atau CSRF salah | Masuk kembali dan gunakan cookie serta token dari sesi yang sama |
| 404 / 405 | ID atau alamat tidak ada, atau metode dilarang | Cek ID. Untuk batal gunakan PATCH |
| 409 | Versi lama, status akhir atau ringkasan kedaluwarsa | Muat ulang data atau pilih manual |
| 413 / 422 | Ukuran body melampaui 16 KiB atau input tidak sah | Koreksi isian sesuai pesan |
| 500 | Kendala aplikasi atau database | Periksa MySQL serta log server |
| 502 / 503 | Keluaran AI tidak lolos validasi atau AI tidak tersedia | Pilih urgensi manual dan simpan keluhan asli |
