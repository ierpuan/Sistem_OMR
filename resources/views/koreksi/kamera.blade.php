@extends('layouts.app')

@section('title', 'Pindai Kamera')

@push('styles')
<style>
    .kamera-wrap { position: relative; background: #000; border-radius: .5rem; overflow: hidden; max-width: 780px; min-height: 220px; }
    .kamera-wrap video { width: 100%; display: block; }
    .kamera-wrap canvas { position: absolute; left: 0; top: 0; width: 100%; height: 100%; pointer-events: none; }
    #riwayat li { font-size: .9rem; }
</style>
@endpush

@section('content')
    @php
        $siap = $galat === [];
        $konfig = [
            'urlPindai' => route('ujian.kamera.pindai', $ujian, false),
            'urlSimpan' => route('ujian.kamera.simpan', $ujian, false),
            'csrf' => csrf_token(),
            'selesai' => $selesai,
            'siswa' => $daftarSiswa->mapWithKeys(fn ($s) => [$s->id => ['nama' => $s->nama, 'nis' => $s->nis]])->all(),
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $ujian->nama_ujian }}</h4>
            <div class="text-muted">
                {{ $ujian->mata_pelajaran }} &middot; Kelas {{ $ujian->kelas->label }} &middot;
                {{ $ujian->jumlah_soal }} soal &middot; total {{ number_format($ujian->skorMaksimal(), 2, ',', '.') }} poin
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @if ($layananAktif)
                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Layanan OMR aktif</span>
            @else
                <span class="badge text-bg-danger"><i class="bi bi-x-circle me-1"></i>Layanan OMR tidak aktif</span>
            @endif
            <a href="{{ route('ujian.koreksi.index', $ujian) }}" class="btn btn-outline-secondary btn-sm">Mode unggah berkas</a>
            <a href="{{ route('ujian.show', $ujian) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    @unless ($layananAktif)
        <div class="alert alert-warning">
            Layanan OMR belum dapat dihubungi. Jalankan di folder <code>omr-service</code>:
            <code>uvicorn app:app --host 127.0.0.1 --port 8001</code>
        </div>
    @endunless

    @unless ($siap)
        <div class="alert alert-danger">
            <strong>Ujian belum siap dikoreksi:</strong>
            <ul class="mb-2">
                @foreach ($galat as $g)
                    <li>{{ $g }}</li>
                @endforeach
            </ul>
            <a href="{{ route('ujian.kunci.edit', $ujian) }}" class="btn btn-sm btn-outline-danger">Lengkapi kunci</a>
        </div>
    @else
        <div id="peringatanAman" class="alert alert-warning d-none">
            <strong>Kamera tidak dapat diakses.</strong> Browser hanya mengizinkan kamera pada alamat <strong>HTTPS</strong> atau <code>localhost</code>.
            Pilihan:
            <ol class="mb-0">
                <li>Buka halaman ini di laptop lewat <code>http://localhost:8000</code> atau <code>http://127.0.0.1:8000</code> (memakai webcam).</li>
                <li>Untuk HP: jalankan tunnel HTTPS, mis. <code>cloudflared tunnel --url http://127.0.0.1:8000</code> atau <code>ngrok http 8000</code>, lalu buka alamat <code>https://...</code> yang muncul di HP.</li>
                <li>Chrome Android (satu Wi-Fi): jalankan <code>php artisan serve --host=0.0.0.0</code>, buka <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code>,
                    isi <code>http://IP-LAPTOP:8000</code>, aktifkan, lalu mulai ulang Chrome.</li>
            </ol>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div id="status" class="alert alert-secondary py-2 mb-2">Tekan "Mulai Kamera" untuk memulai.</div>

                <div class="kamera-wrap mb-2">
                    <video id="video" playsinline muted autoplay></video>
                    <canvas id="overlay"></canvas>
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <button type="button" id="btnMulai" class="btn btn-primary"><i class="bi bi-camera-video me-1"></i>Mulai Kamera</button>
                    <button type="button" id="btnHenti" class="btn btn-outline-secondary" disabled>Hentikan</button>
                    <button type="button" id="btnSimpan" class="btn btn-success" disabled><i class="bi bi-check2-circle me-1"></i>Simpan sekarang</button>
                    <select id="pilihKamera" class="form-select form-select-sm d-none" style="max-width: 240px;" aria-label="Pilih kamera"></select>
                </div>
                <div class="form-text mt-2">
                    Tahan lembar (keempat kotak hitam di sudut harus terlihat) sampai bingkai berubah hijau. Nilai pada layar adalah
                    <strong>perkiraan langsung</strong>; nilai resmi dihitung ulang dari foto resolusi penuh saat disimpan.
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <label for="siswa" class="form-label fw-semibold">Siswa yang sedang dipindai</label>
                        <select id="siswa" class="form-select mb-3">
                            <option value="">- Pilih siswa -</option>
                            @foreach ($daftarSiswa as $s)
                                <option value="{{ $s->id }}">{{ $s->nama }} ({{ $s->nis }}){{ in_array($s->id, $selesai, true) ? ' - sudah' : '' }}</option>
                            @endforeach
                        </select>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="otomatis" checked>
                            <label class="form-check-label" for="otomatis">Simpan otomatis saat lembar stabil</label>
                        </div>
                        <div class="small text-muted">Selesai: <strong id="jumlahSelesai">{{ count($selesai) }}</strong> / {{ $daftarSiswa->count() }} siswa</div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Riwayat sesi ini</div>
                    <ol id="riwayat" class="list-group list-group-flush list-group-numbered mb-0">
                        <li class="list-group-item text-muted" id="riwayatKosong">Belum ada.</li>
                    </ol>
                </div>
            </div>
        </div>
    @endunless
