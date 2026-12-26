<?php

namespace App\Http\Controllers;

use App\Models\Hasil;
use App\Services\PenilaianService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilController extends Controller
{
    public function show(Hasil $hasil): View
    {
        Gate::authorize('view', $hasil->ujian);

        $hasil->load(['ujian.kelas', 'siswa.kelas', 'guru', 'detail']);

        $pathAnotasi = $hasil->pathAnotasi();

        return view('hasil.show', [
            'hasil' => $hasil,
            'adaAnotasi' => $pathAnotasi && Storage::disk(config('omr.disk'))->exists($pathAnotasi),
        ]);
    }

    /** Sajikan gambar (asli / anotasi) lewat route berotorisasi; berkas tersimpan privat. */
    public function gambar(Hasil $hasil, string $jenis): StreamedResponse
    {
        Gate::authorize('view', $hasil->ujian);

        $path = $jenis === 'anotasi' ? $hasil->pathAnotasi() : $hasil->file_lembar;
        $disk = Storage::disk(config('omr.disk'));

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path);
    }

    /** Form koreksi manual: ubah jawaban per soal, nilai dihitung ulang. */
    public function manual(Hasil $hasil): View|RedirectResponse
    {
        Gate::authorize('update', $hasil->ujian);

        if ($hasil->status !== Hasil::STATUS_SELESAI) {
            return redirect()->route('hasil.show', $hasil)->with('error', 'Hanya hasil berstatus selesai yang dapat dikoreksi manual.');
        }

        $hasil->load(['ujian.kelas', 'ujian.kelompokSoal', 'siswa', 'detail']);

        $pathAnotasi = $hasil->pathAnotasi();

        return view('hasil.manual', [
            'hasil' => $hasil,
            'ragu' => $hasil->soalRagu(),
            'pilihan' => $hasil->ujian->daftarPilihan(),
            'adaAnotasi' => $pathAnotasi && Storage::disk(config('omr.disk'))->exists($pathAnotasi),
        ]);
    }

    public function manualUpdate(Request $request, Hasil $hasil, PenilaianService $penilaian): RedirectResponse
    {
        $ujian = $hasil->ujian;

        Gate::authorize('update', $ujian);

        if ($hasil->status !== Hasil::STATUS_SELESAI) {
            return redirect()->route('hasil.show', $hasil)->with('error', 'Hanya hasil berstatus selesai yang dapat dikoreksi manual.');
        }

        $jawaban = (array) $request->input('jawaban', []);
        $boleh = array_merge($ujian->daftarPilihan(), ['', '*']);
        $tidakValid = [];

        for ($nomor = 1; $nomor <= $ujian->jumlah_soal; $nomor++) {
            if (! in_array((string) ($jawaban[$nomor] ?? ''), $boleh, true)) {
                $tidakValid[] = $nomor;
            }
        }

        if ($tidakValid !== []) {
            throw ValidationException::withMessages([
                'jawaban' => 'Jawaban soal nomor '.implode(', ', $tidakValid).' tidak valid.',
            ]);
        }

        $diubah = $penilaian->koreksiManual($hasil, $jawaban, $request->user());

        if ($diubah === []) {
            return redirect()->route('hasil.show', $hasil)->with('success', 'Tidak ada perubahan jawaban.');
        }

        return redirect()->route('hasil.show', $hasil)
            ->with('success', count($diubah).' soal diubah (nomor '.implode(', ', $diubah).'). Nilai dihitung ulang.');
    }

    /** Laporan hasil satu siswa (PDF) memakai Dompdf. */
    public function pdf(Hasil $hasil)
    {
        Gate::authorize('view', $hasil->ujian);

        abort_unless($hasil->status === Hasil::STATUS_SELESAI, 404);

        $hasil->load(['ujian.kelas', 'ujian.guru', 'ujian.kelompokSoal', 'siswa.kelas', 'detail']);

        return Pdf::loadView('laporan.hasil_pdf', ['hasil' => $hasil, 'sekolah' => config('omr.sekolah')])
            ->setPaper('a4')
            ->download('Hasil_'.Str::slug($hasil->siswa->nama).'_'.Str::slug($hasil->ujian->nama_ujian).'.pdf');
    }

    public function destroy(Hasil $hasil, PenilaianService $penilaian): RedirectResponse
    {
        $ujian = $hasil->ujian;

        Gate::authorize('delete', $ujian);

        $penilaian->hapus($hasil);

        return redirect()->route('ujian.koreksi.index', $ujian)->with('success', 'Hasil koreksi berhasil dihapus.');
    }
}
