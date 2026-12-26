@extends('layouts.app')

@section('title', 'Detail Ujian')

@section('content')
    @php
        $kunciLengkap = $ujian->kunciJawaban->count() === $ujian->jumlah_soal;
        $galatKelompok = $ujian->validasiKelompok();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $ujian->nama_ujian }}</h4>
            <div class="text-muted">
                {{ $ujian->mata_pelajaran }} &middot; Kelas {{ $ujian->kelas->label }} &middot;
                {{ $ujian->tanggal_ujian->format('d/m/Y') }}
                @if (auth()->user()->isAdmin())
                    &middot; Guru: {{ $ujian->guru->name }}
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ujian.koreksi.index', $ujian) }}" class="btn btn-primary"><i class="bi bi-camera me-1"></i>Koreksi LJK</a>
            <a href="{{ route('ujian.kamera', $ujian) }}" class="btn btn-primary"><i class="bi bi-camera-video me-1"></i>Pindai Kamera</a>
            <a href="{{ route('ujian.rekap', $ujian) }}" class="btn btn-outline-primary"><i class="bi bi-bar-chart me-1"></i>Rekap Nilai</a>
            <a href="{{ route('ujian.ljk', $ujian) }}" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Unduh LJK</a>
            <a href="{{ route('ujian.kunci.edit', $ujian) }}" class="btn btn-success">
                <i class="bi bi-key me-1"></i>{{ $kunciLengkap ? 'Lihat/Ubah Kunci' : 'Isi Kunci Jawaban' }}
            </a>
            <a href="{{ route('ujian.edit', $ujian) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Ubah</a>
            <a href="{{ route('ujian.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>

    @if ($galatKelompok !== [])
        <div class="alert alert-danger">
            <strong>Kelompok soal belum valid:</strong>
            <ul class="mb-0">
                @foreach ($galatKelompok as $galat)
                    <li>{{ $galat }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Jumlah Soal</div>
                <div class="fs-4 fw-semibold">{{ $ujian->jumlah_soal }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Pilihan Jawaban</div>
                <div class="fs-4 fw-semibold">{{ implode(', ', $ujian->daftarPilihan()) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total Poin Maksimal</div>
                <div class="fs-4 fw-semibold">{{ number_format($ujian->skorMaksimal(), 2, ',', '.') }}</div>
                <div class="small text-muted">KKM: {{ $ujian->kkm !== null ? number_format((float) $ujian->kkm, 2, ',', '.') : '-' }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Kunci Jawaban</div>
                <div class="fs-4 fw-semibold">
                    @if ($kunciLengkap)
                        <span class="text-success">Lengkap</span>
                    @else
                        <span class="text-warning">{{ $ujian->kunciJawaban->count() }}/{{ $ujian->jumlah_soal }}</span>
                    @endif
                </div>
                <div class="small text-muted">Hasil koreksi: {{ $ujian->hasil_count }}</div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Kelompok Soal &amp; Bobot</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Kelompok</th>
                        <th>Nomor Soal</th>
                        <th class="text-end">Jumlah Soal</th>
                        <th class="text-end">Bobot Total</th>
                        <th class="text-end">Poin per Soal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ujian->kelompokSoal as $k)
                        <tr>
                            <td>{{ $k->urutan }}</td>
                            <td>{{ $k->nama ?? '-' }}</td>
                            <td>{{ $k->nomor_awal }} - {{ $k->nomor_akhir }}</td>
                            <td class="text-end">{{ $k->jumlahSoal() }}</td>
                            <td class="text-end">{{ number_format((float) $k->bobot_total, 2, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($k->bobotPerSoal(), 4, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="3">Total</th>
                        <th class="text-end">{{ $ujian->kelompokSoal->sum(fn ($k) => $k->jumlahSoal()) }}</th>
                        <th class="text-end">{{ number_format($ujian->skorMaksimal(), 2, ',', '.') }}</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Kunci Jawaban</div>
        <div class="card-body">
            @if ($ujian->kunciJawaban->isEmpty())
                <p class="text-muted mb-0">Kunci jawaban belum diisi.</p>
            @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($ujian->kunciJawaban as $kunci)
                        <span class="border rounded px-2 py-1 small">
                            <span class="text-muted">{{ $kunci->nomor_soal }}.</span> <strong>{{ $kunci->jawaban }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Hasil Koreksi</span>
            <a href="{{ route('ujian.koreksi.index', $ujian) }}" class="btn btn-sm btn-primary">Buka halaman koreksi</a>
        </div>
        <div class="card-body">
            @if ($ujian->hasil_count === 0)
                <p class="text-muted mb-0">Belum ada LJK yang dikoreksi.</p>
            @else
                <p class="mb-0">{{ $ujian->hasil_count }} dari {{ $ujian->kelas->siswa()->count() }} siswa sudah memiliki hasil koreksi.</p>
            @endif
        </div>
    </div>

@endsection
