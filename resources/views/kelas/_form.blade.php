<div class="row">
    <div class="col-md-4 mb-3">
        <label for="nama_kelas" class="form-label">Nama Kelas</label>
        <input type="text" id="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}"
               class="form-control @error('nama_kelas') is-invalid @enderror" placeholder="contoh: 6A" required>
        @error('nama_kelas') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="tingkat" class="form-label">Tingkat</label>
        <select id="tingkat" name="tingkat" class="form-select @error('tingkat') is-invalid @enderror" required>
            <option value="">- Pilih -</option>
            @for ($t = 1; $t <= 6; $t++)
                <option value="{{ $t }}" @selected((string) old('tingkat', $kelas->tingkat) === (string) $t)>Kelas {{ $t }}</option>
            @endfor
        </select>
        @error('tingkat') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="tahun_ajaran" class="form-label">Tahun Ajaran</label>
        <input type="text" id="tahun_ajaran" name="tahun_ajaran" value="{{ old('tahun_ajaran', $kelas->tahun_ajaran) }}"
               class="form-control @error('tahun_ajaran') is-invalid @enderror" placeholder="2026/2027" required>
        @error('tahun_ajaran') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mb-3">
    <label for="wali_kelas_id" class="form-label">Wali Kelas <span class="text-muted">(opsional)</span></label>
    <select id="wali_kelas_id" name="wali_kelas_id" class="form-select @error('wali_kelas_id') is-invalid @enderror">
        <option value="">- Belum ditentukan -</option>
        @foreach ($daftarGuru as $guru)
            <option value="{{ $guru->id }}" @selected((string) old('wali_kelas_id', $kelas->wali_kelas_id) === (string) $guru->id)>
                {{ $guru->name }}
            </option>
        @endforeach
    </select>
    @error('wali_kelas_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
