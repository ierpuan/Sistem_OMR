<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            color-scheme: light;
            --login-ink: #172b4d;
            --login-muted: #64748b;
            --login-blue: #2563eb;
        }

        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            color: var(--login-ink);
            background: #f4f7fc;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        .login-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(390px, 500px);
            align-items: stretch;
            padding: clamp(1rem, 4vw, 3.5rem);
            gap: clamp(1.5rem, 5vw, 5rem);
        }
        .login-welcome {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 620px;
            padding: clamp(2rem, 5vw, 4rem);
            overflow: hidden;
            border-radius: 2rem;
            color: #fff;
            background: radial-gradient(ellipse at 85% 15%, rgba(96,165,250,.55), transparent 35%),
                        linear-gradient(145deg, #14284b 0%, #1e40af 58%, #2563eb 100%);
            box-shadow: 0 24px 70px rgba(30, 64, 175, .2);
        }
        .login-welcome::after {
            position: absolute;
            right: -100px;
            bottom: -180px;
            width: 430px;
            height: 430px;
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 50%;
            box-shadow: 0 0 0 36px rgba(255,255,255,.035), 0 0 0 82px rgba(255,255,255,.03);
            content: "";
            pointer-events: none;
        }
        .school-brand { position: relative; z-index: 1; display: flex; align-items: center; gap: 1rem; }
        .school-logo {
            display: grid;
            flex: 0 0 62px;
            width: 62px;
            height: 62px;
            place-items: center;
            border: 1px solid rgba(255,255,255,.3);
            border-radius: 18px;
            color: #fff;
            background: rgba(255,255,255,.14);
            font-size: 1.7rem;
            backdrop-filter: blur(8px);
        }
        .school-brand p { margin: 0; color: rgba(255,255,255,.78); font-size: .82rem; letter-spacing: .04em; }
        .school-brand strong { display: block; margin-top: .2rem; font-size: 1rem; }
        .welcome-copy { position: relative; z-index: 1; max-width: 580px; padding: 3rem 0; }
        .welcome-copy .eyebrow { color: #bfdbfe; font-size: .8rem; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        .welcome-copy h1 { max-width: 540px; margin: 1rem 0; font-size: clamp(2.3rem, 4.5vw, 4.2rem); font-weight: 750; letter-spacing: -.045em; line-height: 1.08; }
        .welcome-copy p { max-width: 460px; margin: 0; color: rgba(255,255,255,.78); font-size: 1.05rem; line-height: 1.8; }
        .welcome-foot { position: relative; z-index: 1; color: rgba(255,255,255,.65); font-size: .83rem; }
        .login-panel { display: flex; align-items: center; justify-content: center; padding: 1rem 0; }
        .login-card { width: 100%; max-width: 430px; padding: clamp(1.5rem, 4vw, 2.75rem); border: 1px solid #e6ebf3; border-radius: 1.5rem; background: #fff; box-shadow: 0 20px 60px rgba(15, 23, 42, .08); }
        .mobile-brand { display: none; }
        .login-heading { margin-bottom: 2rem; }
        .login-heading h2 { margin: 0 0 .55rem; font-size: 1.8rem; font-weight: 750; letter-spacing: -.035em; }
        .login-heading p { margin: 0; color: var(--login-muted); }
        .form-label { margin-bottom: .5rem; color: #334155; font-size: .9rem; font-weight: 650; }
        .form-control { min-height: 50px; padding: .75rem .9rem; border-color: #dbe3ef; border-radius: .75rem; }
        .form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 .22rem rgba(37,99,235,.13); }
        .form-check { padding-left: 1.65rem; }
        .form-check-input { width: 1.05rem; height: 1.05rem; margin-left: -1.65rem; }
        .form-check-input:checked { border-color: var(--login-blue); background-color: var(--login-blue); }
        .login-submit { min-height: 50px; border: 0; border-radius: .75rem; background: linear-gradient(100deg, #2563eb, #1d4ed8); font-weight: 700; box-shadow: 0 8px 18px rgba(37,99,235,.2); }
        .login-submit:hover { background: #1d4ed8; }

        @media (max-width: 900px) {
            .login-page { grid-template-columns: minmax(0, 1fr) minmax(350px, 430px); gap: 1.5rem; padding: 1.25rem; }
            .login-welcome { min-height: 560px; padding: 2rem; }
            .school-logo { flex-basis: 52px; width: 52px; height: 52px; border-radius: 15px; }
        }
        @media (max-width: 700px) {
            .login-page { display: flex; min-height: 100vh; flex-direction: column; justify-content: center; gap: 0; padding: 0; background: #f4f7fc; }
            .login-welcome { display: none; }
            .login-panel { flex: 1; padding: 1.25rem; }
            .login-card { max-width: 460px; padding: clamp(1.4rem, 6vw, 2rem); border-radius: 1.25rem; }
            .mobile-brand { display: flex; justify-content: center; margin-bottom: 1.5rem; text-align: center; }
            .mobile-brand .school-logo { color: var(--login-blue); border-color: #dbeafe; background: #eff6ff; }
            .mobile-brand strong { color: var(--login-ink); }
            .mobile-brand p { color: var(--login-muted); }
            .login-heading { margin-bottom: 1.5rem; }
        }
        @media (max-width: 380px) {
            .login-panel { padding: .75rem; }
            .login-card { padding: 1.25rem; }
        }
        @media (max-height: 650px) and (min-width: 701px) {
            .login-page { padding-top: 1rem; padding-bottom: 1rem; }
            .login-welcome { min-height: 0; }
        }
    </style>
</head>
<body>
<main class="login-page">
    <section class="login-welcome" aria-label="Informasi sistem">
        <div class="school-brand">
            {{-- Area ini dapat diganti dengan logo sekolah setelah file logo tersedia. --}}
            <span class="school-logo" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
            <div>
                <p>Sistem Akademik</p>
                <strong>UPT SD Negeri 257 Gresik</strong>
            </div>
        </div>

        <div class="welcome-copy">
            <span class="eyebrow">Penilaian lebih teratur</span>
            <h1>Kelola hasil belajar dengan lebih mudah.</h1>
            <p>Masuk untuk mengelola data siswa, ujian, dan hasil penilaian dalam satu tempat.</p>
        </div>

        <div class="welcome-foot">Platform penilaian sekolah</div>
    </section>

    <section class="login-panel" aria-label="Formulir masuk">
        <div class="login-card">
            <div class="mobile-brand school-brand">
                {{-- Gunakan file logo sekolah di area ini setelah logo diberikan. --}}
                <span class="school-logo" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
                <div>
                    <p>Sistem Akademik</p>
                    <strong>UPT SD Negeri 257 Gresik</strong>
                </div>
            </div>

            <div class="login-heading">
                <h2>Selamat datang</h2>
                <p>Masuk ke akun Anda untuk melanjutkan.</p>
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror" autocomplete="username" autofocus required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <input type="password" id="password" name="password" autocomplete="current-password"
                           class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary login-submit w-100">Masuk</button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
