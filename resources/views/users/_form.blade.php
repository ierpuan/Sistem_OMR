@php($editing = $user->exists)

<div class="mb-3">
    <label for="name" class="form-label">Nama Lengkap</label>
    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
           class="form-control @error('name') is-invalid @enderror" required>
    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
               class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="nip" class="form-label">NIP <span class="text-muted">(opsional)</span></label>
        <input type="text" id="nip" name="nip" value="{{ old('nip', $user->nip) }}"
               class="form-control @error('nip') is-invalid @enderror">
        @error('nip') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mb-3">
    <label for="role" class="form-label">Peran</label>
    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
        @foreach (\App\Models\User::ROLES as $peran)
            <option value="{{ $peran }}" @selected(old('role', $user->role) === $peran)>{{ ucfirst($peran) }}</option>
        @endforeach
    </select>
    @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="password" class="form-label">
            Kata Sandi
            @if ($editing) <span class="text-muted">(kosongkan jika tidak diubah)</span> @endif
        </label>
        <input type="password" id="password" name="password"
               class="form-control @error('password') is-invalid @enderror" @required(! $editing) autocomplete="new-password">
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               class="form-control" @required(! $editing) autocomplete="new-password">
    </div>
</div>