@endsection

@if ($siap)
@push('scripts')
<script>
(function () {
    const CFG = @json($konfig);
    const SELESAI = new Set(CFG.selesai.map(Number));
    const PERLU_STABIL = 3;

    const el = (id) => document.getElementById(id);
    const video = el('video');
    const overlay = el('overlay');
    const ctx = overlay.getContext('2d');
    const tangkap = document.createElement('canvas');

    const S = { aliran: null, jalan: false, kirim: false, simpan: false, stabil: 0, sig: null, sudutLama: null,
                terakhir: null, terkunci: false, hilang: 0, toast: null, toastSampai: 0, audio: null };

    const angka = (x) => Number(x).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const tunggu = (ms) => new Promise((r) => setTimeout(r, ms));

    function pesan(teks, jenis) {
        const e = el('status');
        e.textContent = teks;
        e.className = 'alert py-2 mb-2 alert-' + (jenis || 'secondary');
    }

    function bunyi(nada) {
        if (!S.audio) return;
        try {
            const o = S.audio.createOscillator(), g = S.audio.createGain();
            o.frequency.value = nada || 880; g.gain.value = 0.08;
            o.connect(g); g.connect(S.audio.destination);
            o.start(); o.stop(S.audio.currentTime + 0.12);
        } catch (e) { /* abaikan */ }
    }

    function tampilToast(teks, warna) {
        S.toast = { teks: teks, warna: warna };
        S.toastSampai = Date.now() + 3500;
    }

    // ---------------------------------------------------------------- kamera
    async function isiDaftarKamera() {
        try {
            const daftar = (await navigator.mediaDevices.enumerateDevices()).filter((d) => d.kind === 'videoinput');
            const pilih = el('pilihKamera');
            if (daftar.length < 2) { pilih.classList.add('d-none'); return; }
            const aktif = S.aliran.getVideoTracks()[0].getSettings().deviceId;
            pilih.innerHTML = '';
            daftar.forEach((d, i) => {
                const o = document.createElement('option');
                o.value = d.deviceId; o.textContent = d.label || ('Kamera ' + (i + 1));
                if (d.deviceId === aktif) o.selected = true;
                pilih.appendChild(o);
            });
            pilih.classList.remove('d-none');
        } catch (e) { /* abaikan */ }
    }

    async function mulai(deviceId) {
        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            el('peringatanAman').classList.remove('d-none');
            pesan('Kamera tidak dapat diakses pada alamat ini (lihat petunjuk di atas).', 'warning');
            return;
        }
        berhenti(true);
        const video_ = deviceId
            ? { deviceId: { exact: deviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } }
            : { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } };
        try {
            S.aliran = await navigator.mediaDevices.getUserMedia({ audio: false, video: video_ });
        } catch (e) {
            pesan('Kamera tidak dapat dibuka: ' + (e.message || e.name) + '. Izinkan akses kamera pada browser.', 'danger');
            return;
        }
        video.srcObject = S.aliran;
        try { await video.play(); } catch (e) { /* diputar otomatis */ }
        if (!S.audio) { try { S.audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { S.audio = null; } }
        await isiDaftarKamera();

        S.jalan = true; S.stabil = 0; S.sig = null; S.sudutLama = null; S.terkunci = false; S.terakhir = null;
        el('btnMulai').disabled = true; el('btnHenti').disabled = false; el('btnSimpan').disabled = false;
        pesan('Kamera aktif. Arahkan ke lembar jawaban.', 'info');
        putaran();
        requestAnimationFrame(gambarLoop);
    }

    function berhenti(diam) {
        S.jalan = false;
        if (S.aliran) { S.aliran.getTracks().forEach((t) => t.stop()); S.aliran = null; }
        video.srcObject = null;
        ctx.clearRect(0, 0, overlay.width, overlay.height);
        el('btnMulai').disabled = false; el('btnHenti').disabled = true; el('btnSimpan').disabled = true;
        if (!diam) pesan('Kamera dihentikan.', 'secondary');
    }

    function ambilFrame(lebarMaks, kualitas) {
        return new Promise((resolve) => {
            const skala = Math.min(1, lebarMaks / video.videoWidth);
            tangkap.width = Math.round(video.videoWidth * skala);
            tangkap.height = Math.round(video.videoHeight * skala);
            tangkap.getContext('2d').drawImage(video, 0, 0, tangkap.width, tangkap.height);
            tangkap.toBlob((b) => resolve(b), 'image/jpeg', kualitas);
        });
    }

    // ----------------------------------------------------------- pindai langsung
    async function putaran() {
        if (!S.jalan) return;
        if (S.kirim || S.simpan || video.readyState < 2 || !video.videoWidth) { setTimeout(putaran, 150); return; }
        S.kirim = true;
        try {
            const blob = await ambilFrame(960, 0.6);
            const fd = new FormData();
            fd.append('frame', blob, 'frame.jpg');
            const r = await fetch(CFG.urlPindai, {
                method: 'POST', body: fd, credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' },
            });
            if (!r.ok) {
                const j = await r.json().catch(() => ({}));
                throw new Error(j.pesan || j.message || ('HTTP ' + r.status));
            }
            proses(await r.json());
        } catch (e) {
            S.terakhir = null;
            pesan('Gagal memproses frame: ' + e.message, 'danger');
            await tunggu(1000);
        } finally {
            S.kirim = false;
            setTimeout(putaran, 60);
        }
    }

    function teksTidakTerdeteksi(h) {
        if (h.alasan === 'penanda_tidak_ditemukan') return 'Lembar belum terdeteksi. Pastikan keempat kotak hitam di sudut terlihat jelas dan cahaya merata.';
        if (h.alasan === 'template_tidak_cocok') return 'Lembar terdeteksi tetapi tidak cocok dengan ujian ini (jumlah soal/pilihan berbeda atau gambar kurang fokus).';
        return h.pesan || 'Arahkan kamera ke lembar jawaban.';
    }

    function proses(h) {
        S.terakhir = h;
        if (!h.terdeteksi) {
            S.stabil = 0; S.sig = null; S.sudutLama = null; S.hilang++;
            if (S.terkunci && S.hilang >= 2) S.terkunci = false; // lembar sudah diganti
            pesan(S.terkunci ? 'Lembar tersimpan. Ganti dengan lembar berikutnya.' : teksTidakTerdeteksi(h),
                  h.alasan === 'template_tidak_cocok' ? 'warning' : (S.terkunci ? 'success' : 'secondary'));
            return;
        }
        S.hilang = 0;

        const sig = h.status.join('') + h.pilih.map((x) => (x === null ? '-' : x)).join('');
        const geser = S.sudutLama
            ? Math.max.apply(null, h.sudut.map((p, i) => Math.hypot(p[0] - S.sudutLama[i][0], p[1] - S.sudutLama[i][1])))
            : 1;
        S.stabil = (sig === S.sig && geser < 0.02) ? S.stabil + 1 : 1;
        S.sig = sig; S.sudutLama = h.sudut;

        const sid = el('siswa').value;
        if (S.terkunci) {
            pesan('Lembar sudah disimpan. Ganti dengan lembar berikutnya.', 'success');
        } else if (!sid) {
            pesan('Lembar terdeteksi. Pilih siswa terlebih dahulu.', 'warning');
        } else if (el('otomatis').checked) {
            pesan('Lembar terdeteksi. Tahan sebentar... ' + Math.min(S.stabil, PERLU_STABIL) + '/' + PERLU_STABIL, 'info');
            if (S.stabil >= PERLU_STABIL) simpan();
        } else {
            pesan('Lembar terdeteksi. Tekan "Simpan sekarang" untuk menyimpan.', 'info');
        }
    }

    // ---------------------------------------------------------------- simpan
    async function simpan() {
        if (S.simpan || S.terkunci) return;
        const sid = el('siswa').value;
        if (!sid) { pesan('Pilih siswa terlebih dahulu.', 'warning'); return; }
        if (!S.terakhir || !S.terakhir.terdeteksi) { pesan('Lembar belum terdeteksi.', 'warning'); return; }

        S.simpan = true;
        pesan('Menyimpan dan menilai foto resolusi penuh...', 'info');
        try {
            const blob = await ambilFrame(2400, 0.92);
            const fd = new FormData();
            fd.append('siswa_id', sid);
            fd.append('frame', blob, 'lembar.jpg');
            const r = await fetch(CFG.urlSimpan, {
                method: 'POST', body: fd, credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' },
            });
            const j = await r.json().catch(() => ({ ok: false, pesan: 'Respons tidak valid (HTTP ' + r.status + ').' }));
            if (!r.ok || !j.ok) {
                const galatValidasi = j.errors ? Object.values(j.errors)[0][0] : null;
                throw new Error(j.pesan || galatValidasi || j.message || ('HTTP ' + r.status));
            }
            berhasil(j, sid);
        } catch (e) {
            tampilToast('Gagal: ' + e.message, '#dc2626');
            pesan('Gagal menyimpan: ' + e.message, 'danger');
            S.stabil = 0;
            await tunggu(2500);
        } finally {
            S.simpan = false;
        }
    }

    function berhasil(j, sid) {
        S.terkunci = true; S.stabil = 0; S.hilang = 0;
        bunyi(880);

        SELESAI.add(Number(sid));
        const opsi = el('siswa').querySelector('option[value="' + sid + '"]');
        if (opsi && opsi.textContent.indexOf('- sudah') === -1) opsi.textContent += ' - sudah';
        el('jumlahSelesai').textContent = SELESAI.size;

        const label = j.nilai_maksimal ? (angka(j.nilai) + ' / ' + angka(j.nilai_maksimal)) : angka(j.nilai);
        const status = j.tuntas === true ? ' - Tuntas' : (j.tuntas === false ? ' - Belum tuntas' : '');
        tampilToast(j.siswa + ': ' + label + status, '#16a34a');

        const kosong = el('riwayatKosong'); if (kosong) kosong.remove();
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-start';
        li.innerHTML = '<div class="ms-2 me-auto"><div class="fw-semibold"></div><div class="small text-muted"></div></div>';
        li.querySelector('.fw-semibold').textContent = j.siswa;
        li.querySelector('.small').textContent = 'Nilai ' + label + status + (j.catatan ? ' (ada soal ragu)' : '');
        const a = document.createElement('a'); a.href = j.url; a.target = '_blank'; a.className = 'btn btn-sm btn-outline-primary'; a.textContent = 'Lihat';
        li.appendChild(a);
        el('riwayat').insertBefore(li, el('riwayat').firstChild);

        if (j.siswa_berikut_id) {
            el('siswa').value = String(j.siswa_berikut_id);
            pesan('Tersimpan. Ganti dengan lembar ' + (CFG.siswa[j.siswa_berikut_id] ? CFG.siswa[j.siswa_berikut_id].nama : 'berikutnya') + '.', 'success');
        } else {
            pesan('Tersimpan. Semua siswa sudah dikoreksi.', 'success');
        }
    }

    // --------------------------------------------------------------- overlay
    function sesuaikan() {
        const w = video.clientWidth, h = video.clientHeight;
        if (w && h && (overlay.width !== w || overlay.height !== h)) { overlay.width = w; overlay.height = h; }
    }

    function lingkaran(p, r, warna, tebal) {
        ctx.beginPath(); ctx.arc(p[0] * overlay.width, p[1] * overlay.height, r, 0, Math.PI * 2);
        ctx.strokeStyle = warna; ctx.lineWidth = tebal; ctx.stroke();
    }

    function kotakTeks(baris, x, y, ukuran, warnaLatar) {
        ctx.font = 'bold ' + ukuran + 'px system-ui, sans-serif';
        const lebar = Math.max.apply(null, baris.map((b) => ctx.measureText(b).width)) + ukuran;
        const tinggi = baris.length * ukuran * 1.35 + ukuran * 0.5;
        ctx.fillStyle = warnaLatar || 'rgba(0,0,0,.68)';
        ctx.fillRect(x, y, lebar, tinggi);
        ctx.fillStyle = '#fff'; ctx.textBaseline = 'top';
        baris.forEach((b, i) => ctx.fillText(b, x + ukuran / 2, y + ukuran * 0.35 + i * ukuran * 1.35));
        return tinggi;
    }

    function gambar() {
        sesuaikan();
        const W = overlay.width, H = overlay.height;
        ctx.clearRect(0, 0, W, H);
        const h = S.terakhir;
        const fs = Math.max(13, W / 34);

        if (!h || !h.terdeteksi) {
            let lh = H * 0.9, lw = lh * 0.7071;
            if (lw > W * 0.95) { lw = W * 0.95; lh = lw / 0.7071; }
            ctx.setLineDash([14, 10]); ctx.strokeStyle = 'rgba(255,255,255,.85)'; ctx.lineWidth = 3;
            ctx.strokeRect((W - lw) / 2, (H - lh) / 2, lw, lh); ctx.setLineDash([]);
            kotakTeks(['Letakkan lembar jawaban di dalam bingkai'], (W - lw) / 2 + 8, (H - lh) / 2 + 8, fs * 0.8);
        } else {
            const warna = S.terkunci ? '#16a34a' : (S.stabil >= 2 ? '#22c55e' : '#facc15');
            ctx.beginPath();
            h.sudut.forEach((p, i) => (i ? ctx.lineTo(p[0] * W, p[1] * H) : ctx.moveTo(p[0] * W, p[1] * H)));
            ctx.closePath();
            ctx.fillStyle = S.terkunci ? 'rgba(22,163,74,.14)' : 'rgba(250,204,21,.08)'; ctx.fill();
            ctx.strokeStyle = warna; ctx.lineWidth = 5; ctx.stroke();

            const r = h.jari * W * 1.3;
            for (let i = 0; i < h.status.length; i++) {
                const st = h.status[i], pil = h.pilih[i], kn = h.kunci[i], t = h.titik[i];
                if (st === 'b' && pil !== null) lingkaran(t[pil], r, '#16a34a', 3);
                else if (st === 's' && pil !== null) { lingkaran(t[pil], r, '#dc2626', 3); lingkaran(t[kn], r, '#2563eb', 3); }
                else if (st === 'k') lingkaran(t[kn], r, '#f59e0b', 2);
                else if (st === 'g') lingkaran(t[kn], r, '#2563eb', 2);
            }

            const sid = el('siswa').value;
            const nama = sid && CFG.siswa[sid] ? CFG.siswa[sid].nama : 'Pilih siswa';
            const tinggi = kotakTeks([
                'Nilai  ' + angka(h.nilai) + ' / ' + angka(h.nilai_maksimal),
                'Benar ' + h.benar + '  Salah ' + h.salah + '  Kosong ' + h.kosong + '  Ganda ' + h.ganda + (h.ragu ? '  Ragu ' + h.ragu : ''),
            ], 8, 8, fs);
            kotakTeks([nama], 8, 8 + tinggi + 6, fs * 0.8, 'rgba(37,99,235,.85)');
        }

        if (S.toast && Date.now() < S.toastSampai) {
            const ukuran = fs * 1.15;
            ctx.font = 'bold ' + ukuran + 'px system-ui, sans-serif';
            const lebar = ctx.measureText(S.toast.teks).width + ukuran * 1.4;
            ctx.fillStyle = S.toast.warna; ctx.fillRect((W - lebar) / 2, H * 0.42, lebar, ukuran * 2.2);
            ctx.fillStyle = '#fff'; ctx.textBaseline = 'middle'; ctx.fillText(S.toast.teks, (W - lebar) / 2 + ukuran * 0.7, H * 0.42 + ukuran * 1.1);
        }
    }

    function gambarLoop() {
        if (!S.jalan) return;
        gambar();
        requestAnimationFrame(gambarLoop);
    }

    // ------------------------------------------------------------------ event
    el('btnMulai').addEventListener('click', () => mulai());
    el('btnHenti').addEventListener('click', () => berhenti(false));
    el('btnSimpan').addEventListener('click', () => simpan());
    el('pilihKamera').addEventListener('change', (e) => mulai(e.target.value));
    el('siswa').addEventListener('change', () => { S.stabil = 0; });
    window.addEventListener('resize', sesuaikan);
    window.addEventListener('beforeunload', () => berhenti(true));

    // Pilih otomatis siswa pertama yang belum selesai
    (function () {
        const opsi = Array.from(el('siswa').options).find((o) => o.value && !SELESAI.has(Number(o.value)));
        if (opsi) el('siswa').value = opsi.value;
    })();
})();
</script>
@endpush
@endif
