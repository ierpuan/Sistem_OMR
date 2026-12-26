<?php

namespace App\Http\Controllers;

use App\Models\Ujian;
use App\Services\RekapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function __construct(private readonly RekapService $rekap)
    {
    }

    public function show(Ujian $ujian): View
    {
        Gate::authorize('view', $ujian);

        return view('rekap.show', $this->rekap->untukUjian($ujian));
    }

    /** Laporan rekap nilai kelas (PDF, A4 landscape) memakai Dompdf. */
    public function pdf(Ujian $ujian)
    {
        Gate::authorize('view', $ujian);

        $data = $this->rekap->untukUjian($ujian) + ['sekolah' => config('omr.sekolah')];

        return Pdf::loadView('laporan.rekap_pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download($this->namaBerkas($ujian, 'pdf'));
    }

    /** Laporan Excel (PhpSpreadsheet): Rekap Nilai, Analisis Butir, Matriks Jawaban. */
    public function xlsx(Ujian $ujian): StreamedResponse
    {
        Gate::authorize('view', $ujian);

        $data = $this->rekap->untukUjian($ujian);

        $ss = new Spreadsheet();
        $this->sheetRekap($ss->getActiveSheet(), $data);
        $this->sheetButir($ss->createSheet(), $data);
        $this->sheetMatriks($ss->createSheet(), $data);
        $ss->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $this->namaBerkas($ujian, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function namaBerkas(Ujian $ujian, string $ekstensi): string
    {
        return 'Rekap_'.Str::slug($ujian->nama_ujian).'_'.Str::slug($ujian->kelas->nama_kelas).'.'.$ekstensi;
    }

    private function gaya(string $warna = 'DDEBF7'): array
    {
        return [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $warna]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
    }

    private function sheetRekap($sheet, array $d): void
    {
        /** @var Ujian $ujian */
        $ujian = $d['ujian'];
        $st = $d['statistik'];
        $angka = fn ($x) => $x === null ? '' : $x;

        $sheet->setTitle('Rekap Nilai');
        $sheet->setCellValue('A1', 'REKAP NILAI: '.strtoupper($ujian->nama_ujian));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', config('omr.sekolah'));
        $sheet->setCellValue('A3', 'Mata pelajaran: '.$ujian->mata_pelajaran
            .'  |  Kelas: '.$ujian->kelas->label
            .'  |  Tanggal: '.$ujian->tanggal_ujian->format('d/m/Y')
            .'  |  Total poin: '.$d['nilai_maksimal']
            .'  |  KKM: '.($ujian->kkm !== null ? (float) $ujian->kkm : '-'));

        $kepala = ['No', 'NIS', 'Nama', 'L/P', 'Benar', 'Salah', 'Kosong', 'Ganda', 'Nilai', 'Persen (%)', 'Keterangan'];
        $awal = 5;
        foreach ($kepala as $i => $judul) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1).$awal, $judul);
        }
        $sheet->getStyle('A'.$awal.':K'.$awal)->applyFromArray($this->gaya());

        $r = $awal;
        foreach ($d['baris'] as $b) {
            $r++;
            $ket = $b['nilai'] === null ? 'Belum dikoreksi' : ($b['tuntas'] === null ? '' : ($b['tuntas'] ? 'Tuntas' : 'Belum tuntas'));

            $sheet->setCellValue('A'.$r, $b['no']);
            $sheet->setCellValueExplicit('B'.$r, $b['nis'], DataType::TYPE_STRING);
            $sheet->setCellValue('C'.$r, $b['nama']);
            $sheet->setCellValue('D'.$r, $b['jk']);
            $sheet->setCellValue('E'.$r, $angka($b['benar']));
            $sheet->setCellValue('F'.$r, $angka($b['salah']));
            $sheet->setCellValue('G'.$r, $angka($b['kosong']));
            $sheet->setCellValue('H'.$r, $angka($b['ganda']));
            $sheet->setCellValue('I'.$r, $angka($b['nilai']));
            $sheet->setCellValue('J'.$r, $angka($b['persen']));
            $sheet->setCellValue('K'.$r, $ket);
        }
        if ($r > $awal) {
            $sheet->getStyle('A'.($awal + 1).':K'.$r)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getStyle('I'.($awal + 1).':J'.$r)->getNumberFormat()->setFormatCode('0.00');
        }

        $r += 2;
        $sheet->setCellValue('A'.$r, 'STATISTIK');
        $sheet->getStyle('A'.$r)->getFont()->setBold(true);
        $ringkas = [
            ['Jumlah siswa', $st['jumlah_siswa']],
            ['Sudah dikoreksi', $st['peserta']],
            ['Belum dikoreksi', $st['belum_dikoreksi']],
            ['Rata-rata', $angka($st['rata_rata'])],
            ['Median', $angka($st['median'])],
            ['Simpangan baku', $angka($st['simpangan_baku'])],
            ['Nilai tertinggi', $st['tertinggi'] === null ? '' : $st['tertinggi'].' ('.$st['tertinggi_nama'].')'],
            ['Nilai terendah', $st['terendah'] === null ? '' : $st['terendah'].' ('.$st['terendah_nama'].')'],
            ['Tuntas', $angka($st['tuntas'])],
            ['Belum tuntas', $angka($st['belum_tuntas'])],
            ['Ketuntasan (%)', $angka($st['persen_tuntas'])],
        ];
        foreach ($ringkas as [$label, $nilai]) {
            $r++;
            $sheet->setCellValue('A'.$r, $label);
            $sheet->setCellValue('D'.$r, $nilai);
        }

        $lebar = ['A' => 6, 'B' => 14, 'C' => 32, 'D' => 8, 'E' => 8, 'F' => 8, 'G' => 8, 'H' => 8, 'I' => 10, 'J' => 12, 'K' => 18];
        foreach ($lebar as $kol => $w) {
            $sheet->getColumnDimension($kol)->setWidth($w);
        }
    }

    private function sheetButir($sheet, array $d): void
    {
        $sheet->setTitle('Analisis Butir');
        $sheet->setCellValue('A1', 'ANALISIS BUTIR SOAL: '.strtoupper($d['ujian']->nama_ujian));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Peserta terkoreksi: '.$d['peserta'].'. Kategori: Mudah >= 70% benar, Sedang 30-69%, Sukar < 30%.');

        $kepala = ['No Soal', 'Kelompok', 'Poin', 'Jumlah Benar', '% Benar', 'Kategori', 'Pengecoh Terbanyak'];
        $awal = 4;
        foreach ($kepala as $i => $judul) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1).$awal, $judul);
        }
        $sheet->getStyle('A'.$awal.':G'.$awal)->applyFromArray($this->gaya());

        $r = $awal;
        foreach ($d['butir'] as $b) {
            $r++;
            $sheet->setCellValue('A'.$r, $b['nomor']);
            $sheet->setCellValue('B'.$r, $b['kelompok']);
            $sheet->setCellValue('C'.$r, $b['poin']);
            $sheet->setCellValue('D'.$r, $b['benar']);
            $sheet->setCellValue('E'.$r, $b['persen_benar'] ?? '');
            $sheet->setCellValue('F'.$r, $b['kategori']);
            $sheet->setCellValue('G'.$r, $b['pengecoh'] ? $b['pengecoh'].' ('.$b['pengecoh_jumlah'].' siswa)' : '');
        }
        if ($r > $awal) {
            $sheet->getStyle('A'.($awal + 1).':G'.$r)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        foreach (['A' => 9, 'B' => 18, 'C' => 9, 'D' => 14, 'E' => 10, 'F' => 12, 'G' => 22] as $kol => $w) {
            $sheet->getColumnDimension($kol)->setWidth($w);
        }
    }

    private function sheetMatriks($sheet, array $d): void
    {
        /** @var Ujian $ujian */
        $ujian = $d['ujian'];
        $n = $ujian->jumlah_soal;

        $sheet->setTitle('Matriks Jawaban');
        $sheet->setCellValue('A1', 'MATRIKS JAWABAN SISWA (hijau = benar, merah = salah, abu-abu = kosong, kuning = ganda)');
        $sheet->getStyle('A1')->getFont()->setBold(true);

        $awal = 3;
        $sheet->setCellValue('A'.$awal, 'NIS');
        $sheet->setCellValue('B'.$awal, 'Nama');
        for ($i = 1; $i <= $n; $i++) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 2).$awal, $i);
        }
        $kolNilai = Coordinate::stringFromColumnIndex($n + 3);
        $sheet->setCellValue($kolNilai.$awal, 'Nilai');
        $sheet->getStyle('A'.$awal.':'.$kolNilai.$awal)->applyFromArray($this->gaya());

        // Baris kunci
        $r = $awal + 1;
        $sheet->setCellValue('B'.$r, 'KUNCI');
        for ($i = 1; $i <= $n; $i++) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 2).$r, $d['kunci'][$i] ?? '');
        }
        $sheet->getStyle('A'.$r.':'.$kolNilai.$r)->applyFromArray($this->gaya('FFF2CC'));

        $warna = ['benar' => 'C6EFCE', 'salah' => 'FFC7CE', 'kosong' => 'D9D9D9', 'ganda' => 'FFEB9C'];

        foreach ($d['baris'] as $b) {
            if ($b['hasil_id'] === null) {
                continue;
            }
            $r++;
            $sheet->setCellValueExplicit('A'.$r, $b['nis'], DataType::TYPE_STRING);
            $sheet->setCellValue('B'.$r, $b['nama']);

            for ($i = 1; $i <= $n; $i++) {
                $sel = $d['matriks'][$b['hasil_id']][$i] ?? ['j' => null, 's' => 'kosong'];
                $kol = Coordinate::stringFromColumnIndex($i + 2).$r;
                $sheet->setCellValue($kol, $sel['s'] === 'ganda' ? '*' : ($sel['j'] ?? '-'));
                $sheet->getStyle($kol)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna[$sel['s']] ?? 'FFFFFF');
                $sheet->getStyle($kol)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            $sheet->setCellValue($kolNilai.$r, $b['nilai']);
        }

        $sheet->getColumnDimension('A')->setWidth(14);
        $sheet->getColumnDimension('B')->setWidth(30);
        for ($i = 1; $i <= $n; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 2))->setWidth(4);
        }
        $sheet->getColumnDimension($kolNilai)->setWidth(10);
        $sheet->freezePane('C'.($awal + 1));
    }
}
