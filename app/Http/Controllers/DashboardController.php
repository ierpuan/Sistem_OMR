<?php

namespace App\Http\Controllers;

use App\Models\Hasil;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $hanyaMilikSendiri = $user->isGuru();

        // Guru hanya melihat ujian miliknya; admin melihat semuanya.
        $ujianQuery = Ujian::query()
            ->when($hanyaMilikSendiri, fn ($q) => $q->where('user_id', $user->id));

        $statistik = [
            'kelas' => Kelas::count(),
            'siswa' => Siswa::count(),
            'ujian' => (clone $ujianQuery)->count(),
            'hasil' => Hasil::where('status', Hasil::STATUS_SELESAI)
                ->whereHas('ujian', fn ($q) => $q->when($hanyaMilikSendiri, fn ($w) => $w->where('user_id', $user->id)))
                ->count(),
        ];

        $ujianTerbaru = (clone $ujianQuery)
            ->with('kelas')
            ->orderByDesc('tanggal_ujian')
            ->limit(5)
            ->get();

        return view('dashboard', compact('statistik', 'ujianTerbaru'));
    }
}
