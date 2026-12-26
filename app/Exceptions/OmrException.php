<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/** Galat saat berkomunikasi dengan / membaca hasil layanan OMR. Pesan aman ditampilkan ke pengguna. */
class OmrException extends RuntimeException
{
    public function __construct(public readonly string $kode, string $pesan, ?Throwable $sebelumnya = null)
    {
        parent::__construct($pesan, 0, $sebelumnya);
    }
}
