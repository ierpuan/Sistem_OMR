<?php

namespace App\Http\Controllers;

use App\Exceptions\OmrException;
use App\Models\Hasil;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Services\OmrService;
use App\Services\PenilaianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KoreksiController extends Controller
{
    public function __construct(
        private readonly PenilaianService $penilaian,
        private readonly OmrService $omr,
    ) {
    }

    /** Halaman koreksi: unduh LJK, unggah satu/banyak lembar, daftar hasil. */
    public function index(Ujian $ujian): View
    {
        Gate::authorize('update', $ujian);

        $ujian->load(['kelas', 'kelompokSoal', 'kunciJawaban']);

        return view('koreksi.index', [
            'ujian' => $ujian,
            'daftarSiswa' => Siswa::where('kelas_id', $ujian->kelas_id)->orderBy('nama')->get(),
            'hasil' => $ujian->hasil()->get()->keyBy('siswa_id'),
            'galat' => $this->penilaian->galatPrasyarat($ujian),
            'layananAktif' => $this->omr->sehat(),
        ]);
    }

    public function store(Request $request, Ujian $ujian): RedirectResponse
    {
        Gate::authorize('update', $ujian);

        $data = $request->validate([
            'siswa_id' => ['required', Rule::exists('siswa', 'id')->where('kelas_id', $ujian->kelas_id)],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.config('omr.maks_ukuran_kb')],
        ], [
            'siswa_id.exists' => 'Siswa tidak terdaftar pada kelas ujian ini.',
        ]);

        if ($galat = $this->penilaian->galatPrasyarat($ujian)) {
            return back()->with('error', implode(' ', $galat));
        }

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $berkas = $request->file('file');

        $hasil = $this->penilaian->koreksi(
            $ujian,
            $siswa,
            (string) file_get_contents($berkas->getRealPath()),
            $berkas->extension() ?: 'jpg',
            $request->user()
        );

        if ($hasil->status !== Hasil::STATUS_SELESAI) {
            return back()->withInput()->with('error', "Lembar {$siswa->nama} gagal dibaca: {$hasil->catatan}");
        }

        return redirect()->route('hasil.show', $hasil)->with('success', 'Lembar berhasil dikoreksi.');
    }

    /** Koreksi banyak lembar sekaligus; nama berkas (tanpa ekstensi) = NIS siswa. */
    public function massal(Request $request, Ujian $ujian): RedirectResponse
    {
        Gate::authorize('update', $ujian);

        $request->validate([
            'berkas' => ['required', 'array', 'min:1', 'max:'.config('omr.maks_berkas_massal')],
            'berkas.*' => ['file', 'mimes:jpg,jpeg,png', 'max:'.config('omr.maks_ukuran_kb')],
        ], [
            'berkas.max' => 'Maksimal :max berkas per unggahan.',
        ]);

        if ($galat = $this->penilaian->galatPrasyarat($ujian)) {
            return back()->with('error', implode(' ', $galat));
        }

        @set_time_limit(0);

        $siswaPerNis = Siswa::where('kelas_id', $ujian->kelas_id)->get()->keyBy(fn (Siswa $s) => (string) $s->nis);

        $berhasil = 0;
        $masalah = [];

        foreach ($request->file('berkas') as $berkas) {
            $namaAsli = $berkas->getClientOriginalName();
            $nis = trim(pathinfo($namaAsli, PATHINFO_FILENAME));
            $siswa = $siswaPerNis->get($nis);

            if (! $siswa) {
                $masalah[] = "{$namaAsli}: NIS \"{$nis}\" tidak ditemukan pada kelas ini (nama berkas harus sama dengan NIS).";
                continue;
            }

            $hasil = $this->penilaian->koreksi(
                $ujian,
                $siswa,
                (string) file_get_contents($berkas->getRealPath()),
                $berkas->extension() ?: 'jpg',
                $request->user()
            );

            if ($hasil->status === Hasil::STATUS_SELESAI) {
                $berhasil++;
            } else {
                $masalah[] = "{$namaAsli} ({$siswa->nama}): {$hasil->catatan}";
            }
        }

        return redirect()
            ->route('ujian.koreksi.index', $ujian)
            ->with('ringkasan_massal', ['berhasil' => $berhasil, 'masalah' => $masalah]);
    }

    /** Halaman pindai kamera langsung (deteksi otomatis + nilai di layar). */
    public function kamera(Ujian $ujian): View
    {
        Gate::authorize('update', $ujian);

        $ujian->load(['kelas', 'kelompokSoal', 'kunciJawaban']);

        return view('koreksi.kamera', [
            'ujian' => $ujian,
            'daftarSiswa' => Siswa::where('kelas_id', $ujian->kelas_id)->orderBy('nama')->get(),
            'selesai' => $ujian->hasil()->where('status', Hasil::STATUS_SELESAI)->pluck('siswa_id')->map(fn ($id) => (int) $id)->all(),
            'galat' => $this->penilaian->galatPrasyarat($ujian),
            'layananAktif' => $this->omr->sehat(),
        ]);
    }

    /**
     * Satu frame kamera -> pratinjau langsung (tidak menyimpan apa pun).
     * Respons berisi sudut lembar, posisi gelembung, dan nilai sementara untuk overlay.
     */
    public function pindai(Request $request, Ujian $ujian): JsonResponse
    {
        Gate::authorize('update', $ujian);

        $request->validate(['frame' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:4096']]);

        $daftarKunci = $this->penilaian->daftarKunci($ujian);
        if ($daftarKunci === null || $ujian->validasiKelompok() !== []) {
            return response()->json(['terdeteksi' => false, 'alasan' => 'ujian_belum_siap', 'pesan' => 'Ujian belum siap dikoreksi (kunci/kelompok soal belum lengkap).']);
        }

        try {
            $bacaan = $this->omr->pindai((string) file_get_contents($request->file('frame')->getRealPath()), $ujian);
        } catch (OmrException $e) {
            return response()->json(['terdeteksi' => false, 'alasan' => $e->kode, 'pesan' => $e->getMessage()]);
        }

        if (! $bacaan['terdeteksi']) {
            return response()->json([
                'terdeteksi' => false,
                'alasan' => $bacaan['alasan'] ?? null,
                'pesan' => $bacaan['pesan'] ?? null,
            ]);
        }

        $nilai = $this->penilaian->nilaiDariBacaan($ujian, $daftarKunci, $bacaan);

        $kode = ['benar' => 'b', 'salah' => 's', 'kosong' => 'k', 'ganda' => 'g'];
        $status = [];
        $pilih = [];
        $kunciIdx = [];
        foreach ($nilai['baris'] as $baris) {
            $status[] = $kode[$baris['status']];
            $pilih[] = $baris['jawaban_siswa'] !== null ? ord($baris['jawaban_siswa']) - 65 : null;
            $kunciIdx[] = ord($baris['jawaban_kunci']) - 65;
        }

        return response()->json([
            'terdeteksi' => true,
            'sudut' => $bacaan['sudut'],
            'titik' => $bacaan['titik'],
            'jari' => $bacaan['jari'],
            'status' => $status,
            'pilih' => $pilih,
            'kunci' => $kunciIdx,
            'nilai' => $nilai['nilai'],
            'nilai_maksimal' => $nilai['nilai_maksimal'],
            'benar' => $nilai['hitung']['benar'],
            'salah' => $nilai['hitung']['salah'],
            'kosong' => $nilai['hitung']['kosong'],
            'ganda' => $nilai['hitung']['ganda'],
            'ragu' => collect($bacaan['jawaban'])->where('ragu', true)->count(),
        ]);
    }

    /** Simpan hasil dari kamera: foto resolusi penuh dikoreksi dengan jalur resmi (sama seperti unggah). */
    public function pindaiSimpan(Request $request, Ujian $ujian): JsonResponse
    {
        Gate::authorize('update', $ujian);

        $data = $request->validate([
            'siswa_id' => ['required', Rule::exists('siswa', 'id')->where('kelas_id', $ujian->kelas_id)],
            'frame' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.config('omr.maks_ukuran_kb')],
        ], [
            'siswa_id.exists' => 'Siswa tidak terdaftar pada kelas ujian ini.',
        ]);

        if ($galat = $this->penilaian->galatPrasyarat($ujian)) {
            return response()->json(['ok' => false, 'pesan' => implode(' ', $galat)], 422);
        }

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $berkas = $request->file('frame');

        $hasil = $this->penilaian->koreksi(
            $ujian,
            $siswa,
            (string) file_get_contents($berkas->getRealPath()),
            $berkas->extension() ?: 'jpg',
            $request->user()
        );

        if ($hasil->status !== Hasil::STATUS_SELESAI) {
            return response()->json(['ok' => false, 'pesan' => "Lembar {$siswa->nama} gagal dibaca: {$hasil->catatan}"], 422);
        }

        // Siswa berikutnya yang belum selesai (urut nama, mulai setelah siswa ini).
        $urut = Siswa::where('kelas_id', $ujian->kelas_id)->orderBy('nama')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $selesai = Hasil::where('ujian_id', $ujian->id)->where('status', Hasil::STATUS_SELESAI)->pluck('siswa_id')->map(fn ($id) => (int) $id)->all();
        $posisi = array_search((int) $siswa->id, $urut, true);
        $berikut = null;
        foreach (array_merge(array_slice($urut, $posisi + 1), array_slice($urut, 0, $posisi + 1)) as $id) {
            if (! in_array($id, $selesai, true)) {
                $berikut = $id;
                break;
            }
        }

        $hasil->setRelation('ujian', $ujian);

        return response()->json([
            'ok' => true,
            'siswa' => $siswa->nama,
            'nilai' => (float) $hasil->nilai,
            'nilai_maksimal' => (float) $hasil->nilai_maksimal,
            'tuntas' => $hasil->tuntas(),
            'catatan' => $hasil->catatan,
            'url' => route('hasil.show', $hasil, false),
            'siswa_berikut_id' => $berikut,
        ]);
    }

    /** Unduh PDF LJK yang cocok dengan ujian ini. */
    public function ljk(Ujian $ujian): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view', $ujian);

        try {
            $pdf = $this->omr->unduhLjk($ujian);
        } catch (OmrException $e) {
            return back()->with('error', $e->getMessage());
        }

        $nama = 'LJK_'.Str::slug($ujian->nama_ujian).'_'.$ujian->jumlah_soal.'soal.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, $nama, ['Content-Type' => 'application/pdf']);
    }
}
