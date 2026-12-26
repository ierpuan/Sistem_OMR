<?php

namespace App\Http\Requests;

use App\Models\Ujian;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UjianRequest extends FormRequest
{
    /** Ujian yang sedang diubah (null saat membuat baru). */
    public function ujian(): ?Ujian
    {
        $ujian = $this->route('ujian');

        return $ujian instanceof Ujian ? $ujian : null;
    }

    /**
     * Ujian yang sudah punya hasil koreksi dikunci: jumlah soal, pilihan, kelas,
     * kelompok soal, dan kunci tidak boleh diubah agar nilai lama tetap konsisten.
     */
    public function terkunci(): bool
    {
        return $this->ujian()?->hasil()->exists() ?? false;
    }

    public function authorize(): bool
    {
        $ujian = $this->ujian();

        return $ujian ? Gate::allows('update', $ujian) : true;
    }

    public function rules(): array
    {
        $dasar = [
            'nama_ujian' => ['required', 'string', 'max:150'],
            'mata_pelajaran' => ['required', 'string', 'max:100'],
            'tanggal_ujian' => ['required', 'date'],
            'kkm' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
        ];

        if ($this->terkunci()) {
            return $dasar;
        }

        return $dasar + [
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jumlah_soal' => ['required', 'integer', 'between:1,'.config('omr.maks_soal', 100)],
            'jumlah_pilihan' => ['required', 'integer', 'between:2,5'],
            'kelompok' => ['required', 'array', 'min:1', 'max:20'],
            'kelompok.*.nama' => ['nullable', 'string', 'max:100'],
            'kelompok.*.nomor_awal' => ['required', 'integer', 'min:1'],
            'kelompok.*.nomor_akhir' => ['required', 'integer', 'min:1'],
            'kelompok.*.bobot_total' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->terkunci() || $v->errors()->isNotEmpty()) {
                return;
            }

            $galat = Ujian::galatKelompok(
                $this->input('kelompok', []),
                (int) $this->input('jumlah_soal')
            );

            foreach ($galat as $pesan) {
                $v->errors()->add('kelompok', $pesan);
            }
        });
    }
}
