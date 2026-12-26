{{-- Satu baris kelompok soal. Variabel: $i (indeks), $b (nilai), $terkunci --}}
<div class="baris-kelompok border rounded p-3 mb-2">
    <div class="row g-2 align-items-start">
        <div class="col-md-3">
            <label class="form-label small mb-1">Nama kelompok <span class="text-muted">(opsional)</span></label>
            <input type="text" name="kelompok[{{ $i }}][nama]" value="{{ $b['nama'] ?? '' }}"
                   class="form-control form-control-sm @error('kelompok.'.$i.'.nama') is-invalid @enderror"
                   placeholder="Bagian A" @disabled($terkunci)>
            @error('kelompok.'.$i.'.nama') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-2 col-4">
            <label class="form-label small mb-1">Nomor awal</label>
            <input type="number" min="1" name="kelompok[{{ $i }}][nomor_awal]" value="{{ $b['nomor_awal'] ?? '' }}"
                   class="form-control form-control-sm @error('kelompok.'.$i.'.nomor_awal') is-invalid @enderror"
                   @disabled($terkunci)>
            @error('kelompok.'.$i.'.nomor_awal') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-2 col-4">
            <label class="form-label small mb-1">Nomor akhir</label>
            <input type="number" min="1" name="kelompok[{{ $i }}][nomor_akhir]" value="{{ $b['nomor_akhir'] ?? '' }}"
                   class="form-control form-control-sm @error('kelompok.'.$i.'.nomor_akhir') is-invalid @enderror"
                   @disabled($terkunci)>
            @error('kelompok.'.$i.'.nomor_akhir') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-3 col-4">
            <label class="form-label small mb-1">Bobot total (poin kelompok)</label>
            <input type="number" min="0.01" step="0.01" name="kelompok[{{ $i }}][bobot_total]" value="{{ $b['bobot_total'] ?? '' }}"
                   class="form-control form-control-sm @error('kelompok.'.$i.'.bobot_total') is-invalid @enderror"
                   @disabled($terkunci)>
            @error('kelompok.'.$i.'.bobot_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-2 text-end pt-md-4">
            @unless ($terkunci)
                <button type="button" class="btn btn-sm btn-outline-danger hapus-kelompok" title="Hapus kelompok">
                    <i class="bi bi-trash"></i>
                </button>
            @endunless
        </div>
    </div>
</div>
