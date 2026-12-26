# Sistem Penilaian Siswa OMR

Aplikasi web untuk mengelola data kelas dan siswa, membuat ujian beserta kunci jawaban, membaca Lembar Jawaban Komputer (LJK) dengan layanan OMR, mengoreksi jawaban, dan menyajikan rekap nilai.

## Fitur

- Autentikasi dengan peran admin dan guru.
- Pengelolaan pengguna, kelas, dan siswa.
- Impor data siswa dari Excel atau CSV serta unduh templat.
- Pembuatan ujian dengan jumlah soal, pilihan jawaban, KKM opsional, dan kelompok soal berbobot.
- Pengelolaan kunci jawaban dan pembuatan LJK PDF.
- Pemindaian LJK melalui unggahan berkas atau kamera, koreksi massal, dan koreksi manual.
- Rincian hasil siswa serta rekap nilai, analisis butir soal, dan matriks jawaban.
- Unduh laporan hasil dan rekap dalam format PDF atau Excel.

## Teknologi

- PHP 8.2 atau lebih baru
- Laravel 12
- Composer
- Node.js dan npm (untuk membangun aset frontend)
- SQLite (konfigurasi bawaan) atau MySQL
- Layanan OMR Python yang berjalan terpisah untuk pemindaian, koreksi otomatis, dan pembuatan LJK
- Python 3.10 atau lebih baru untuk menjalankan layanan OMR

## Instalasi

Pastikan PHP, Composer, Node.js, npm, dan ekstensi PHP yang dibutuhkan Laravel sudah tersedia.

```bash
composer install
composer require barryvdh/laravel-dompdf phpoffice/phpspreadsheet
```

Salin `.env.example` menjadi `.env` (di PowerShell gunakan `Copy-Item .env.example .env`), lalu buat kunci aplikasi dan siapkan database:

```bash
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Konfigurasi bawaan memakai SQLite. Pastikan berkas `database/database.sqlite` tersedia sebelum migrasi. Jika memakai MySQL, ubah variabel `DB_*` di `.env`, lalu buat database yang disebut di `DB_DATABASE` terlebih dahulu. Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_penilaian_omr
DB_USERNAME=root
DB_PASSWORD=
```

## Menjalankan aplikasi

Untuk pengembangan, jalankan server Laravel:

```bash
php artisan serve
```

Buka <http://127.0.0.1:8000>. Untuk mengembangkan aset frontend sambil menjalankan aplikasi, jalankan `npm run dev` di terminal terpisah.

## Akun awal

Perintah `php artisan migrate --seed` membuat akun berikut:

| Peran | Email | Kata sandi awal |
| --- | --- | --- |
| Admin | `admin@sekolah.test` | `password` |
| Guru | `guru@sekolah.test` | `password` |

Ganti kata sandi awal sebelum aplikasi digunakan dengan data sebenarnya. Seeder dapat dijalankan kembali dengan `php artisan db:seed`.

## Konfigurasi layanan OMR

Fitur membaca LJK dan membuat PDF LJK memerlukan layanan OMR Python yang berjalan terpisah. Atur URL dan, bila digunakan oleh layanan tersebut, kunci API pada `.env` sesuai konfigurasi aplikasi:

```env
OMR_SERVICE_URL=http://127.0.0.1:8001
OMR_API_KEY=
```

Pastikan alamat dan port sesuai dengan layanan OMR yang dipasang. Aplikasi Laravel tetap dapat digunakan untuk mengelola data, ujian, dan kunci jawaban tanpa layanan itu, tetapi pemindaian/koreksi otomatis dan pembuatan LJK memerlukan layanan yang dapat dihubungi. Detail pemasangan komponen OMR Python mengikuti paket atau repositorinya sendiri.

### Mengunduh program layanan OMR

