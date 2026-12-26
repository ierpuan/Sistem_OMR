<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Impor siswa dari Excel/CSV (khusus admin). Kolom: NIS, NISN (opsional), Nama, Jenis Kelamin (L/P). */
class ImporSiswaController extends Controller
{
    private const MAKS_BARIS = 500;

    public function form(): View
    {
        return view('siswa.impor', [
            'daftarKelas' => Kelas::orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')->get(),
        ]);
    }

    public function proses(Request $request): RedirectResponse
    {
        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:2048'],
        ], [
            'file.mimes' => 'Berkas harus bertipe xlsx, xls, atau csv.',
        ]);

        try {
            $baris = IOFactory::load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca: '.$e->getMessage()]);
        }

        if (count($baris) < 2) {
            throw ValidationException::withMessages(['file' => 'Berkas kosong. Baris pertama harus berisi judul kolom.']);
        }
        if (count($baris) - 1 > self::MAKS_BARIS) {
            throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAKS_BARIS.' siswa per impor.']);
        }

        $kolom = self::petaKolom(array_shift($baris));
        foreach (['nis', 'nama', 'jk'] as $wajib) {
            if (! isset($kolom[$wajib])) {
                throw ValidationException::withMessages(['file' => 'Kolom "'.['nis' => 'NIS', 'nama' => 'Nama', 'jk' => 'Jenis Kelamin'][$wajib].'" tidak ditemukan pada baris judul.']);
            }
        }

        $kelasId = (int) $request->input('kelas_id');
        $valid = [];
        $dilewati = [];
        $nisDalamBerkas = [];
        $nisnDalamBerkas = [];

        foreach ($baris as $i => $b) {
            $no = $i + 2; // nomor baris di Excel
            $nis = self::teks($b[$kolom['nis']] ?? null);
            $nisn = isset($kolom['nisn']) ? self::teks($b[$kolom['nisn']] ?? null) : '';
            $nama = self::teks($b[$kolom['nama']] ?? null);
            $jkMentah = self::teks($b[$kolom['jk']] ?? null);

            if ($nis === '' && $nama === '' && $jkMentah === '') {
                continue; // baris kosong
            }

            $jk = self::normalisasiJenisKelamin($jkMentah);
            $alasan = null;

            if ($nis === '' || mb_strlen($nis) > 20) {
                $alasan = 'NIS kosong atau lebih dari 20 karakter';
            } elseif ($nama === '' || mb_strlen($nama) > 100) {
                $alasan = 'nama kosong atau lebih dari 100 karakter';
            } elseif ($jk === null) {
                $alasan = 'jenis kelamin harus L atau P';
            } elseif ($nisn !== '' && mb_strlen($nisn) > 20) {
                $alasan = 'NISN lebih dari 20 karakter';
            } elseif (isset($nisDalamBerkas[$nis])) {
                $alasan = "NIS {$nis} dobel dalam berkas (baris {$nisDalamBerkas[$nis]})";
            } elseif ($nisn !== '' && isset($nisnDalamBerkas[$nisn])) {
                $alasan = "NISN {$nisn} dobel dalam berkas (baris {$nisnDalamBerkas[$nisn]})";
            }

            if ($alasan !== null) {
                $dilewati[] = "Baris {$no}: {$alasan}.";
                continue;
            }

            $nisDalamBerkas[$nis] = $no;
            if ($nisn !== '') {
                $nisnDalamBerkas[$nisn] = $no;
            }
            $valid[$no] = ['nis' => $nis, 'nisn' => $nisn === '' ? null : $nisn, 'nama' => $nama, 'jenis_kelamin' => $jk];
        }

        // NIS/NISN yang sudah ada di database dilewati (tidak menimpa data lama).
        if ($valid !== []) {
            $nisAda = Siswa::whereIn('nis', array_column($valid, 'nis'))->pluck('nis')->map(fn ($v) => (string) $v)->all();
            $nisnList = array_filter(array_column($valid, 'nisn'));
            $nisnAda = $nisnList === [] ? [] : Siswa::whereIn('nisn', $nisnList)->pluck('nisn')->map(fn ($v) => (string) $v)->all();

            foreach ($valid as $no => $v) {
                if (in_array($v['nis'], $nisAda, true)) {
                    $dilewati[] = "Baris {$no}: NIS {$v['nis']} sudah terdaftar.";
                    unset($valid[$no]);
                } elseif ($v['nisn'] !== null && in_array($v['nisn'], $nisnAda, true)) {
                    $dilewati[] = "Baris {$no}: NISN {$v['nisn']} sudah terdaftar.";
                    unset($valid[$no]);
                }
            }
        }

        if ($valid !== []) {
            $sekarang = now();
            DB::transaction(function () use ($valid, $kelasId, $sekarang) {
                Siswa::insert(array_map(fn ($v) => $v + ['kelas_id' => $kelasId, 'created_at' => $sekarang, 'updated_at' => $sekarang], array_values($valid)));
            });
        }

        sort($dilewati, SORT_NATURAL);

        return redirect()->route('siswa.impor')->with('ringkasan_impor', [
            'berhasil' => count($valid),
            'dilewati' => $dilewati,
        ]);
    }

    /** Unduh templat Excel. */
    public function templat(): StreamedResponse
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Siswa');

        foreach (['A1' => 'NIS', 'B1' => 'NISN', 'C1' => 'Nama', 'D1' => 'Jenis Kelamin (L/P)'] as $sel => $judul) {
            $sheet->setCellValue($sel, $judul);
        }
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDEBF7']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $contoh = [['2026101', '0123456789', 'Contoh Siswa Satu', 'L'], ['2026102', '', 'Contoh Siswa Dua', 'P']];
        foreach ($contoh as $i => [$nis, $nisn, $nama, $jk]) {
            $r = $i + 2;
            $sheet->setCellValueExplicit('A'.$r, $nis, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B'.$r, $nisn, DataType::TYPE_STRING);
            $sheet->setCellValue('C'.$r, $nama);
            $sheet->setCellValue('D'.$r, $jk);
        }
        $sheet->getStyle('A2:B500')->getNumberFormat()->setFormatCode('@'); // kolom NIS/NISN berformat teks

        foreach (['A' => 14, 'B' => 16, 'C' => 34, 'D' => 20] as $kol => $w) {
            $sheet->getColumnDimension($kol)->setWidth($w);
        }

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, 'Templat_Impor_Siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Petakan judul kolom (longgar) ke indeks kolom: nis, nisn, nama, jk. */
    public static function petaKolom(array $judul): array
    {
        $sinonim = [
            'nis' => ['nis', 'no induk', 'nomor induk'],
            'nisn' => ['nisn'],
            'nama' => ['nama', 'nama siswa', 'nama lengkap'],
            'jk' => ['jenis kelamin', 'jk', 'l/p', 'gender', 'kelamin'],
        ];

        $peta = [];
        foreach ($judul as $indeks => $nilai) {
            $bersih = trim(mb_strtolower(preg_replace('/\(.*?\)/u', '', (string) $nilai)));
            foreach ($sinonim as $kunci => $daftar) {
                if (! isset($peta[$kunci]) && in_array($bersih, $daftar, true)) {
                    $peta[$kunci] = $indeks;
                }
            }
        }

        return $peta;
    }

    /** Nilai sel -> teks rapi (angka bulat tanpa ".0"). */
    public static function teks(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            return (string) (int) $nilai;
        }

        return trim((string) $nilai);
    }

    public static function normalisasiJenisKelamin(string $nilai): ?string
    {
        return match (mb_strtolower(trim($nilai))) {
            'l', 'laki-laki', 'laki laki', 'lk', 'pria' => 'L',
            'p', 'perempuan', 'pr', 'wanita' => 'P',
            default => null,
        };
    }
}
