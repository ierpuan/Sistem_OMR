@extends('layouts.app')

@section('title', 'Ubah Ujian')

@section('content')
    <div class="card module-form-card module-form-wide">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-journal-text text-primary me-2"></i>Perbarui Informasi Ujian</div>
        <div class="card-body">
            <form method="POST" action="{{ route('ujian.update', $ujian) }}">
                @csrf
                @method('PUT')
                @include('ujian._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                    <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
