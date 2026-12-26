@extends('layouts.app')

@section('title', 'Kunci Jawaban')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $ujian->nama_ujian }}</h4>
            <div class="text-muted">
                {{ $ujian->mata_pelajaran }} &middot; Kelas {{ $ujian->kelas->label }} &middot;
                {{ $ujian->jumlah_soal }} soal &middot; pilihan {{ implode(', ', $ujian->daftarPilihan()) }}
            </div>
        </div>
        <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary">Kembali</a>
    </div>

    @if ($terkunci)
        <div class="alert alert-warning">
            <i class="bi bi-lock me-1"></i>Kunci jawaban dikunci karena ujian ini sudah memiliki hasil koreksi.
        </div>
    @endif

    @error('jawaban')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @unless ($terkunci)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <label for="isiCepat" class="form-label fw-semibold">Isi cepat</label>
                <div class="input-group">
                    <input type="text" id="isiCepat" class="form-control font-monospace"
                           placeholder="Ketik {{ $ujian->jumlah_soal }} huruf berurutan, contoh: ABCDABCD...">
                    <button type="button" id="terapkanKunci" class="btn btn-outline-primary">Terapkan</button>
                </div>
                <div class="form-text">Spasi dan tanda baca diabaikan. Panjang harus tepat {{ $ujian->jumlah_soal }} huruf.</div>
            </div>
        </div>
    @endunless

    <form method="POST" action="{{ route('ujian.kunci.update', $ujian) }}">
        @csrf
        @method('PUT')

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">No.</th>
                            <th class="text-end" style="width: 110px;">Poin</th>
                            <th>Jawaban benar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ujian->kelompokSoal as $k)
                            <tr class="table-secondary">
                                <td colspan="3" class="small fw-semibold">
                                    {{ $k->nama ?? 'Kelompok '.$k->urutan }}
                                    &middot; soal {{ $k->nomor_awal }}-{{ $k->nomor_akhir }}
                                    &middot; bobot total {{ number_format((float) $k->bobot_total, 2, ',', '.') }}
                                </td>
                            </tr>
                            @foreach (range($k->nomor_awal, $k->nomor_akhir) as $nomor)
                                @php($terpilih = old('jawaban.'.$nomor, $kunci[$nomor] ?? null))
                                <tr>
                                    <td>{{ $nomor }}</td>
                                    <td class="text-end text-muted small">{{ number_format($k->bobotPerSoal(), 2, ',', '.') }}</td>
                                    <td>
                                        @foreach ($ujian->daftarPilihan() as $huruf)
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio"
                                                       name="jawaban[{{ $nomor }}]" id="j-{{ $nomor }}-{{ $huruf }}"
                                                       value="{{ $huruf }}" @checked($terpilih === $huruf) @disabled($terkunci)>
                                                <label class="form-check-label" for="j-{{ $nomor }}-{{ $huruf }}">{{ $huruf }}</label>
                                            </div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($terkunci)
                <div class="card-footer bg-white d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Kunci Jawaban</button>
                    <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            @endunless
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const tombol = document.getElementById('terapkanKunci');
    if (!tombol) return;

    const pilihan = @json($ujian->daftarPilihan());
    const jumlahSoal = {{ $ujian->jumlah_soal }};

    tombol.addEventListener('click', function () {
        const teks = document.getElementById('isiCepat').value.toUpperCase().replace(/[^A-Z]/g, '');

        if (teks.length !== jumlahSoal) {
            alert('Panjang kunci harus tepat ' + jumlahSoal + ' huruf (sekarang ' + teks.length + ').');
            return;
        }

        for (let i = 0; i < jumlahSoal; i++) {
            if (!pilihan.includes(teks[i])) {
                alert('Huruf "' + teks[i] + '" pada soal nomor ' + (i + 1) + ' tidak valid. Pilihan: ' + pilihan.join(', ') + '.');
                return;
            }
        }

        for (let i = 0; i < jumlahSoal; i++) {
            document.getElementById('j-' + (i + 1) + '-' + teks[i]).checked = true;
        }
    });
})();
</script>
@endpush
