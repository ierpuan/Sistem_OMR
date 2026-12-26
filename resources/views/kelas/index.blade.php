@extends('layouts.app')

@section('title', 'Data Kelas')

@section('content')
    <div class="module-toolbar">
        <div class="module-intro">
            <h2>Data kelas</h2>
            <p>Kelola daftar kelas, wali kelas, dan jumlah siswa.</p>
        </div>
        @if (auth()->user()->isAdmin())
        <div class="module-actions">
            <a href="{{ route('kelas.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kelas
            </a>
        </div>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Kelas</th>
                        <th>Tingkat</th>
                        <th>Tahun Ajaran</th>
                        <th>Wali Kelas</th>
                        <th class="text-end">Jumlah Siswa</th>
                        @if (auth()->user()->isAdmin())
                            <th class="text-end" style="width: 140px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kelas as $k)
                        <tr>
                            <td>{{ $kelas->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $k->nama_kelas }}</td>
                            <td>{{ $k->tingkat }}</td>
                            <td>{{ $k->tahun_ajaran }}</td>
                            <td>{{ $k->waliKelas?->name ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('siswa.index', ['kelas_id' => $k->id]) }}">{{ $k->siswa_count }}</a>
                            </td>
                            @if (auth()->user()->isAdmin())
                                <td class="text-end">
                                    <a href="{{ route('kelas.edit', $k) }}" class="btn btn-sm btn-outline-primary" title="Ubah">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('kelas.destroy', $k) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus kelas {{ e($k->nama_kelas) }} ({{ e($k->tahun_ajaran) }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($kelas->hasPages())
            <div class="card-footer bg-white">{{ $kelas->links() }}</div>
        @endif
    </div>
@endsection
