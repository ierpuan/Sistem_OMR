<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Hasil Ujian</title>
    <style>
        @page { margin: 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
        h1 { font-size: 13pt; margin: 0; text-align: center; }
        .kop { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #111; padding-bottom: 6px; }
        .kop .sekolah { font-size: 11pt; font-weight: bold; }
        table { border-collapse: collapse; }
        .info td { padding: 1px 6px 1px 0; }
        .ringkas { width: 100%; margin: 10px 0; }
        .ringkas td { border: 1px solid #444; text-align: center; padding: 6px; width: 20%; }
        .ringkas .angka { font-size: 14pt; font-weight: bold; }
        .detail { width: 100%; font-size: 8.5pt; }
        .detail th, .detail td { border: 1px solid #555; padding: 2px 4px; text-align: center; }
        .detail th { background: #e5e7eb; }
        .benar { background: #dcfce7; } .salah { background: #fee2e2; } .kosong { background: #f3f4f6; } .ganda { background: #fef9c3; }
        .dua { width: 100%; } .dua > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 4px; }
        .judul { font-weight: bold; margin: 8px 0 4px; }
        .ttd { margin-top: 24px; width: 100%; } .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @php
        $ujian = $hasil->ujian;
        $f = fn ($x) => number_format((float) $x, 2, ',', '.');
        $tuntas = $hasil->tuntas();
        $bagi = array_chunk($hasil->detail->all(), max(1, (int) ceil($hasil->detail->count() / 2)));
        $label = ['benar' => 'Benar', 'salah' => 'Salah', 'kosong' => 'Kosong', 'ganda' => 'Ganda'];
    @endphp

    <div class="kop">
        <div class="sekolah">{{ $sekolah }}</div>
        <h1>HASIL UJIAN</h1>
    </div>

    <table class="info">
        <tr><td>Nama</td><td>: <strong>{{ $hasil->siswa->nama }}</strong></td></tr>
        <tr><td>NIS</td><td>: {{ $hasil->siswa->nis }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $hasil->siswa->kelas->label }}</td></tr>
        <tr><td>Ujian</td><td>: {{ $ujian->nama_ujian }} ({{ $ujian->mata_pelajaran }})</td></tr>
        <tr><td>Tanggal</td><td>: {{ $ujian->tanggal_ujian->format('d/m/Y') }}</td></tr>
    </table>

    <table class="ringkas">
        <tr>
            <td><div>Nilai</div><div class="angka">{{ $f($hasil->nilai) }}</div><div>dari {{ $f($hasil->nilai_maksimal) }}</div></td>
            <td><div>Benar</div><div class="angka">{{ $hasil->jumlah_benar }}</div></td>
            <td><div>Salah</div><div class="angka">{{ $hasil->jumlah_salah }}</div></td>
            <td><div>Kosong</div><div class="angka">{{ $hasil->jumlah_kosong }}</div></td>
            <td><div>Keterangan</div><div class="angka" style="font-size: 11pt;">{{ $tuntas === null ? '-' : ($tuntas ? 'Tuntas' : 'Belum tuntas') }}</div>@if ($tuntas !== null)<div>KKM {{ $f($ujian->kkm) }}</div>@endif</td>
        </tr>
    </table>

    <div class="judul">Rincian Jawaban</div>
    <table class="dua">
        <tr>
            @foreach ($bagi as $potong)
                <td>
                    <table class="detail">
                        <thead><tr><th>No</th><th>Jawaban</th><th>Kunci</th><th>Status</th><th>Poin</th></tr></thead>
                        <tbody>
                            @foreach ($potong as $d)
                                <tr class="{{ $d->status }}">
                                    <td>{{ $d->nomor_soal }}</td>
                                    <td>{{ $d->status === 'ganda' ? '*' : ($d->jawaban_siswa ?? '-') }}</td>
                                    <td>{{ $d->jawaban_kunci }}</td>
                                    <td>{{ $label[$d->status] }}</td>
                                    <td>{{ $f($d->skor) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            @endforeach
        </tr>
    </table>
    <div style="font-size: 8pt; margin-top: 4px;">Keterangan: * = jawaban ganda (dihitung tidak benar), - = kosong.</div>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                Gresik, {{ now()->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran,<br><br><br><br>
                <strong><u>{{ $ujian->guru->name }}</u></strong><br>
                @if ($ujian->guru->nip) NIP. {{ $ujian->guru->nip }} @endif
            </td>
        </tr>
    </table>
</body>
</html>
