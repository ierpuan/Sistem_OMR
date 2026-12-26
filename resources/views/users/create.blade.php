@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="card module-form-card">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-person-plus text-primary me-2"></i>Informasi Pengguna</div>
        <div class="card-body">
            <form method="POST" action="{{ route('users.store') }}">
                @csrf
                @include('users._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
