@php
    $terkunci = $terkunci ?? false;

    $barisKelompok = old('kelompok', $ujian->exists
        ? $ujian->kelompokSoal->map(fn ($k) => [
            'nama' => $k->nama,
            'nomor_awal' => $k->nomor_awal,
            'nomor_akhir' => $k->nomor_akhir,
            'bobot_total' => $k->bobot_total,
        ])->all()
        : [['nama' => '', 'nomor_awal' => 1, 'nomor_akhir' => '', 'bobot_total' => '']]);

    $indeksBerikut = count($barisKelompok)
        ? collect(array_keys($barisKelompok))->map(fn ($k) => (int) $k)->max() + 1
        : 0;
@endphp

@if ($terkunci)
    <div class="alert alert-warning">
        <i class="bi bi-lock me-1"></i>
        Ujian ini sudah memiliki hasil koreksi, sehingga kelas, jumlah soal, jumlah pilihan, dan kelompok soal
        dikunci agar nilai yang sudah ada tetap konsisten. Nama, mata pelajaran, tanggal, dan KKM masih dapat diubah.
    </div>
@endif

<div class="row">
    <div class="col-md-8 mb-3">
        <label for="nama_ujian" class="form-label">Nama Ujian</label>
        <input type="text" id="nama_ujian" name="nama_ujian" value="{{ old('nama_ujian', $ujian->nama_ujian) }}"
               class="form-control @error('nama_ujian') is-invalid @enderror" placeholder="contoh: PTS Matematika Semester 1" required>
        @error('nama_ujian') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="mata_pelajaran" class="form-label">Mata Pelajaran</label>
        <input type="text" id="mata_pelajaran" name="mata_pelajaran" value="{{ old('mata_pelajaran', $ujian->mata_pelajaran) }}"
               class="form-control @error('mata_pelajaran') is-invalid @enderror" required>
        @error('mata_pelajaran') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="kelas_id" class="form-label">Kelas</label>
        <select id="kelas_id" name="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" @disabled($terkunci) required>
            <option value="">- Pilih kelas -</option>
            @foreach ($daftarKelas as $k)
                <option value="{{ $k->id }}" @selected((string) old('kelas_id', $ujian->kelas_id) === (string) $k->id)>{{ $k->label }}</option>
            @endforeach
        </select>
        @error('kelas_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="tanggal_ujian" class="form-label">Tanggal Ujian</label>
        <input type="date" id="tanggal_ujian" name="tanggal_ujian"
               value="{{ old('tanggal_ujian', optional($ujian->tanggal_ujian)->format('Y-m-d')) }}"
               class="form-control @error('tanggal_ujian') is-invalid @enderror" required>
        @error('tanggal_ujian') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="kkm" class="form-label">KKM <span class="text-muted">(opsional)</span></label>
        <input type="number" id="kkm" name="kkm" min="0" step="0.01" value="{{ old('kkm', $ujian->kkm) }}"
               class="form-control @error('kkm') is-invalid @enderror">
        <div class="form-text">Dalam satuan poin yang sama dengan total poin ujian.</div>
        @error('kkm') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="jumlah_soal" class="form-label">Jumlah Soal</label>
        <input type="number" id="jumlah_soal" name="jumlah_soal" min="1" max="{{ config('omr.maks_soal', 100) }}" value="{{ old('jumlah_soal', $ujian->jumlah_soal) }}"
               class="form-control @error('jumlah_soal') is-invalid @enderror" @disabled($terkunci) required>
        @error('jumlah_soal') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="jumlah_pilihan" class="form-label">Jumlah Pilihan Jawaban</label>
        <select id="jumlah_pilihan" name="jumlah_pilihan" class="form-select @error('jumlah_pilihan') is-invalid @enderror" @disabled($terkunci) required>
            @foreach ([2 => 'A-B', 3 => 'A-C', 4 => 'A-D', 5 => 'A-E'] as $jumlah => $rentang)
                <option value="{{ $jumlah }}" @selected((int) old('jumlah_pilihan', $ujian->jumlah_pilihan ?? 4) === $jumlah)>
                    {{ $jumlah }} pilihan ({{ $rentang }})
                </option>
            @endforeach
        </select>
        @error('jumlah_pilihan') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Kelompok Soal &amp; Bobot Nilai</span>
        @unless ($terkunci)
            <button type="button" id="tambahKelompok" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kelompok
            </button>
        @endunless
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Bagi soal menjadi kelompok berdasarkan rentang nomor, lalu isi <strong>bobot total</strong> (total poin kelompok).
            Poin tiap soal = bobot total dibagi jumlah soal dalam kelompok. Semua nomor soal dari 1 sampai jumlah soal harus
            tercakup, tanpa tumpang tindih. Total poin ujian tidak harus 100.
        </p>

        @error('kelompok')
            <div class="alert alert-danger py-2">{{ $message }}</div>
        @enderror

        <div id="daftarKelompok">
            @foreach ($barisKelompok as $i => $b)
                @include('ujian._baris_kelompok', ['i' => $i, 'b' => $b, 'terkunci' => $terkunci])
            @endforeach
        </div>

        <div class="small mt-2">Total poin maksimal: <strong id="totalPoin">0</strong></div>
    </div>
</div>

@unless ($terkunci)
    <template id="templateBaris">
        @include('ujian._baris_kelompok', ['i' => '__INDEX__', 'b' => ['nama' => '', 'nomor_awal' => '', 'nomor_akhir' => '', 'bobot_total' => ''], 'terkunci' => false])
    </template>
@endunless

@push('scripts')
<script>
(function () {
    const daftar = document.getElementById('daftarKelompok');
    const templateBaris = document.getElementById('templateBaris');
    const tombolTambah = document.getElementById('tambahKelompok');
    const totalPoin = document.getElementById('totalPoin');
    let indeks = {{ $indeksBerikut }};

    function hitungTotal() {
        let total = 0;
        daftar.querySelectorAll('input[name$="[bobot_total]"]').forEach(function (input) {
            const nilai = parseFloat(input.value);
            if (!isNaN(nilai)) total += nilai;
        });
        totalPoin.textContent = (Math.round(total * 100) / 100).toString().replace('.', ',');
    }

    if (tombolTambah && templateBaris) {
        tombolTambah.addEventListener('click', function () {
            daftar.insertAdjacentHTML('beforeend', templateBaris.innerHTML.split('__INDEX__').join(indeks++));
            hitungTotal();
        });
    }

    daftar.addEventListener('click', function (e) {
        const tombol = e.target.closest('.hapus-kelompok');
        if (!tombol) return;
        if (daftar.querySelectorAll('.baris-kelompok').length <= 1) {
            alert('Minimal harus ada satu kelompok soal.');
            return;
        }
        tombol.closest('.baris-kelompok').remove();
        hitungTotal();
    });

    daftar.addEventListener('input', hitungTotal);
    hitungTotal();
})();
</script>
@endpush
