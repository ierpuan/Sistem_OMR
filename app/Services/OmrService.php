<?php

namespace App\Services;

use App\Exceptions\OmrException;
use App\Models\Ujian;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP untuk layanan OMR (Python). Layanan hanya MEMBACA tanda pada lembar;
 * penilaian (kunci, bobot) dilakukan oleh PenilaianService.
 */
class OmrService
{
    private function klien(?int $timeout = null): PendingRequest
    {
        $klien = Http::timeout($timeout ?? (int) config('omr.timeout'))->acceptJson();

        $kunciApi = config('omr.api_key');

        return $kunciApi ? $klien->withHeaders(['X-API-Key' => $kunciApi]) : $klien;
    }

    private function url(string $path): string
    {
        return rtrim((string) config('omr.url'), '/').$path;
    }

    /** Apakah layanan OMR dapat dihubungi? */
    public function sehat(): bool
    {
        try {
            return $this->klien(3)->get($this->url('/health'))->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Baca satu lembar jawaban.
     *
     * @param  string[]  $kunci  huruf kunci berurutan untuk nomor 1..N (dipakai layanan hanya untuk pewarnaan gambar)
     * @return array{jawaban: array, ringkasan: array, peringatan: array, gambar_anotasi: ?string}
     *
     * @throws OmrException
     */
    public function baca(string $isiFile, string $namaFile, Ujian $ujian, array $kunci): array
    {
        try {
            $respons = $this->klien()
                ->attach('file', $isiFile, $namaFile)
                ->post($this->url('/grade'), [
                    'jumlah_soal' => $ujian->jumlah_soal,
                    'jumlah_pilihan' => $ujian->jumlah_pilihan,
                    'kunci' => json_encode(array_values($kunci)),
                ]);
        } catch (ConnectionException $e) {
            throw new OmrException(
                'layanan_tidak_tersedia',
                'Layanan OMR tidak dapat dihubungi. Pastikan layanan Python berjalan dan OMR_SERVICE_URL benar.',
                $e
            );
        }

        if ($respons->failed()) {
            throw $this->galatDariRespons($respons);
        }

        $data = $respons->json();

        if (! is_array($data) || ! ($data['ok'] ?? false) || count($data['jawaban'] ?? []) !== $ujian->jumlah_soal) {
            throw new OmrException('respons_tidak_valid', 'Respons layanan OMR tidak valid atau jumlah jawaban tidak sesuai.');
        }

        return $data;
    }

    /**
     * Baca satu frame kamera (ringan) untuk tampilan langsung. Tidak melempar galat bila lembar belum terlihat:
     * hasilnya berisi terdeteksi=false beserta alasan/pesan.
     *
     * @return array<string, mixed>
     *
     * @throws OmrException bila layanan tidak dapat dihubungi / respons tidak valid
     */
    public function pindai(string $isiFrame, Ujian $ujian): array
    {
        try {
            $respons = $this->klien(10)
                ->attach('file', $isiFrame, 'frame.jpg')
                ->post($this->url('/scan'), [
                    'jumlah_soal' => $ujian->jumlah_soal,
                    'jumlah_pilihan' => $ujian->jumlah_pilihan,
                ]);
        } catch (ConnectionException $e) {
            throw new OmrException('layanan_tidak_tersedia', 'Layanan OMR tidak dapat dihubungi. Pastikan layanan Python berjalan.', $e);
        }

        if ($respons->failed()) {
            throw $this->galatDariRespons($respons);
        }

        $data = $respons->json();

        if (! is_array($data) || ! array_key_exists('terdeteksi', $data)) {
            throw new OmrException('respons_tidak_valid', 'Respons layanan OMR tidak valid.');
        }

        if ($data['terdeteksi'] && (count($data['jawaban'] ?? []) !== $ujian->jumlah_soal || count($data['titik'] ?? []) !== $ujian->jumlah_soal)) {
            throw new OmrException('respons_tidak_valid', 'Jumlah jawaban dari layanan OMR tidak sesuai ujian.');
        }

        return $data;
    }

    /**
     * Unduh PDF LJK yang cocok dengan jumlah soal/pilihan ujian.
     *
     * @throws OmrException
     */
    public function unduhLjk(Ujian $ujian): string
    {
        try {
            $respons = $this->klien()->get($this->url('/ljk'), [
                'soal' => $ujian->jumlah_soal,
                'pilihan' => $ujian->jumlah_pilihan,
                'judul' => mb_substr($ujian->nama_ujian.' - '.$ujian->mata_pelajaran, 0, 80),
            ]);
        } catch (ConnectionException $e) {
            throw new OmrException('layanan_tidak_tersedia', 'Layanan OMR tidak dapat dihubungi, LJK belum dapat dibuat.', $e);
        }

        if ($respons->failed()) {
            throw $this->galatDariRespons($respons);
        }

        return $respons->body();
    }

    private function galatDariRespons(Response $respons): OmrException
    {
        $detail = $respons->json('detail');

        if (is_array($detail) && isset($detail['pesan'])) {
            return new OmrException((string) ($detail['kode'] ?? 'galat_omr'), (string) $detail['pesan']);
        }

        if ($respons->status() === 401) {
            return new OmrException('tidak_diizinkan', 'Layanan OMR menolak akses. Periksa OMR_API_KEY.');
        }

        if ($respons->status() === 422 && is_array($detail)) {
            return new OmrException('parameter_tidak_valid', 'Parameter ke layanan OMR tidak valid.');
        }

        return new OmrException('galat_omr', 'Layanan OMR mengembalikan galat (HTTP '.$respons->status().').');
    }
}
