<?php

namespace App\Http\Controllers;

use App\Models\KunciJawaban;
use App\Models\Ujian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KunciJawabanController extends Controller
{
    public function edit(Ujian $ujian): View
    {
        Gate::authorize('update', $ujian);

        $ujian->load(['kelas', 'kelompokSoal']);

        return view('kunci.edit', [
            'ujian' => $ujian,
            // [nomor_soal => huruf]
            'kunci' => $ujian->kunciJawaban()->pluck('jawaban', 'nomor_soal'),
            'terkunci' => $ujian->hasil()->exists(),
        ]);
    }

    public function update(Request $request, Ujian $ujian): RedirectResponse
    {
        Gate::authorize('update', $ujian);

        if ($ujian->hasil()->exists()) {
            return back()->with('error', 'Kunci jawaban tidak dapat diubah karena ujian sudah memiliki hasil koreksi.');
        }

        $pilihan = $ujian->daftarPilihan();
        $jawaban = (array) $request->input('jawaban', []);
        $nomorSemua = range(1, $ujian->jumlah_soal);

        $belum = [];
        $tidakValid = [];

        foreach ($nomorSemua as $nomor) {
            $nilai = $jawaban[$nomor] ?? '';

            if ($nilai === '') {
                $belum[] = $nomor;
            } elseif (! in_array($nilai, $pilihan, true)) {
                $tidakValid[] = $nomor;
            }
        }

        if ($belum !== []) {
            throw ValidationException::withMessages([
                'jawaban' => 'Soal nomor '.implode(', ', $belum).' belum dipilih jawabannya.',
            ]);
        }

        if ($tidakValid !== []) {
            throw ValidationException::withMessages([
                'jawaban' => 'Jawaban soal nomor '.implode(', ', $tidakValid).' tidak valid (pilihan: '.implode(', ', $pilihan).').',
            ]);
        }

        $sekarang = now();
        $baris = array_map(fn (int $nomor) => [
            'ujian_id' => $ujian->id,
            'nomor_soal' => $nomor,
            'jawaban' => $jawaban[$nomor],
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ], $nomorSemua);

        DB::transaction(function () use ($baris, $ujian) {
            KunciJawaban::upsert($baris, ['ujian_id', 'nomor_soal'], ['jawaban', 'updated_at']);

            KunciJawaban::where('ujian_id', $ujian->id)
                ->where('nomor_soal', '>', $ujian->jumlah_soal)
                ->delete();
        });

        return redirect()->route('ujian.show', $ujian)->with('success', 'Kunci jawaban berhasil disimpan.');
    }
}
