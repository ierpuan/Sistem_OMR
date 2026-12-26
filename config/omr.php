<?php

return [
    // Alamat layanan OMR (Python/FastAPI). Jalankan: uvicorn app:app --host 127.0.0.1 --port 8001
    'url' => env('OMR_SERVICE_URL', 'http://127.0.0.1:8001'),

    // Opsional: jika layanan OMR dijalankan dengan OMR_API_KEY, isi nilai yang sama di sini.
    'api_key' => env('OMR_API_KEY'),

    // Batas waktu (detik) menunggu layanan membaca satu lembar.
    'timeout' => (int) env('OMR_TIMEOUT', 60),

    // Harus sama dengan layout.MAKS_SOAL pada layanan OMR (kapasitas satu halaman A4).
    'maks_soal' => 100,

    // Penyimpanan foto LJK: disk PRIVAT (storage/app/private), diakses lewat route berotorisasi.
    'disk' => env('OMR_DISK', 'local'),

    // Dipakai pada kop laporan PDF/Excel.
    'sekolah' => env('SEKOLAH_NAMA', 'UPT SD Negeri 257 Gresik'),

    'maks_ukuran_kb' => 10240,
    'maks_berkas_massal' => 40,
];
