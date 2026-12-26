@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
    .dashboard-welcome {
        position: relative;
        overflow: hidden;
        margin-bottom: 1.5rem;
        padding: clamp(1.4rem, 3vw, 2.2rem);
        border-radius: 1.25rem;
        color: #fff;
        background: radial-gradient(ellipse at 90% 5%, rgba(96,165,250,.5), transparent 34%),
                    linear-gradient(120deg, #14284b, #1e40af 65%, #2563eb);
        box-shadow: 0 16px 36px rgba(30,64,175,.16);
    }
    .dashboard-welcome::after { position: absolute; right: -3rem; bottom: -7rem; width: 17rem; height: 17rem; border: 1px solid rgba(255,255,255,.18); border-radius: 50%; box-shadow: 0 0 0 28px rgba(255,255,255,.04), 0 0 0 62px rgba(255,255,255,.03); content: ""; }
    .dashboard-welcome > * { position: relative; z-index: 1; }
    .dashboard-welcome .eyebrow { color: #bfdbfe; font-size: .75rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    .dashboard-welcome h1 { margin: .55rem 0; font-size: clamp(1.45rem, 3vw, 2rem); font-weight: 750; letter-spacing: -.035em; }
    .dashboard-welcome p { max-width: 560px; margin: 0; color: rgba(255,255,255,.78); }
    .dashboard-stat { border: 1px solid #e8edf5 !important; box-shadow: 0 8px 24px rgba(15,23,42,.045) !important; transition: transform .18s ease, box-shadow .18s ease; }
    .dashboard-stat:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(15,23,42,.08) !important; }
    .dashboard-stat .card-body { padding: 1.15rem; }
    .dashboard-stat-icon { display: grid; flex: 0 0 48px; width: 48px; height: 48px; place-items: center; border-radius: 15px; font-size: 1.3rem; }
    .dashboard-stat-value { color: #172b4d; font-size: 1.55rem; font-weight: 750; line-height: 1.2; }
    .dashboard-stat-label { color: #64748b; font-size: .82rem; }
    .dashboard-table { overflow: hidden; border: 1px solid #e8edf5 !important; box-shadow: 0 8px 24px rgba(15,23,42,.045) !important; }
    .dashboard-table .card-header { display: flex; align-items: center; justify-content: space-between; min-height: 58px; }
    .dashboard-table .table { --bs-table-bg: transparent; }
    .dashboard-table thead th { color: #64748b; font-size: .75rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
    @media (max-width: 420px) {
        .dashboard-stat .card-body { align-items: flex-start !important; flex-direction: column; gap: .75rem; }
        .dashboard-stat .dashboard-stat-icon { width: 40px; height: 40px; flex-basis: 40px; border-radius: 12px; }
        .dashboard-stat-value { font-size: 1.3rem; }
        .dashboard-table .card-header { align-items: flex-start; }
    }
</style>
@endpush

@section('content')
    <section class="dashboard-welcome">
        <span class="eyebrow">Ringkasan sistem</span>
        <h1>Selamat datang di Penilaian OMR</h1>
        <p>Pantau data kelas, siswa, ujian, dan hasil koreksi dari satu tempat.</p>
    </section>

    <div class="row g-3 mb-4">
        @php
            $kartu = [
                ['label' => 'Kelas', 'nilai' => $statistik['kelas'], 'ikon' => 'bi-building', 'warna' => 'primary'],
                ['label' => 'Siswa', 'nilai' => $statistik['siswa'], 'ikon' => 'bi-mortarboard', 'warna' => 'success'],
                ['label' => 'Ujian', 'nilai' => $statistik['ujian'], 'ikon' => 'bi-journal-text', 'warna' => 'warning'],
                ['label' => 'LJK Terkoreksi', 'nilai' => $statistik['hasil'], 'ikon' => 'bi-check2-square', 'warna' => 'info'],
            ];
        @endphp

        @foreach ($kartu as $k)
            <div class="col-6 col-lg-3">
                <div class="card dashboard-stat h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="dashboard-stat-icon bg-{{ $k['warna'] }}-subtle text-{{ $k['warna'] }} me-3">
                            <i class="bi {{ $k['ikon'] }}"></i>
                        </div>
                        <div>
                            <div class="dashboard-stat-label">{{ $k['label'] }}</div>
                            <div class="dashboard-stat-value">{{ number_format($k['nilai']) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card dashboard-table">
        <div class="card-header bg-white fw-semibold"><span>Ujian Terbaru</span><i class="bi bi-journal-check text-primary"></i></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama Ujian</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Tanggal</th>
                        <th class="text-end">Jumlah Soal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ujianTerbaru as $ujian)
                        <tr>
                            <td>{{ $ujian->nama_ujian }}</td>
                            <td>{{ $ujian->mata_pelajaran }}</td>
                            <td>{{ $ujian->kelas->label }}</td>
                            <td>{{ $ujian->tanggal_ujian->format('d/m/Y') }}</td>
                            <td class="text-end">{{ $ujian->jumlah_soal }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada data ujian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
