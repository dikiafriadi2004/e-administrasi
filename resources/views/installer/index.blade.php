<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Installer — Sistem Administrasi Digital</title>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0fdf4;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;padding:32px 16px}
.container{width:100%;max-width:680px}
.header{text-align:center;margin-bottom:32px}
.header h1{font-size:1.6rem;color:#15803d;font-weight:700}
.header p{color:#6b7280;font-size:.9rem;margin-top:6px}
/* Progress */
.progress{display:flex;align-items:center;justify-content:center;margin-bottom:32px}
.step-wrap{display:flex;flex-direction:column;align-items:center;gap:5px}
.step-circle{width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;border:2px solid #d1d5db;background:#fff;color:#9ca3af;position:relative;z-index:1}
.step-circle.active{background:#16a34a;border-color:#16a34a;color:#fff;box-shadow:0 0 0 4px #bbf7d0}
.step-circle.done{background:#22c55e;border-color:#22c55e;color:#fff}
.step-label{font-size:.68rem;color:#9ca3af;text-align:center;max-width:72px;line-height:1.3}
.step-label.active{color:#16a34a;font-weight:600}
.step-line{height:2px;width:36px;background:#d1d5db;margin-bottom:22px}
.step-line.done{background:#22c55e}
/* Card */
.card{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:36px;margin-bottom:24px}
.card h2{font-size:1.2rem;color:#1e293b;font-weight:700;margin-bottom:6px}
.card p.sub{color:#6b7280;font-size:.9rem;margin-bottom:28px;line-height:1.6}
/* Forms */
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:.85rem;font-weight:600;color:#374151;margin-bottom:6px}
.form-group input{width:100%;padding:11px 14px;border:1.5px solid #d1d5db;border-radius:10px;font-size:.95rem;outline:none;font-family:inherit;transition:border-color .2s}
.form-group input:focus{border-color:#16a34a;box-shadow:0 0 0 3px #dcfce7}
.form-group small{display:block;margin-top:5px;color:#9ca3af;font-size:.78rem}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.section-title{font-size:.95rem;font-weight:700;color:#2563eb;padding:10px 0 10px;border-bottom:1px solid #e5e7eb;margin-bottom:18px;margin-top:8px}
.section-title:first-child{margin-top:0}
/* Buttons */
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 28px;border-radius:10px;font-weight:600;font-size:.95rem;cursor:pointer;text-decoration:none;border:none;font-family:inherit;transition:all .2s}
.btn-green{background:#16a34a;color:#fff}
.btn-green:hover{background:#15803d}
.btn-outline{background:#fff;color:#374151;border:1.5px solid #d1d5db}
.btn-outline:hover{background:#f9fafb}
.btn-row{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
/* Checklist */
.checklist{list-style:none;display:flex;flex-direction:column;gap:8px;margin-bottom:24px}
.checklist li{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;font-size:.9rem}
.checklist li.ok{background:#f0fdf4;color:#15803d}
.checklist li.fail{background:#fef2f2;color:#dc2626}
.checklist li.warn{background:#fefce8;color:#a16207}
/* Alerts */
.alert{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:.9rem;line-height:1.5}
.alert-error{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.alert-info{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
/* Success */
.success-box{text-align:center;padding:16px 0}
.success-icon{font-size:4rem;margin-bottom:16px}
.info-table{width:100%;border-collapse:collapse;margin:16px 0;text-align:left}
.info-table td{padding:10px 14px;border-bottom:1px solid #f1f5f9;font-size:.9rem}
.info-table td:first-child{color:#6b7280;width:40%}
.info-table td:last-child{font-weight:600;color:#1e293b}
@media(max-width:520px){.two-col{grid-template-columns:1fr}.step-line{width:16px}}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🎓 Installer Aplikasi</h1>
        <p>Sistem Administrasi Digital Ilmu Komunikasi — USK</p>
    </div>

    {{-- Progress Bar --}}
    @php
        $steps = ['Requirement','Database','Setup','Prodi','Superadmin','Akun','Selesai'];
    @endphp
    <div class="progress">
        @foreach ($steps as $i => $label)
            @php $num = $i + 1; @endphp
            <div class="step-wrap">
                <div class="step-circle {{ $num < $step ? 'done' : ($num == $step ? 'active' : '') }}">
                    {{ $num < $step ? '✓' : $num }}
                </div>
                <div class="step-label {{ $num == $step ? 'active' : '' }}">{{ $label }}</div>
            </div>
            @if ($num < count($steps))
                <div class="step-line {{ $num < $step ? 'done' : '' }}"></div>
            @endif
        @endforeach
    </div>

    {{-- Error messages --}}
    @if ($errors->any())
        <div class="alert alert-error">
            @foreach ($errors->all() as $error)
                <div>⚠️ {{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- ═══ STEP 1: Requirements ═══ --}}
    @if ($step === 1)
    <div class="card">
        <h2>Step 1 — Cek Requirements</h2>
        <p class="sub">Memastikan server mendukung semua kebutuhan aplikasi.</p>
        @php
            $checks = [
                ['label' => 'PHP >= 8.2', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
                ['label' => 'Extension pdo_mysql', 'ok' => extension_loaded('pdo_mysql')],
                ['label' => 'Extension mbstring', 'ok' => extension_loaded('mbstring')],
                ['label' => 'Extension openssl', 'ok' => extension_loaded('openssl')],
                ['label' => 'Extension xml', 'ok' => extension_loaded('xml')],
                ['label' => 'Extension json', 'ok' => extension_loaded('json')],
                ['label' => 'Extension bcmath', 'ok' => extension_loaded('bcmath')],
                ['label' => 'Extension fileinfo', 'ok' => extension_loaded('fileinfo')],
                ['label' => 'storage/ writable', 'ok' => is_writable(storage_path())],
                ['label' => 'bootstrap/cache/ writable', 'ok' => is_writable(base_path('bootstrap/cache'))],
                ['label' => 'vendor/ tersedia', 'ok' => file_exists(base_path('vendor/autoload.php'))],
            ];
            $failures = collect($checks)->where('ok', false)->count();
        @endphp
        <ul class="checklist">
            @foreach ($checks as $check)
                <li class="{{ $check['ok'] ? 'ok' : 'fail' }}">
                    <span>{{ $check['ok'] ? '✓' : '✗' }}</span>
                    {{ $check['label'] }}
                    @if (isset($check['value']))
                        <span style="margin-left:auto;font-size:.8rem;opacity:.7">{{ $check['value'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($failures > 0)
            <div class="alert alert-error">⚠️ {{ $failures }} item belum terpenuhi. Hubungi support hosting.</div>
        @endif
        <div class="btn-row">
            <a href="{{ route('installer.index', ['step' => 2]) }}" class="btn btn-green">Lanjutkan →</a>
        </div>
    </div>

    {{-- ═══ STEP 2: Database ═══ --}}
    @elseif ($step === 2)
    <div class="card">
        <h2>Step 2 — Konfigurasi Database</h2>
        <p class="sub">Masukkan detail koneksi MySQL dari panel hosting Anda.</p>
        <form method="POST" action="{{ route('installer.database') }}">
            @csrf
            <div class="two-col">
                <div class="form-group">
                    <label>DB Host</label>
                    <input type="text" name="db_host" value="{{ old('db_host', 'localhost') }}" required>
                </div>
                <div class="form-group">
                    <label>DB Port</label>
                    <input type="text" name="db_port" value="{{ old('db_port', '3306') }}">
                </div>
            </div>
            <div class="form-group">
                <label>Nama Database</label>
                <input type="text" name="db_database" value="{{ old('db_database') }}" required placeholder="username_eadmin">
                <small>Format Plesk/cPanel: username_namadb</small>
            </div>
            <div class="two-col">
                <div class="form-group">
                    <label>Username Database</label>
                    <input type="text" name="db_username" value="{{ old('db_username') }}" required>
                </div>
                <div class="form-group">
                    <label>Password Database</label>
                    <input type="password" name="db_password" placeholder="••••••••">
                </div>
            </div>
            <div class="form-group">
                <label>URL Aplikasi</label>
                <input type="url" name="app_url" value="{{ old('app_url', request()->getSchemeAndHttpHost()) }}" required>
                <small>Contoh: https://akademik.namadomain.com</small>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-green">Test & Lanjutkan →</button>
                <a href="{{ route('installer.index', ['step' => 1]) }}" class="btn btn-outline">← Kembali</a>
            </div>
        </form>
    </div>

    {{-- ═══ STEP 3: Setup ═══ --}}
    @elseif ($step === 3)
    <div class="card">
        <h2>Step 3 — Setup Aplikasi</h2>
        <p class="sub">Generate key, jalankan migrasi database, dan buat template surat.</p>
        @if ($errors->has('setup'))
            <div class="alert alert-error">⚠️ {{ $errors->first('setup') }}</div>
        @endif
        <div class="alert alert-info">ℹ️ Proses ini akan membuat semua tabel database dan template surat bawaan. Klik tombol di bawah untuk memulai.</div>
        <ul style="margin:0 0 20px 20px;color:#374151;font-size:.9rem;line-height:2.2">
            <li>Generate APP_KEY</li>
            <li>Migrasi database (buat semua tabel)</li>
            <li>Seed pengaturan awal</li>
            <li>Buat template surat</li>
            <li>Setup storage link</li>
        </ul>
        <form method="POST" action="{{ route('installer.setup') }}">
            @csrf
            <div class="btn-row">
                <button type="submit" class="btn btn-green">▶ Jalankan Setup</button>
                <a href="{{ route('installer.index', ['step' => 2]) }}" class="btn btn-outline">← Kembali</a>
            </div>
        </form>
    </div>

    {{-- ═══ STEP 4: Prodi ═══ --}}
    @elseif ($step === 4)
    <div class="card">
        <h2>Step 4 — Data Prodi Pertama</h2>
        <p class="sub">Masukkan informasi Program Studi yang akan menggunakan aplikasi ini.</p>
        <form method="POST" action="{{ route('installer.prodi') }}">
            @csrf
            <div class="two-col">
                <div class="form-group">
                    <label>Nama Program Studi *</label>
                    <input type="text" name="nama_prodi" value="{{ old('nama_prodi') }}" required placeholder="Ilmu Komunikasi">
                </div>
                <div class="form-group">
                    <label>Kode Prodi *</label>
                    <input type="text" name="kode_prodi" value="{{ old('kode_prodi') }}" required placeholder="PK.01.06">
                </div>
            </div>
            <div class="form-group">
                <label>Nama Fakultas</label>
                <input type="text" name="nama_fakultas" value="{{ old('nama_fakultas') }}" placeholder="Fakultas Ilmu Sosial dan Ilmu Politik">
            </div>
            <div class="form-group">
                <label>Nama Universitas</label>
                <input type="text" name="nama_universitas" value="{{ old('nama_universitas') }}" placeholder="Universitas Syiah Kuala">
            </div>
            <div class="two-col">
                <div class="form-group">
                    <label>Kota</label>
                    <input type="text" name="kota_prodi" value="{{ old('kota_prodi') }}" placeholder="Banda Aceh">
                </div>
                <div class="form-group">
                    <label>Kode Institusi</label>
                    <input type="text" name="kode_institusi" value="{{ old('kode_institusi') }}" placeholder="UN11.F9">
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-green">Lanjutkan →</button>
                <a href="{{ route('installer.index', ['step' => 3]) }}" class="btn btn-outline">← Kembali</a>
            </div>
        </form>
    </div>

    {{-- ═══ STEP 5: Superadmin ═══ --}}
    @elseif ($step === 5)
    <div class="card">
        <h2>Step 5 — Buat Akun Superadmin</h2>
        <p class="sub">Superadmin adalah developer yang mengelola semua prodi. Gunakan email yang mudah diingat.</p>
        <form method="POST" action="{{ route('installer.superadmin') }}">
            @csrf
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Developer Admin">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="superadmin@domain.com">
            </div>
            <div class="two-col">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required placeholder="Min. 8 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password *</label>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi password">
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-green">Lanjutkan →</button>
                <a href="{{ route('installer.index', ['step' => 4]) }}" class="btn btn-outline">← Kembali</a>
            </div>
        </form>
    </div>

    {{-- ═══ STEP 6: Admin & Kaprodi ═══ --}}
    @elseif ($step === 6)
    <div class="card">
        <h2>Step 6 — Buat Akun Admin & Kaprodi</h2>
        <p class="sub">Akun ini akan di-assign ke prodi yang sudah dibuat di Step 4.</p>
        @if ($errors->has('admin_email') || $errors->has('kaprodi_email'))
            <div class="alert alert-error">
                @foreach ($errors->all() as $error)
                    <div>⚠️ {{ $error }}</div>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('installer.akun') }}">
            @csrf
            <div class="section-title">👤 Akun Administrator</div>
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="admin_nama" value="{{ old('admin_nama') }}" required placeholder="Administrator">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="admin@domain.com">
            </div>
            <div class="two-col">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="admin_password" required placeholder="Min. 8 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi *</label>
                    <input type="password" name="admin_password_confirmation" required>
                </div>
            </div>

            <div class="section-title">🎓 Akun Kepala Program Studi</div>
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="kaprodi_nama" value="{{ old('kaprodi_nama') }}" required placeholder="Dr. Nama Kaprodi, M.A">
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="kaprodi_email" value="{{ old('kaprodi_email') }}" required placeholder="kaprodi@domain.com">
            </div>
            <div class="two-col">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="kaprodi_password" required placeholder="Min. 8 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi *</label>
                    <input type="password" name="kaprodi_password_confirmation" required>
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-green">Selesaikan Instalasi →</button>
                <a href="{{ route('installer.index', ['step' => 5]) }}" class="btn btn-outline">← Kembali</a>
            </div>
        </form>
    </div>

    {{-- ═══ STEP 7: Selesai ═══ --}}
    @elseif ($step === 7)
    <div class="card">
        <div class="success-box">
            <div class="success-icon">🎉</div>
            <h2 style="color:#15803d;font-size:1.4rem;margin-bottom:8px">Instalasi Selesai!</h2>
            <p style="color:#6b7280;margin-bottom:24px">Sistem Administrasi Digital siap digunakan.</p>
        </div>
        <table class="info-table">
            <tr><td>Superadmin</td><td>{{ session('installer_superadmin_email') }}</td></tr>
            <tr><td>Admin</td><td>{{ session('installer_admin_email') }}</td></tr>
            <tr><td>Kaprodi</td><td>{{ session('installer_kaprodi_email') }}</td></tr>
        </table>
        <div class="alert alert-info" style="margin-top:16px">
            📋 <strong>Langkah selanjutnya:</strong><br>
            Login sebagai Admin → buka menu <strong>Pengaturan</strong> → lengkapi data prodi (NIP, alamat, telepon, dll)
        </div>
        <div class="btn-row" style="justify-content:center;margin-top:24px">
            <a href="{{ url('/login') }}" class="btn btn-green" style="font-size:1rem;padding:14px 36px">
                → Login Sekarang
            </a>
        </div>
    </div>
    @endif

</div>
</body>
</html>
