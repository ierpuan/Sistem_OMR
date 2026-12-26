@extends('layouts.app')

@section('title', 'Hasil Koreksi')

@section('content')
    @php
        $ujian = $hasil->ujian;
        $selesai = $hasil->status === 'selesai';
        $tuntas = $selesai ? $hasil->tuntas() : null;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $hasil->siswa->nama }}</h4>
            <div class="text-muted">
                NIS {{ $hasil->siswa->nis }} &middot; Kelas {{ $hasil->siswa->kelas->label }} &middot;
                {{ $ujian->nama_ujian }} ({{ $ujian->mata_pelajaran }})
            </div>
            <div class="text-muted small">
                Diunggah oleh {{ $hasil->guru->name }}
                @if ($hasil->dikoreksi_pada) &middot; dikoreksi {{ $hasil->dikoreksi_pada->format('d/m/Y H:i') }} @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($selesai)
                <a href="{{ route('hasil.manual', $hasil) }}" class="btn btn-warning"><i class="bi bi-pencil-square me-1"></i>Koreksi Manual</a>
                <a href="{{ route('hasil.pdf', $hasil) }}" class="btn btn-danger"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            @endif
            <a href="{{ route('ujian.koreksi.index', $ujian) }}" class="btn btn-outline-secondary">Kembali</a>
            <form method="POST" action="{{ route('hasil.destroy', $hasil) }}"
                  onsubmit="return confirm('Hapus hasil koreksi {{ e($hasil->siswa->nama) }}? Foto LJK ikut terhapus.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
            </form>
        </div>
    </div>

    @if ($hasil->status === 'gagal')
        <div class="alert alert-danger"><strong>Lembar gagal dibaca:</strong> {{ $hasil->catatan }}</div>
    @elseif ($hasil->catatan)
        <div class="alert alert-warning">
            <strong>Perlu diperiksa:</strong>
            @foreach (explode("\n", $hasil->catatan) as $baris)
                <div>{{ $baris }}</div>
            @endforeach
        </div>
    @endif

    @if ($selesai)
        <div class="row g-3 mb-3">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <div class="text-muted small">Nilai</div>
                    <div class="fs-3 fw-semibold">{{ number_format((float) $hasil->nilai, 2, ',', '.') }}
                        <span class="fs-6 text-muted">/ {{ number_format((float) $hasil->nilai_maksimal, 2, ',', '.') }}</span></div>
                    @if ($tuntas === true) <span class="badge text-bg-success">Tuntas</span>
                    @elseif ($tuntas === false) <span class="badge text-bg-danger">Belum tuntas (KKM {{ number_format((float) $ujian->kkm, 2, ',', '.') }})</span>
                    @endif
                </div></div>
            </div>
            <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Benar</div><div class="fs-3 fw-semibold text-success">{{ $hasil->jumlah_benar }}</div>
            </div></div></div>
            <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Salah</div><div class="fs-3 fw-semibold text-danger">{{ $hasil->jumlah_salah }}</div>
            </div></div></div>
            <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Kosong / Ganda</div>
                <div class="fs-3 fw-semibold">{{ $hasil->jumlah_kosong }} <span class="text-muted">/</span> {{ $hasil->jumlah_ganda }}</div>
            </div></div></div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Gambar LJK</span>
                    @if ($hasil->file_lembar)
                        <a href="{{ route('hasil.gambar', [$hasil, 'asli']) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Foto asli</a>
                    @endif
                </div>
                <div class="card-body text-center">
                    @if ($adaAnotasi)
                        <a href="{{ route('hasil.gambar', [$hasil, 'anotasi']) }}" target="_blank">
                            <img src="{{ route('hasil.gambar', [$hasil, 'anotasi']) }}" class="img-fluid border" alt="LJK beranotasi">
                        </a>
                        <div class="small text-muted mt-2">Hijau = benar, merah = salah/ganda, biru = kunci, oranye = kosong, kuning = ragu.</div>
                    @else
                        <p class="text-muted mb-0">Gambar anotasi tidak tersedia.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Rincian per Soal</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>Jawaban Siswa</th>
                                <th>Kunci</th>
                                <th>Status</th>
                                <th class="text-end">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($hasil->detail as $d)
                                <tr>
                                    <td>{{ $d->nomor_soal }}</td>
                                    <td>{{ $d->status === 'ganda' ? 'GANDA' : ($d->jawaban_siswa ?? '-') }}</td>
                                    <td>{{ $d->jawaban_kunci }}</td>
                                    <td>
                                        @php($warna = ['benar' => 'success', 'salah' => 'danger', 'kosong' => 'secondary', 'ganda' => 'warning'][$d->status])
                                        <span class="badge text-bg-{{ $warna }}">{{ ucfirst($d->status) }}</span>
                                    </td>
                                    <td class="text-end">{{ number_format((float) $d->skor, 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada rincian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
