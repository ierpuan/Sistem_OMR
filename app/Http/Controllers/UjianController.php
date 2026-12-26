<?php

namespace App\Http\Controllers;

use App\Http\Requests\UjianRequest;
use App\Models\KelompokSoal;
use App\Models\Kelas;
use App\Models\KunciJawaban;
use App\Models\Ujian;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UjianController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->query('q'));

        $ujian = Ujian::query()
            ->with(['kelas', 'guru'])
            ->withCount(['kunciJawaban', 'hasil'])
            ->withSum('kelompokSoal as total_poin', 'bobot_total')
            ->when($user->isGuru(), fn ($query) => $query->where('user_id', $user->id))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('nama_ujian', 'like', "%{$q}%")->orWhere('mata_pelajaran', 'like', "%{$q}%")
            ))
            ->orderByDesc('tanggal_ujian')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('ujian.index', compact('ujian'));
    }

    public function create(): View
    {
        return view('ujian.create', [
            'ujian' => new Ujian([
                'tanggal_ujian' => now(),
                'jumlah_pilihan' => 4,
            ]),
            'daftarKelas' => $this->daftarKelas(),
            'terkunci' => false,
        ]);
    }

    public function store(UjianRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ujian = DB::transaction(function () use ($data, $request) {
            $ujian = Ujian::create([
                'user_id' => $request->user()->id,
                'kelas_id' => $data['kelas_id'],
                'nama_ujian' => $data['nama_ujian'],
                'mata_pelajaran' => $data['mata_pelajaran'],
                'tanggal_ujian' => $data['tanggal_ujian'],
                'jumlah_soal' => $data['jumlah_soal'],
                'jumlah_pilihan' => $data['jumlah_pilihan'],
                'kkm' => $data['kkm'] ?? null,
            ]);

            $this->simpanKelompok($ujian, $data['kelompok']);

            return $ujian;
        });

        return redirect()
            ->route('ujian.kunci.edit', $ujian)
            ->with('success', 'Ujian berhasil dibuat. Lanjutkan dengan mengisi kunci jawaban.');
    }

    public function show(Ujian $ujian): View
    {
        Gate::authorize('view', $ujian);

        $ujian->load(['kelas', 'guru', 'kelompokSoal', 'kunciJawaban']);
        $ujian->loadCount('hasil');

        return view('ujian.show', compact('ujian'));
    }

    public function edit(Ujian $ujian): View
    {
        Gate::authorize('update', $ujian);

        $ujian->load('kelompokSoal');

        return view('ujian.edit', [
            'ujian' => $ujian,
            'daftarKelas' => $this->daftarKelas(),
            'terkunci' => $ujian->hasil()->exists(),
        ]);
    }

    public function update(UjianRequest $request, Ujian $ujian): RedirectResponse
    {
        $data = $request->validated();

        if ($request->terkunci()) {
            $ujian->update([
                'nama_ujian' => $data['nama_ujian'],
                'mata_pelajaran' => $data['mata_pelajaran'],
                'tanggal_ujian' => $data['tanggal_ujian'],
                'kkm' => $data['kkm'] ?? null,
            ]);

            return redirect()->route('ujian.show', $ujian)
                ->with('success', 'Ujian diperbarui. Jumlah soal, kelompok, dan kunci tidak diubah karena sudah ada hasil koreksi.');
        }

        DB::transaction(function () use ($ujian, $data) {
            $ujian->update([
                'kelas_id' => $data['kelas_id'],
                'nama_ujian' => $data['nama_ujian'],
                'mata_pelajaran' => $data['mata_pelajaran'],
                'tanggal_ujian' => $data['tanggal_ujian'],
                'jumlah_soal' => $data['jumlah_soal'],
                'jumlah_pilihan' => $data['jumlah_pilihan'],
                'kkm' => $data['kkm'] ?? null,
            ]);

            $this->simpanKelompok($ujian, $data['kelompok']);

            // Buang kunci yang tidak lagi sesuai jumlah soal / jumlah pilihan.
            KunciJawaban::where('ujian_id', $ujian->id)
                ->where('nomor_soal', '>', $ujian->jumlah_soal)
                ->delete();
            KunciJawaban::where('ujian_id', $ujian->id)
                ->whereNotIn('jawaban', $ujian->daftarPilihan())
                ->delete();
        });

        $pesan = 'Ujian berhasil diperbarui.';
        if (! $ujian->kunciLengkap()) {
            $pesan .= ' Periksa kembali kunci jawaban, karena belum lengkap.';
        }

        return redirect()->route('ujian.show', $ujian)->with('success', $pesan);
    }

    public function destroy(Ujian $ujian): RedirectResponse
    {
        Gate::authorize('delete', $ujian);

        if ($ujian->hasil()->exists()) {
            return back()->with('error', 'Ujian tidak dapat dihapus karena sudah memiliki hasil koreksi.');
        }

        $ujian->delete();

        return redirect()->route('ujian.index')->with('success', 'Ujian berhasil dihapus.');
    }

    /** Ganti seluruh kelompok soal ujian; urutan diberikan menurut nomor_awal. */
    private function simpanKelompok(Ujian $ujian, array $baris): void
    {
        KelompokSoal::where('ujian_id', $ujian->id)->delete();

        $terurut = collect($baris)->sortBy(fn ($b) => (int) $b['nomor_awal'])->values();

        foreach ($terurut as $i => $b) {
            KelompokSoal::create([
                'ujian_id' => $ujian->id,
                'urutan' => $i + 1,
                'nama' => $b['nama'] ?? null,
                'nomor_awal' => $b['nomor_awal'],
                'nomor_akhir' => $b['nomor_akhir'],
                'bobot_total' => $b['bobot_total'],
            ]);
        }
    }

    private function daftarKelas(): Collection
    {
        return Kelas::orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')->get();
    }
}
