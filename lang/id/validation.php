<?php

/**
 * Terjemahan validasi (sebagian). Kunci yang tidak ada di sini otomatis
 * memakai bahasa cadangan (en), sehingga tidak ada pesan yang hilang.
 */
return [
    'array' => ':attribute harus berupa array.',
    'between' => [
        'numeric' => ':attribute harus di antara :min dan :max.',
        'string' => ':attribute harus di antara :min dan :max karakter.',
        'array' => ':attribute harus memiliki :min sampai :max item.',
    ],
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':attribute bukan tanggal yang valid.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'file' => ':attribute harus berupa berkas.',
    'mimes' => ':attribute harus berupa berkas bertipe: :values.',
    'uploaded' => ':attribute gagal diunggah. Periksa batas ukuran unggah pada server (upload_max_filesize / post_max_size).',
    'gt' => [
        'numeric' => ':attribute harus lebih besar dari :value.',
    ],
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'file' => ':attribute tidak boleh lebih dari :max kilobyte.',
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
        'array' => ':attribute tidak boleh lebih dari :max item.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
        'array' => ':attribute minimal memiliki :min item.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',

    'custom' => [],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'nip' => 'NIP',
        'role' => 'peran',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'nama_kelas' => 'nama kelas',
        'tingkat' => 'tingkat',
        'tahun_ajaran' => 'tahun ajaran',
        'wali_kelas_id' => 'wali kelas',
        'kelas_id' => 'kelas',
        'nis' => 'NIS',
        'nisn' => 'NISN',
        'nama' => 'nama',
        'jenis_kelamin' => 'jenis kelamin',
        'nama_ujian' => 'nama ujian',
        'mata_pelajaran' => 'mata pelajaran',
        'tanggal_ujian' => 'tanggal ujian',
        'jumlah_soal' => 'jumlah soal',
        'jumlah_pilihan' => 'jumlah pilihan',
        'kkm' => 'KKM',
        'kelompok' => 'kelompok soal',
        'kelompok.*.nama' => 'nama kelompok',
        'kelompok.*.nomor_awal' => 'nomor awal',
        'kelompok.*.nomor_akhir' => 'nomor akhir',
        'kelompok.*.bobot_total' => 'bobot total',
        'jawaban' => 'kunci jawaban',
        'siswa_id' => 'siswa',
        'file' => 'berkas',
        'berkas' => 'berkas',
        'berkas.*' => 'berkas',
    ],
];
