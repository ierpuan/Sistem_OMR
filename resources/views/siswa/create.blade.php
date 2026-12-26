@extends('layouts.app')

@section('title', 'Tambah Siswa')

@section('content')
    <div class="card module-form-card">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-mortarboard text-primary me-2"></i>Informasi Siswa</div>
        <div class="card-body">
            <form method="POST" action="{{ route('siswa.store') }}">
                @csrf
                @include('siswa._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
