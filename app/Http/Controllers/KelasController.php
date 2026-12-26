<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar kelas dapat dilihat semua pengguna login; tambah/ubah/hapus khusus admin
 * (pembatasan ada di routes/web.php).
 */
class KelasController extends Controller
{
    public function index(): View
    {
        $kelas = Kelas::with('waliKelas')
            ->withCount('siswa')
            ->orderByDesc('tahun_ajaran')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->paginate(10);

        return view('kelas.index', compact('kelas'));
    }

    public function create(): View
    {
        return view('kelas.create', [
            'kelas' => new Kelas(['tahun_ajaran' => $this->tahunAjaranSekarang()]),
            'daftarGuru' => $this->daftarGuru(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Kelas::create($this->validasi($request));

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(Kelas $kelas): View
    {
        return view('kelas.edit', [
            'kelas' => $kelas,
            'daftarGuru' => $this->daftarGuru(),
        ]);
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $kelas->update($this->validasi($request, $kelas));

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->siswa()->exists() || $kelas->ujian()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki siswa atau ujian.');
        }

        $kelas->delete();

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil dihapus.');
    }

    private function validasi(Request $request, ?Kelas $kelas = null): array
    {
        return $request->validate([
            'nama_kelas' => [
                'required', 'string', 'max:20',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(fn ($q) => $q->where('tahun_ajaran', $request->input('tahun_ajaran')))
                    ->ignore($kelas?->id),
            ],
            'tingkat' => ['required', 'integer', 'between:1,6'],
            'tahun_ajaran' => [
                'bail', 'required', 'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    [$awal, $akhir] = array_map('intval', explode('/', $value));
                    if ($akhir !== $awal + 1) {
                        $fail('Tahun ajaran harus berurutan, contoh 2026/2027.');
                    }
                },
            ],
            'wali_kelas_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_GURU)],
        ], [
            'nama_kelas.unique' => 'Kelas dengan nama dan tahun ajaran tersebut sudah ada.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);
    }

    private function tahunAjaranSekarang(): string
    {
        $sekarang = now();
        $awal = $sekarang->month >= 7 ? $sekarang->year : $sekarang->year - 1;

        return $awal.'/'.($awal + 1);
    }

    private function daftarGuru(): Collection
    {
        return User::where('role', User::ROLE_GURU)->orderBy('name')->get();
    }
}
