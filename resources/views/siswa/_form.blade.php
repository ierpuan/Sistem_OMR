<div class="mb-3">
    <label for="kelas_id" class="form-label">Kelas</label>
    <select id="kelas_id" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" required>
        <option value="">- Pilih kelas -</option>
        @foreach ($daftarKelas as $k)
            <option value="{{ $k->id }}" @selected((string) old('kelas_id', $siswa->kelas_id) === (string) $k->id)>{{ $k->label }}</option>
        @endforeach
    </select>
    @error('kelas_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="nis" class="form-label">NIS</label>
        <input type="text" id="nis" name="nis" value="{{ old('nis', $siswa->nis) }}"
               class="form-control @error('nis') is-invalid @enderror" required>
        @error('nis') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="nisn" class="form-label">NISN <span class="text-muted">(opsional)</span></label>
        <input type="text" id="nisn" name="nisn" value="{{ old('nisn', $siswa->nisn) }}"
               class="form-control @error('nisn') is-invalid @enderror">
        @error('nisn') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mb-3">
    <label for="nama" class="form-label">Nama Lengkap</label>
    <input type="text" id="nama" name="nama" value="{{ old('nama', $siswa->nama) }}"
           class="form-control @error('nama') is-invalid @enderror" required>
    @error('nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="mb-3">
    <label class="form-label d-block">Jenis Kelamin</label>
    @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $nilai => $label)
        <div class="form-check form-check-inline">
            <input class="form-check-input @error('jenis_kelamin') is-invalid @enderror" type="radio" name="jenis_kelamin"
                   id="jk_{{ $nilai }}" value="{{ $nilai }}" @checked(old('jenis_kelamin', $siswa->jenis_kelamin) === $nilai) required>
            <label class="form-check-label" for="jk_{{ $nilai }}">{{ $label }}</label>
        </div>
    @endforeach
    @error('jenis_kelamin') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
</div>
