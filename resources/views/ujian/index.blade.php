@extends('layouts.app')

@section('title', 'Data Ujian')

@push('styles')
<style>
    .exam-actions-column { width: 270px; min-width: 270px; }
    .exam-actions { display: grid; grid-template-columns: repeat(3, minmax(72px, 1fr)); gap: .4rem; min-width: 245px; padding: .45rem; border: 1px solid #e8edf5; border-radius: .85rem; background: #f8faff; }
    .exam-actions .btn,
    .exam-actions form,
    .exam-actions form button { width: 100%; min-height: 38px; }
    .exam-actions .btn { display: inline-flex; align-items: center; justify-content: center; gap: .35rem; padding: .35rem .4rem; border: 1px solid #e6ebf2; border-radius: .6rem; color: #334155; background: #fff; font-size: .76rem; font-weight: 600; white-space: nowrap; box-shadow: 0 1px 2px rgba(15,23,42,.035); transition: background-color .15s ease, border-color .15s ease, transform .15s ease; }
    .exam-actions .btn:hover { transform: translateY(-1px); border-color: #cbd5e1; background: #f1f5f9; }
    .exam-actions .btn i { font-size: .82rem; }
    .exam-actions .btn-outline-info i { color: #0891b2; }
    .exam-actions .btn-outline-success i { color: #059669; }
    .exam-actions .btn-outline-primary i { color: #2563eb; }
    .exam-actions .btn-outline-danger i { color: #e11d48; }
    .exam-actions .btn-outline-dark i { color: #475569; }
    .exam-actions .btn-outline-secondary i { color: #64748b; }
    .exam-actions form { margin: 0; }
    .exam-actions form .btn { height: 100%; }
    @media (max-width: 768px) {
        .exam-actions-column { width: 270px; min-width: 270px; }
        .exam-actions { grid-template-columns: repeat(3, minmax(72px, 1fr)); }
    }
</style>
@endpush

@section('content')
    <div class="module-toolbar">
        <div class="module-intro">
            <h2>Data ujian</h2>
            <p>Kelola ujian, kunci jawaban, dan proses koreksi.</p>
        </div>
        <div class="module-actions">
        <form method="GET" action="{{ route('ujian.index') }}" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="width: 260px;"
                   placeholder="Cari nama ujian atau mata pelajaran">
            <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            @if (request()->filled('q'))
                <a href="{{ route('ujian.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </a>
            @endif
        </form>

        <a href="{{ route('ujian.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Buat Ujian
        </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama Ujian</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Tanggal</th>
                        <th class="text-end">Soal</th>
                        <th class="text-end">Total Poin</th>
                        <th>Kunci</th>
                        @if (auth()->user()->isAdmin())
                            <th>Guru</th>
                        @endif
                        <th class="exam-actions-column text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ujian as $u)
                        <tr>
                            <td>
                                <a href="{{ route('ujian.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->nama_ujian }}</a>
                            </td>
                            <td>{{ $u->mata_pelajaran }}</td>
                            <td>{{ $u->kelas->label }}</td>
                            <td>{{ $u->tanggal_ujian->format('d/m/Y') }}</td>
                            <td class="text-end">{{ $u->jumlah_soal }}</td>
                            <td class="text-end">{{ number_format((float) $u->total_poin, 2, ',', '.') }}</td>
                            <td>
                                @if ($u->kunci_jawaban_count === $u->jumlah_soal)
                                    <span class="badge text-bg-success">Lengkap</span>
                                @else
                                    <span class="badge text-bg-warning">{{ $u->kunci_jawaban_count }}/{{ $u->jumlah_soal }}</span>
                                @endif
                            </td>
                            @if (auth()->user()->isAdmin())
                                <td>{{ $u->guru->name }}</td>
                            @endif
                            <td class="exam-actions-column">
                                <div class="exam-actions">
                                <a href="{{ route('ujian.show', $u) }}" class="btn btn-sm btn-outline-secondary" title="Lihat detail">
                                    <i class="bi bi-eye"></i><span>Lihat</span>
                                </a>
                                <a href="{{ route('ujian.rekap', $u) }}" class="btn btn-sm btn-outline-dark" title="Rekap nilai">
                                    <i class="bi bi-bar-chart"></i><span>Rekap</span>
                                </a>
                                <a href="{{ route('ujian.koreksi.index', $u) }}" class="btn btn-sm btn-outline-info" title="Koreksi LJK">
                                    <i class="bi bi-camera"></i><span>Koreksi</span>
                                </a>
                                <a href="{{ route('ujian.kunci.edit', $u) }}" class="btn btn-sm btn-outline-success" title="Kunci jawaban">
                                    <i class="bi bi-key"></i><span>Kunci</span>
                                </a>
                                <a href="{{ route('ujian.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Ubah">
                                    <i class="bi bi-pencil"></i><span>Ubah</span>
                                </a>
                                <form method="POST" action="{{ route('ujian.destroy', $u) }}"
                                      onsubmit="return confirm('Hapus ujian {{ e($u->nama_ujian) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus ujian">
                                        <i class="bi bi-trash"></i><span>Hapus</span>
                                    </button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada data ujian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($ujian->hasPages())
            <div class="card-footer bg-white">{{ $ujian->links() }}</div>
        @endif
    </div>
@endsection
