@extends('layouts.app')

@section('title', 'Ubah Siswa')

@section('content')
    <div class="card module-form-card">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-mortarboard text-primary me-2"></i>Perbarui Informasi Siswa</div>
        <div class="card-body">
            <form method="POST" action="{{ route('siswa.update', $siswa) }}">
                @csrf
                @method('PUT')
                @include('siswa._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                    <a href="{{ route('siswa.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
