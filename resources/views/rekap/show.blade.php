@extends('layouts.app')

@section('title', 'Rekap Nilai')

@section('content')
    @php
        $st = $statistik;
        $f = fn ($x) => $x === null ? '-' : number_format((float) $x, 2, ',', '.');
        $maksBar = max(1, max(array_column($distribusi, 'jumlah')));
        $warnaKategori = ['Mudah' => 'success', 'Sedang' => 'warning', 'Sukar' => 'danger', '-' => 'secondary'];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">Rekap: {{ $ujian->nama_ujian }}</h4>
            <div class="text-muted">
                {{ $ujian->mata_pelajaran }} &middot; Kelas {{ $ujian->kelas->label }} &middot;
                {{ $ujian->tanggal_ujian->format('d/m/Y') }} &middot; total {{ $f($nilai_maksimal) }} poin
                &middot; KKM {{ $ujian->kkm !== null ? $f($ujian->kkm) : '-' }}
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ujian.rekap.pdf', $ujian) }}" class="btn btn-danger"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
            <a href="{{ route('ujian.rekap.xlsx', $ujian) }}" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>

    @if ($st['belum_dikoreksi'] > 0)
        <div class="alert alert-warning py-2">
            {{ $st['belum_dikoreksi'] }} dari {{ $jumlah_siswa }} siswa belum dikoreksi; statistik hanya dari {{ $peserta }} siswa yang sudah dikoreksi.
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Peserta</div>
            <div class="fs-3 fw-semibold">{{ $peserta }} <span class="fs-6 text-muted">/ {{ $jumlah_siswa }}</span></div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Rata-rata (median {{ $f($st['median']) }})</div>
            <div class="fs-3 fw-semibold">{{ $f($st['rata_rata']) }}</div>
            <div class="small text-muted">Simpangan baku {{ $f($st['simpangan_baku']) }}</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Tertinggi / Terendah</div>
            <div class="fw-semibold"><span class="text-success">{{ $f($st['tertinggi']) }}</span> / <span class="text-danger">{{ $f($st['terendah']) }}</span></div>
            <div class="small text-muted">{{ $st['tertinggi_nama'] ?? '-' }} / {{ $st['terendah_nama'] ?? '-' }}</div>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Ketuntasan</div>
            @if ($st['tuntas'] === null)
                <div class="fs-6 text-muted">KKM belum diisi</div>
            @else
                <div class="fs-3 fw-semibold">{{ $st['persen_tuntas'] !== null ? number_format($st['persen_tuntas'], 1, ',', '.').'%' : '-' }}</div>
                <div class="small text-muted">{{ $st['tuntas'] }} tuntas, {{ $st['belum_tuntas'] }} belum</div>
            @endif
        </div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Sebaran Nilai (% dari nilai maksimal)</div>
                <div class="card-body">
                    @foreach ($distribusi as $k)
                        <div class="d-flex align-items-center mb-1 small">
                            <div style="width: 58px;">{{ $k['label'] }}</div>
                            <div class="progress flex-grow-1" style="height: 14px;">
                                <div class="progress-bar" role="progressbar" style="width: {{ $k['jumlah'] / $maksBar * 100 }}%"></div>
                            </div>
                            <div class="text-end" style="width: 30px;">{{ $k['jumlah'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Nilai Siswa</div>
                <div class="table-responsive" style="max-height: 420px;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light" style="position: sticky; top: 0;">
                            <tr>
                                <th>#</th><th>NIS</th><th>Nama</th><th class="text-end">Benar</th><th class="text-end">Salah</th>
                                <th class="text-end">Kosong</th><th class="text-end">Ganda</th><th class="text-end">Nilai</th><th>Ket.</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($baris as $b)
                                <tr>
                                    <td>{{ $b['no'] }}</td>
                                    <td>{{ $b['nis'] }}</td>
                                    <td>{{ $b['nama'] }}</td>
                                    <td class="text-end">{{ $b['benar'] ?? '-' }}</td>
                                    <td class="text-end">{{ $b['salah'] ?? '-' }}</td>
                                    <td class="text-end">{{ $b['kosong'] ?? '-' }}</td>
                                    <td class="text-end">{{ $b['ganda'] ?? '-' }}</td>
                                    <td class="text-end fw-semibold">{{ $f($b['nilai']) }}</td>
                                    <td>
                                        @if ($b['nilai'] === null) <span class="badge text-bg-secondary">Belum</span>
                                        @elseif ($b['tuntas'] === true) <span class="badge text-bg-success">Tuntas</span>
                                        @elseif ($b['tuntas'] === false) <span class="badge text-bg-danger">Belum tuntas</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if ($b['hasil_id'])
                                            <a href="{{ route('hasil.show', $b['hasil_id']) }}" class="btn btn-sm btn-outline-primary py-0" title="Lihat"><i class="bi bi-eye"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Analisis Butir Soal
            <span class="text-muted small fw-normal">(Mudah &ge; 70% benar, Sedang 30-69%, Sukar &lt; 30%)</span>
        </div>
        <div class="table-responsive" style="max-height: 460px;">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light" style="position: sticky; top: 0;">
                    <tr><th>No.</th><th>Kelompok</th><th class="text-end">Poin</th><th class="text-end">Benar</th><th style="width: 28%;">% Benar</th><th>Kategori</th><th>Pengecoh terbanyak</th></tr>
                </thead>
                <tbody>
                    @foreach ($butir as $b)
                        <tr>
                            <td>{{ $b['nomor'] }}</td>
                            <td>{{ $b['kelompok'] }}</td>
                            <td class="text-end">{{ number_format($b['poin'], 2, ',', '.') }}</td>
                            <td class="text-end">{{ $b['benar'] }}</td>
                            <td>
                                @if ($b['persen_benar'] !== null)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 10px;"><div class="progress-bar bg-{{ $warnaKategori[$b['kategori']] }}" style="width: {{ $b['persen_benar'] }}%"></div></div>
                                        <span class="small">{{ number_format($b['persen_benar'], 1, ',', '.') }}%</span>
                                    </div>
                                @else - @endif
                            </td>
                            <td><span class="badge text-bg-{{ $warnaKategori[$b['kategori']] }}">{{ $b['kategori'] }}</span></td>
                            <td>{{ $b['pengecoh'] ? $b['pengecoh'].' ('.$b['pengecoh_jumlah'].' siswa)' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
