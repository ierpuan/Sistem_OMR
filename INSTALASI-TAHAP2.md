# Tahap 2 — Kelas, Siswa, Ujian (+ Kelompok Soal), Kunci Jawaban

Prasyarat: Tahap 1 v2 sudah terpasang dan berjalan. TIDAK ada migrasi baru
(skema database sama dengan Tahap 1 v2).

## Cara pasang

Salin isi folder ini ke proyek Laravel (timpa file yang sama):

File yang MENIMPA file Tahap 1:
- `routes/web.php`
- `app/Models/Ujian.php`  (menambah `kunciLengkap()` dan `Ujian::galatKelompok()`)
- `resources/views/layouts/app.blade.php`  (menu Kelas, Siswa, Ujian)

File baru:
- `app/Http/Controllers/KelasController.php`, `SiswaController.php`, `UjianController.php`, `KunciJawabanController.php`
- `app/Http/Requests/UjianRequest.php`
- `app/Policies/UjianPolicy.php`  (ditemukan otomatis, tidak perlu didaftarkan)
- `resources/views/kelas/*`, `siswa/*`, `ujian/*`, `kunci/*`
- `lang/id/validation.php`, `lang/id/pagination.php`, `lang/id.json`  (pesan Bahasa Indonesia; butuh `APP_LOCALE=id`)
- `database/seeders/DataContohSeeder.php`  (opsional)

Lalu:

```bash
php artisan optimize:clear
php artisan route:list --name=kelas   # pemeriksaan cepat
php artisan db:seed --class=DataContohSeeder   # opsional: 1 kelas, 5 siswa, 1 ujian 50 soal
```

## Hak akses

| Fitur                       | Admin | Guru |
|-----------------------------|:-----:|:----:|
| Lihat daftar kelas & siswa  | ya    | ya   |
| Tambah/ubah/hapus kelas     | ya    | tidak |
| Tambah/ubah/hapus siswa     | ya    | tidak |
| Buat ujian                  | ya    | ya   |
| Lihat/ubah/hapus ujian      | semua | hanya miliknya (UjianPolicy) |
| Isi kunci jawaban           | semua | hanya ujian miliknya |

## Alur dan aturan

1. Buat ujian: isi data, jumlah soal, jumlah pilihan, lalu kelompok soal (rentang nomor + bobot total).
   Sistem menolak simpan bila kelompok tidak mencakup nomor 1..jumlah soal, bercelah, atau tumpang tindih.
2. Setelah simpan, otomatis diarahkan ke halaman kunci jawaban (ada fitur isi cepat: ketik `ABCD...`).
   Kunci harus lengkap untuk semua nomor soal.
3. Ujian yang sudah punya hasil koreksi (Tahap 3/4) DIKUNCI: kelas, jumlah soal, jumlah pilihan,
   kelompok soal, dan kunci tidak dapat diubah; nama, mata pelajaran, tanggal, KKM masih bisa.
4. Mengubah jumlah soal/pilihan pada ujian tanpa hasil akan membuang kunci yang tidak sesuai lagi.
5. Kelas tidak bisa dihapus bila masih punya siswa/ujian; siswa tidak bisa dihapus bila punya hasil;
   ujian tidak bisa dihapus bila punya hasil.

## Nama route (konvensi, jangan diubah)

`kelas.index|create|store|edit|update|destroy`, `siswa.index|create|store|edit|update|destroy`,
`ujian.index|create|store|show|edit|update|destroy`, `ujian.kunci.edit`, `ujian.kunci.update`.
Parameter route eksplisit: `{kelas}`, `{siswa}`, `{ujian}`.
