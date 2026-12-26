<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai</title>
    <style>
        @page { margin: 22mm 15mm 18mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
        h1 { font-size: 13pt; margin: 0; text-align: center; }
        .kop { text-align: center; margin-bottom: 8px; border-bottom: 2px solid #111; padding-bottom: 6px; }
        .kop .sekolah { font-size: 11pt; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #444; padding: 3px 5px; }
        th { background: #e5e7eb; text-align: center; }
        .info td { border: none; padding: 1px 4px; }
        .kanan { text-align: right; } .tengah { text-align: center; }
        .judul { font-weight: bold; margin: 12px 0 4px; }
        .ttd { margin-top: 28px; width: 100%; }
        .ttd td { border: none; width: 50%; vertical-align: top; }
        .kecil { font-size: 8.5pt; }
    </style>
</head>
<body>
    @php
        $f = fn ($x) => $x === null ? '-' : number_format((float) $x, 2, ',', '.');
        $st = $statistik;
    @endphp

    <div class="kop">
        <div class="sekolah">{{ $sekolah }}</div>
        <h1>REKAP NILAI {{ strtoupper($ujian->nama_ujian) }}</h1>
    </div>

    <table class="info" style="width: auto; margin-bottom: 8px;">
        <tr><td>Mata Pelajaran</td><td>: {{ $ujian->mata_pelajaran }}</td><td style="padding-left: 30px;">Total Poin</td><td>: {{ $f($nilai_maksimal) }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $ujian->kelas->label }}</td><td style="padding-left: 30px;">KKM</td><td>: {{ $ujian->kkm !== null ? $f($ujian->kkm) : '-' }}</td></tr>
        <tr><td>Tanggal Ujian</td><td>: {{ $ujian->tanggal_ujian->format('d/m/Y') }}</td><td style="padding-left: 30px;">Jumlah Soal</td><td>: {{ $ujian->jumlah_soal }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th><th style="width: 70px;">NIS</th><th>Nama</th><th style="width: 24px;">L/P</th>
                <th style="width: 38px;">Benar</th><th style="width: 38px;">Salah</th><th style="width: 40px;">Kosong</th><th style="width: 38px;">Ganda</th>
                <th style="width: 52px;">Nilai</th><th style="width: 80px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($baris as $b)
                <tr>
                    <td class="tengah">{{ $b['no'] }}</td>
                    <td>{{ $b['nis'] }}</td>
                    <td>{{ $b['nama'] }}</td>
                    <td class="tengah">{{ $b['jk'] }}</td>
                    <td class="tengah">{{ $b['benar'] ?? '-' }}</td>
                    <td class="tengah">{{ $b['salah'] ?? '-' }}</td>
                    <td class="tengah">{{ $b['kosong'] ?? '-' }}</td>
                    <td class="tengah">{{ $b['ganda'] ?? '-' }}</td>
                    <td class="kanan"><strong>{{ $f($b['nilai']) }}</strong></td>
                    <td class="tengah">
                        @if ($b['nilai'] === null) Belum dikoreksi
                        @elseif ($b['tuntas'] === true) Tuntas
                        @elseif ($b['tuntas'] === false) Belum tuntas
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="judul">Statistik</div>
    <table style="width: 60%;">
        <tr><td>Siswa dikoreksi / seluruh siswa</td><td class="kanan">{{ $peserta }} / {{ $jumlah_siswa }}</td></tr>
        <tr><td>Rata-rata (median)</td><td class="kanan">{{ $f($st['rata_rata']) }} ({{ $f($st['median']) }})</td></tr>
        <tr><td>Simpangan baku</td><td class="kanan">{{ $f($st['simpangan_baku']) }}</td></tr>
        <tr><td>Nilai tertinggi</td><td class="kanan">{{ $f($st['tertinggi']) }} {{ $st['tertinggi_nama'] ? '('.$st['tertinggi_nama'].')' : '' }}</td></tr>
        <tr><td>Nilai terendah</td><td class="kanan">{{ $f($st['terendah']) }} {{ $st['terendah_nama'] ? '('.$st['terendah_nama'].')' : '' }}</td></tr>
        @if ($st['tuntas'] !== null)
            <tr><td>Tuntas / belum tuntas</td><td class="kanan">{{ $st['tuntas'] }} / {{ $st['belum_tuntas'] }} ({{ $st['persen_tuntas'] !== null ? number_format($st['persen_tuntas'], 1, ',', '.').'%' : '-' }})</td></tr>
        @endif
    </table>

    <div style="page-break-before: always;"></div>
    <div class="judul">Analisis Butir Soal <span class="kecil">(Mudah &ge; 70% benar, Sedang 30-69%, Sukar &lt; 30%)</span></div>
    <table class="kecil">
        <thead>
            <tr><th>No</th><th>Kelompok</th><th>Poin</th><th>Benar</th><th>% Benar</th><th>Kategori</th><th>Pengecoh terbanyak</th></tr>
        </thead>
        <tbody>
            @foreach ($butir as $b)
                <tr>
                    <td class="tengah">{{ $b['nomor'] }}</td>
                    <td>{{ $b['kelompok'] }}</td>
                    <td class="kanan">{{ number_format($b['poin'], 2, ',', '.') }}</td>
                    <td class="tengah">{{ $b['benar'] }}</td>
                    <td class="kanan">{{ $b['persen_benar'] !== null ? number_format($b['persen_benar'], 1, ',', '.').'%' : '-' }}</td>
                    <td class="tengah">{{ $b['kategori'] }}</td>
                    <td class="tengah">{{ $b['pengecoh'] ? $b['pengecoh'].' ('.$b['pengecoh_jumlah'].')' : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td></td>
            <td class="tengah">
                Gresik, {{ now()->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran,<br><br><br><br>
                <strong><u>{{ $ujian->guru->name }}</u></strong><br>
                @if ($ujian->guru->nip) NIP. {{ $ujian->guru->nip }} @endif
            </td>
        </tr>
    </table>
</body>
</html>
