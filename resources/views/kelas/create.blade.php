@extends('layouts.app')

@section('title', 'Tambah Kelas')

@section('content')
    <div class="card module-form-card">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-building text-primary me-2"></i>Informasi Kelas</div>
        <div class="card-body">
            <form method="POST" action="{{ route('kelas.store') }}">
                @csrf
                @include('kelas._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('kelas.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
