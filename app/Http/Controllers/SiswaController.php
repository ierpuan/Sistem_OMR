<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar siswa dapat dilihat semua pengguna login; tambah/ubah/hapus khusus admin
 * (pembatasan ada di routes/web.php).
 */
class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $siswa = Siswa::with('kelas')
            ->when($request->filled('kelas_id'), fn ($query) => $query->where('kelas_id', $request->query('kelas_id')))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nis', 'like', "%{$q}%")
            ))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('siswa.index', [
            'siswa' => $siswa,
            'daftarKelas' => $this->daftarKelas(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('siswa.create', [
            'siswa' => new Siswa(['kelas_id' => $request->query('kelas_id')]),
            'daftarKelas' => $this->daftarKelas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Siswa::create($this->validasi($request));

        return redirect()->route('siswa.index')->with('success', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Siswa $siswa): View
    {
        return view('siswa.edit', [
            'siswa' => $siswa,
            'daftarKelas' => $this->daftarKelas(),
        ]);
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $siswa->update($this->validasi($request, $siswa));

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        if ($siswa->hasil()->exists()) {
            return back()->with('error', 'Siswa tidak dapat dihapus karena sudah memiliki hasil ujian.');
        }

        $siswa->delete();

        return redirect()->route('siswa.index')->with('success', 'Siswa berhasil dihapus.');
    }

    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'nis' => ['required', 'string', 'max:20', Rule::unique('siswa', 'nis')->ignore($siswa?->id)],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('siswa', 'nisn')->ignore($siswa?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in([Siswa::JK_LAKI, Siswa::JK_PEREMPUAN])],
        ], [
            'nis.unique' => 'NIS sudah terdaftar.',
            'nisn.unique' => 'NISN sudah terdaftar.',
        ]);
    }

    private function daftarKelas(): Collection
    {
        return Kelas::orderByDesc('tahun_ajaran')->orderBy('tingkat')->orderBy('nama_kelas')->get();
    }
}
