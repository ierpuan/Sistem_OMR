@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <div class="card module-form-card">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-person-gear text-primary me-2"></i>Perbarui Informasi Pengguna</div>
        <div class="card-body">
            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')
                @include('users._form')

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