Unduh program OMR dari [folder Google Drive ini](https://drive.google.com/drive/folders/1j7Y9CO2yTfLxonJ2rtWt4VMOgWN2iVpK?usp=drive_link)

### Menjalankan layanan OMR

Jalankan perintah berikut dari folder proyek Laravel untuk masuk ke folder saudara `omr-service`, lalu siapkan lingkungan Python. Contoh untuk Linux/macOS:

```bash
cd ../omr-service
python -m venv .venv
source .venv/bin/activate
pip install -r requirements.txt
uvicorn app:app --host 127.0.0.1 --port 8001
```

Di Windows, aktifkan virtual environment dengan `.venv\Scripts\Activate.ps1` di PowerShell atau `.venv\Scripts\activate.bat` di Command Prompt. Biarkan layanan ini berjalan di terminal tersendiri. Setelah mengubah konfigurasi Laravel, jalankan `php artisan optimize:clear`.

Untuk unggah massal, sesuaikan batas PHP di `php.ini` agar dapat menerima beberapa berkas (misalnya `upload_max_filesize=12M`, `post_max_size=128M`, `max_file_uploads=50`), lalu mulai ulang server PHP. Batas aplikasi saat ini adalah 10 MB per berkas dan 40 berkas per unggahan massal. Berkas HEIC tidak didukung; simpan foto sebagai JPG atau konversikan terlebih dahulu.

## Alur penggunaan

1. Masuk sebagai admin untuk mengelola pengguna, kelas, dan data siswa. Data siswa juga dapat diimpor dari menu impor.
2. Buat ujian, pilih kelas, jumlah soal dan pilihan, lalu tentukan rentang serta bobot setiap kelompok soal.
3. Isi kunci jawaban seluruh nomor soal. Kelompok soal harus mencakup nomor 1 sampai jumlah soal tanpa celah atau tumpang tindih.
4. Unduh LJK PDF dan cetak pada skala 100% (jangan gunakan opsi fit to page). Pastikan keempat penanda kotak hitam di sudut terlihat pada foto/hasil pindai.
5. Pindai lembar satu per satu atau unggah massal. Untuk unggah massal, nama berkas harus menggunakan NIS siswa, misalnya `2026001.jpg`.
6. Tinjau hasil dan gambar beranotasi. Jawaban kosong, ganda, atau yang ditandai ragu dapat diperiksa dan diperbaiki melalui koreksi manual.
7. Buka rekap ujian untuk meninjau statistik dan analisis butir, lalu unduh laporan PDF atau Excel.

Mode kamera memerlukan izin kamera browser. Gunakan `http://localhost:8000` pada komputer yang menjalankan aplikasi, atau alamat HTTPS saat mengakses dari HP. Jika membuka aplikasi melalui tunnel HTTPS, layanan OMR tetap dapat berjalan lokal sesuai `OMR_SERVICE_URL`.

Guru hanya dapat mengakses ujian miliknya. Admin dapat mengakses seluruh ujian. Kelas dan siswa dapat dilihat pengguna yang masuk, sementara perubahan data master dibatasi untuk admin.

## Catatan penilaian

- Bobot soal ditetapkan per kelompok oleh pembuat ujian. Poin per soal adalah bobot kelompok dibagi jumlah soal dalam kelompok.
- Nilai maksimal ujian merupakan jumlah bobot seluruh kelompok dan tidak harus 100.
- KKM bersifat opsional. Status ketuntasan hanya ditampilkan bila KKM diatur.
- Jawaban ganda dihitung tidak benar. Satu siswa memiliki satu hasil untuk setiap ujian; koreksi ulang memperbarui hasil tersebut.
- Setelah ujian memiliki hasil koreksi, pengaturan struktur soal dan kunci jawaban dikunci agar hasil tetap konsisten.
- Impor siswa menerima berkas Excel/CSV dengan kolom `NIS`, `Nama`, dan `Jenis Kelamin (L/P)`; `NISN` opsional. Maksimal 500 baris per impor. Data dengan NIS/NISN yang sudah terdaftar dilewati.
- Rekap Excel berisi lembar Rekap Nilai, Analisis Butir, dan Matriks Jawaban. Statistik rekap mencakup rata-rata, median, simpangan baku, nilai tertinggi/terendah, dan ketuntasan jika KKM diisi.

## Persyaratan ekstensi PHP

Untuk membuat laporan dan berkas Excel, aktifkan ekstensi PHP berikut pada `php.ini`: `gd`, `zip`, `mbstring`, `fileinfo`, `xml`, `xmlreader`, `xmlwriter`, `simplexml`, `dom`, `iconv`, dan `zlib`. Periksa ekstensi aktif dengan `php -m`; setelah mengubah `php.ini`, mulai ulang server PHP.

## Lisensi

Lisensi proyek mengikuti ketentuan yang berlaku pada repositori ini. Laravel dan dependensi pihak ketiga mengikuti lisensi masing-masing.
