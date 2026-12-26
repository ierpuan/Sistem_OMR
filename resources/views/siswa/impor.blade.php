@extends('layouts.app')

@section('title', 'Impor Siswa')

@section('content')
    @php($ringkasan = session('ringkasan_impor'))

    @if ($ringkasan)
        <div class="alert {{ $ringkasan['dilewati'] ? 'alert-warning' : 'alert-success' }}">
            <strong>{{ $ringkasan['berhasil'] }} siswa berhasil diimpor.</strong>
            @if ($ringkasan['dilewati'])
                <div class="mt-2">Dilewati ({{ count($ringkasan['dilewati']) }}):</div>
                <ul class="mb-0">
                    @foreach ($ringkasan['dilewati'] as $d)
                        <li>{{ $d }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Impor dari Excel / CSV</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('siswa.impor.proses') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="kelas_id" class="form-label">Masukkan semua siswa ke kelas</label>
                            <select id="kelas_id" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" required>
                                <option value="">- Pilih kelas -</option>
                                @foreach ($daftarKelas as $k)
                                    <option value="{{ $k->id }}" @selected((string) old('kelas_id') === (string) $k->id)>{{ $k->label }}</option>
                                @endforeach
                            </select>
                            @error('kelas_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="file" class="form-label">Berkas (.xlsx, .xls, .csv)</label>
                            <input type="file" id="file" name="file" accept=".xlsx,.xls,.csv,.txt"
                                   class="form-control @error('file') is-invalid @enderror" required>
                            @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Impor</button>
                        <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary">Kembali</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Format berkas</div>
                <div class="card-body small">
                    <p>Baris pertama = judul kolom: <code>NIS</code>, <code>NISN</code> (boleh kosong), <code>Nama</code>, <code>Jenis Kelamin</code> (L/P).</p>
                    <ul>
                        <li>Jenis kelamin boleh <code>L</code>/<code>P</code> atau <code>Laki-laki</code>/<code>Perempuan</code>.</li>
                        <li>Format kolom NIS dan NISN sebagai <strong>teks</strong> agar angka nol di depan tidak hilang (templat sudah diatur).</li>
                        <li>NIS/NISN yang sudah terdaftar dilewati (data lama tidak ditimpa). Maksimal 500 baris.</li>
                        <li>Baris yang valid tetap diimpor walau ada baris lain yang ditolak; alasan penolakan ditampilkan.</li>
                    </ul>
                    <a href="{{ route('siswa.impor.templat') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>Unduh templat Excel</a>
                </div>
            </div>
        </div>
    </div>
@endsection
