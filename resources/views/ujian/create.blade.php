@extends('layouts.app')

@section('title', 'Buat Ujian')

@section('content')
    <div class="card module-form-card module-form-wide">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-journal-text text-primary me-2"></i>Informasi Ujian dan Pembagian Soal</div>
        <div class="card-body">
            <form method="POST" action="{{ route('ujian.store') }}">
                @csrf
                @include('ujian._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan &amp; Isi Kunci Jawaban</button>
                    <a href="{{ route('ujian.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
