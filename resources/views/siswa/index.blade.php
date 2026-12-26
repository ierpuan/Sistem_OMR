@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    <div class="module-toolbar">
        <div class="module-intro">
            <h2>Data siswa</h2>
            <p>Temukan dan kelola siswa berdasarkan kelas.</p>
        </div>
        <div class="module-actions">
        <form method="GET" action="{{ route('siswa.index') }}" class="d-flex flex-wrap gap-2">
            <select name="kelas_id" class="form-select" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua kelas</option>
                @foreach ($daftarKelas as $k)
                    <option value="{{ $k->id }}" @selected((string) request('kelas_id') === (string) $k->id)>{{ $k->label }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="width: 220px;"
                   placeholder="Cari nama atau NIS">
            <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            @if (request()->hasAny(['q', 'kelas_id']))
                <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                </a>
            @endif
        </form>

        @if (auth()->user()->isAdmin())
                <a href="{{ route('siswa.impor') }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Impor Excel
                </a>
                <a href="{{ route('siswa.create', request()->only('kelas_id')) }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Siswa
                </a>
        @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>NIS</th>
                        <th>NISN</th>
                        <th>Nama</th>
                        <th>L/P</th>
                        <th>Kelas</th>
                        @if (auth()->user()->isAdmin())
                            <th class="text-end" style="width: 140px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswa as $s)
                        <tr>
                            <td>{{ $siswa->firstItem() + $loop->index }}</td>
                            <td>{{ $s->nis }}</td>
                            <td>{{ $s->nisn ?? '-' }}</td>
                            <td>{{ $s->nama }}</td>
                            <td>{{ $s->jenis_kelamin }}</td>
                            <td>{{ $s->kelas->label }}</td>
                            @if (auth()->user()->isAdmin())
                                <td class="text-end">
                                    <a href="{{ route('siswa.edit', $s) }}" class="btn btn-sm btn-outline-primary" title="Ubah">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('siswa.destroy', $s) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus siswa {{ e($s->nama) }}?')">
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
                            <td colspan="7" class="text-center text-muted py-4">Tidak ada data siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($siswa->hasPages())
            <div class="card-footer bg-white">{{ $siswa->links() }}</div>
        @endif
    </div>
@endsection
