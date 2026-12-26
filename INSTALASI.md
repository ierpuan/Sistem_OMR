# Sistem Penilaian Siswa OMR — Tahap 1 (Fondasi)

Isi paket: migrasi seluruh tabel, model + relasi, autentikasi, middleware peran,
dashboard, dan kelola pengguna (admin). Target: Laravel 11 atau 12, PHP 8.2+, MySQL.

## 1. Pasang proyek

```bash
composer create-project laravel/laravel sistem-penilaian-omr
cd sistem-penilaian-omr
```

Salin SELURUH isi folder paket ini ke dalam proyek (timpa file yang sama):

- `bootstrap/app.php`                      → menimpa bawaan
- `routes/web.php`                         → menimpa bawaan
- `app/Providers/AppServiceProvider.php`   → menimpa bawaan
- `app/Models/User.php`                    → menimpa bawaan
- `database/migrations/0001_01_01_000000_create_users_table.php` → menimpa bawaan
- `database/seeders/DatabaseSeeder.php`    → menimpa bawaan
- sisanya adalah file baru

## 2. Konfigurasi `.env`

```env
APP_NAME="Penilaian OMR"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_penilaian_omr
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong `sistem_penilaian_omr` di MySQL terlebih dahulu.

## 3. Migrasi & data awal

```bash
php artisan migrate --seed
# jika sebelumnya sudah pernah migrate: php artisan migrate:fresh --seed
php artisan serve
```

Buka http://127.0.0.1:8000 lalu login:

| Peran | Email              | Kata sandi |
|-------|--------------------|------------|
| Admin | admin@sekolah.test | password   |
| Guru  | guru@sekolah.test  | password   |

Segera ganti kata sandi lewat menu Pengguna (admin).

## Jika sebelumnya sudah menjalankan versi pertama

Skema berubah (nilai berbobot per kelompok soal). Karena belum ada data penting,
jalankan ulang: `php artisan migrate:fresh --seed` (SEMUA data lama terhapus).

## Konvensi yang dipakai di semua tahap (jangan diubah)

| Tabel             | Model           | Catatan |
|-------------------|-----------------|---------|
| `users`           | `User`          | `role` = `admin` / `guru`; ada `nip` |
| `kelas`           | `Kelas`         | `nama_kelas`, `tingkat`, `tahun_ajaran`, `wali_kelas_id` |
| `siswa`           | `Siswa`         | `kelas_id`, `nis`, `nisn`, `nama`, `jenis_kelamin` (L/P) |
| `ujian`           | `Ujian`         | `user_id` (guru), `kelas_id`, `jumlah_soal`, `jumlah_pilihan`, `kkm` (opsional) |
| `kelompok_soal`   | `KelompokSoal`  | `ujian_id`, `urutan`, `nama`, `nomor_awal`, `nomor_akhir`, `bobot_total` |
| `kunci_jawaban`   | `KunciJawaban`  | `ujian_id`, `nomor_soal`, `jawaban` (A-E) |
| `hasil`           | `Hasil`         | `ujian_id`, `siswa_id`, `user_id`, `file_lembar`, `jumlah_benar/salah/kosong/ganda`, `nilai`, `nilai_maksimal`, `status` |
| `detail_jawaban`  | `DetailJawaban` | `hasil_id`, `nomor_soal`, `jawaban_siswa`, `jawaban_kunci`, `status`, `skor` |

Aturan penilaian (bobot ditentukan guru, TIDAK ada angka tetap di kode):

- Guru membagi soal menjadi kelompok (`kelompok_soal`), masing-masing dengan rentang nomor
  dan `bobot_total` (total poin kelompok). Contoh: 50 soal -> no. 1-20 bobot 50, no. 21-35 bobot 25,
  no. 36-50 bobot 25. Angka ini hanya contoh; tiap ujian bebas menentukan.
- Poin per soal = `bobot_total` / jumlah soal kelompok (`KelompokSoal::bobotPerSoal()`).
- Total poin maksimal = jumlah `bobot_total` semua kelompok (`Ujian::skorMaksimal()`); tidak harus 100.
- Nilai siswa = jumlah poin soal yang benar (`Ujian::hitungNilai($nomorBenar)`), dibulatkan 2 desimal.
- Kelompok harus berurutan, tanpa celah/tumpang tindih, dan mencakup 1..`jumlah_soal`
  (`Ujian::validasiKelompok()`).
- `hasil.nilai_maksimal` menyimpan salinan total poin maksimal saat koreksi; `detail_jawaban.skor`
  menyimpan poin per soal (0 jika tidak benar).
- `kkm` opsional; `Hasil::tuntas()` bernilai null bila ujian tidak punya KKM.

Aturan data lain:

- Setiap model memakai `$table` eksplisit (nama tabel bahasa Indonesia, tidak dipluralkan Laravel).
- `jumlah_benar + jumlah_salah + jumlah_kosong + jumlah_ganda = jumlah_soal`.
- Jawaban ganda dihitung tidak benar; `jawaban_siswa` diisi NULL untuk status `kosong` dan `ganda`.
- Satu siswa satu hasil per ujian (`unique ujian_id + siswa_id`); unggah ulang menimpa hasil lama.
- Status hasil: `diproses`, `selesai`, `gagal` (konstanta di `Hasil`).
- Nama route: `login`, `logout`, `dashboard`, `users.*`; Tahap 2 menambah `kelas.*`, `siswa.*`, `ujian.*`.
- Guru hanya mengakses ujian miliknya (`ujian.user_id`); admin mengakses semua.
