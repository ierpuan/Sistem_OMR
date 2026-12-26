@extends('layouts.app')

@section('title', 'Koreksi LJK')

@section('content')
    @php
        $siap = $galat === [];
        $ringkasan = session('ringkasan_massal');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $ujian->nama_ujian }}</h4>
            <div class="text-muted">
                {{ $ujian->mata_pelajaran }} &middot; Kelas {{ $ujian->kelas->label }} &middot;
                {{ $ujian->jumlah_soal }} soal &middot; total {{ number_format($ujian->skorMaksimal(), 2, ',', '.') }} poin
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if ($layananAktif)
                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Layanan OMR aktif</span>
            @else
                <span class="badge text-bg-danger"><i class="bi bi-x-circle me-1"></i>Layanan OMR tidak aktif</span>
            @endif
            <a href="{{ route('ujian.rekap', $ujian) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart me-1"></i>Rekap Nilai</a>
            <a href="{{ route('ujian.kamera', $ujian) }}" class="btn btn-primary btn-sm"><i class="bi bi-camera-video me-1"></i>Pindai Kamera</a>
            <a href="{{ route('ujian.ljk', $ujian) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Unduh LJK (PDF)</a>
            <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    @unless ($layananAktif)
        <div class="alert alert-warning">
            Layanan OMR belum dapat dihubungi. Jalankan di folder <code>omr-service</code>:
            <code>uvicorn app:app --host 127.0.0.1 --port 8001</code>
        </div>
    @endunless

    @unless ($siap)
        <div class="alert alert-danger">
            <strong>Ujian belum siap dikoreksi:</strong>
            <ul class="mb-2">
                @foreach ($galat as $g)
                    <li>{{ $g }}</li>
                @endforeach
            </ul>
            <a href="{{ route('ujian.kunci.edit', $ujian) }}" class="btn btn-sm btn-outline-danger">Lengkapi kunci</a>
            <a href="{{ route('ujian.edit', $ujian) }}" class="btn btn-sm btn-outline-danger">Ubah kelompok soal</a>
        </div>
    @endunless

    @if ($ringkasan)
        <div class="alert {{ $ringkasan['masalah'] ? 'alert-warning' : 'alert-success' }}">
            <strong>{{ $ringkasan['berhasil'] }} lembar berhasil dikoreksi.</strong>
            @if ($ringkasan['masalah'])
                <div class="mt-2">Perlu perhatian ({{ count($ringkasan['masalah']) }}):</div>
                <ul class="mb-0">
                    @foreach ($ringkasan['masalah'] as $m)
                        <li>{{ $m }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($siap)
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Koreksi satu siswa</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('ujian.koreksi.store', $ujian) }}" enctype="multipart/form-data" class="form-proses">
                            @csrf
                            <div class="mb-3">
                                <label for="siswa_id" class="form-label">Siswa</label>
                                <select id="siswa_id" name="siswa_id" class="form-select @error('siswa_id') is-invalid @enderror" required>
                                    <option value="">- Pilih siswa -</option>
                                    @foreach ($daftarSiswa as $s)
                                        <option value="{{ $s->id }}" @selected((string) old('siswa_id') === (string) $s->id)>
                                            {{ $s->nama }} ({{ $s->nis }}){{ isset($hasil[$s->id]) && $hasil[$s->id]->status === 'selesai' ? ' - sudah dikoreksi' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('siswa_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="file" class="form-label">Foto/scan LJK (JPG atau PNG)</label>
                                <input type="file" id="file" name="file" accept="image/jpeg,image/png"
                                       class="form-control @error('file') is-invalid @enderror" required>
                                @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Pastikan keempat kotak hitam di sudut terlihat. Mengunggah ulang menimpa hasil sebelumnya.</div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Koreksi</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Koreksi massal</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('ujian.koreksi.massal', $ujian) }}" enctype="multipart/form-data" class="form-proses">
                            @csrf
                            <div class="mb-3">
                                <label for="berkas" class="form-label">Banyak foto LJK sekaligus</label>
                                <input type="file" id="berkas" name="berkas[]" multiple accept="image/jpeg,image/png"
                                       class="form-control @error('berkas') is-invalid @enderror @error('berkas.*') is-invalid @enderror" required>
                                @error('berkas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                @error('berkas.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">
                                    Nama berkas harus sama dengan <strong>NIS</strong> siswa, contoh <code>2026001.jpg</code>.
                                    Maksimal {{ config('omr.maks_berkas_massal') }} berkas per unggahan.
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-files me-1"></i>Koreksi Semua</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Status Koreksi Siswa</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Status</th>
                        <th class="text-end">Nilai</th>
                        <th>Ketuntasan</th>
                        <th class="text-end" style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftarSiswa as $s)
                        @php($h = $hasil[$s->id] ?? null)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $s->nis }}</td>
                            <td>{{ $s->nama }}</td>
                            <td>
                                @if (! $h)
                                    <span class="badge text-bg-secondary">Belum</span>
                                @elseif ($h->status === 'selesai')
                                    <span class="badge text-bg-success">Selesai</span>
                                @elseif ($h->status === 'gagal')
                                    <span class="badge text-bg-danger" title="{{ $h->catatan }}">Gagal</span>
                                @else
                                    <span class="badge text-bg-warning">Diproses</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($h && $h->status === 'selesai')
                                    {{ number_format((float) $h->nilai, 2, ',', '.') }}
                                    <span class="text-muted small">/ {{ number_format((float) $h->nilai_maksimal, 2, ',', '.') }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @php($tuntas = $h && $h->status === 'selesai' ? $h->setRelation('ujian', $ujian)->tuntas() : null)
                                @if ($tuntas === true) <span class="badge text-bg-success">Tuntas</span>
                                @elseif ($tuntas === false) <span class="badge text-bg-danger">Belum tuntas</span>
                                @else <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($h)
                                    <a href="{{ route('hasil.show', $h) }}" class="btn btn-sm btn-outline-primary" title="Lihat hasil"><i class="bi bi-eye"></i></a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Kelas ini belum memiliki siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.form-proses').forEach(function (form) {
    form.addEventListener('submit', function () {
        const tombol = form.querySelector('button[type="submit"]');
        if (tombol) {
            tombol.disabled = true;
            tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses... jangan tutup halaman';
        }
    });
});
</script>
@endpush
