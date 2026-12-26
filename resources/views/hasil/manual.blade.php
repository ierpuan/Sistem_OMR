@extends('layouts.app')

@section('title', 'Koreksi Manual')

@section('content')
    @php
        $ujian = $hasil->ujian;
        $perlu = fn ($d) => in_array($d->nomor_soal, $ragu, true) || in_array($d->status, ['kosong', 'ganda'], true);
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">Koreksi Manual: {{ $hasil->siswa->nama }}</h4>
            <div class="text-muted">{{ $ujian->nama_ujian }} &middot; {{ $ujian->jumlah_soal }} soal &middot; NIS {{ $hasil->siswa->nis }}</div>
        </div>
        <a href="{{ route('hasil.show', $hasil) }}" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <div class="alert alert-info py-2">
        Samakan jawaban dengan gambar LJK. Baris kuning = perlu diperiksa (ragu, kosong, atau ganda). Pilih <strong>Kosong</strong>
        bila siswa tidak menjawab dan <strong>Ganda</strong> bila lebih dari satu bulatan dihitamkan. Nilai dihitung ulang saat disimpan.
    </div>

    @error('jawaban') <div class="alert alert-danger">{{ $message }}</div> @enderror

    <form method="POST" action="{{ route('hasil.manual.update', $hasil) }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm" style="position: sticky; top: 12px;">
                    <div class="card-header bg-white fw-semibold">Gambar LJK</div>
                    <div class="card-body text-center" style="max-height: 80vh; overflow: auto;">
                        @if ($adaAnotasi)
                            <img src="{{ route('hasil.gambar', [$hasil, 'anotasi']) }}" class="img-fluid border" alt="LJK beranotasi">
                        @elseif ($hasil->file_lembar)
                            <img src="{{ route('hasil.gambar', [$hasil, 'asli']) }}" class="img-fluid border" alt="LJK">
                        @else
                            <p class="text-muted mb-0">Gambar tidak tersedia.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">Jawaban per Soal</span>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="hanyaPerlu">
                            <label class="form-check-label small" for="hanyaPerlu">Hanya yang perlu diperiksa</label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th>No.</th><th>Kunci</th><th>Jawaban siswa</th></tr></thead>
                            <tbody>
                                @foreach ($hasil->detail as $d)
                                    @php
                                        $nilaiSekarang = old('jawaban.'.$d->nomor_soal, $d->status === 'ganda' ? '*' : ($d->jawaban_siswa ?? ''));
                                    @endphp
                                    <tr class="baris-soal {{ $perlu($d) ? 'table-warning perlu' : '' }}">
                                        <td>{{ $d->nomor_soal }}</td>
                                        <td class="text-muted">{{ $d->jawaban_kunci }}</td>
                                        <td>
                                            @foreach ($pilihan as $huruf)
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="jawaban[{{ $d->nomor_soal }}]" id="m{{ $d->nomor_soal }}{{ $huruf }}"
                                                           value="{{ $huruf }}" @checked((string) $nilaiSekarang === $huruf)>
                                                    <label class="form-check-label" for="m{{ $d->nomor_soal }}{{ $huruf }}">{{ $huruf }}</label>
                                                </div>
                                            @endforeach
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="jawaban[{{ $d->nomor_soal }}]" id="m{{ $d->nomor_soal }}k" value="" @checked((string) $nilaiSekarang === '')>
                                                <label class="form-check-label text-muted" for="m{{ $d->nomor_soal }}k">Kosong</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="jawaban[{{ $d->nomor_soal }}]" id="m{{ $d->nomor_soal }}g" value="*" @checked((string) $nilaiSekarang === '*')>
                                                <label class="form-check-label text-muted" for="m{{ $d->nomor_soal }}g">Ganda</label>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan &amp; Hitung Ulang</button>
                        <a href="{{ route('hasil.show', $hasil) }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.getElementById('hanyaPerlu').addEventListener('change', function (e) {
    document.querySelectorAll('.baris-soal').forEach(function (tr) {
        tr.classList.toggle('d-none', e.target.checked && !tr.classList.contains('perlu'));
    });
});
</script>
@endpush
