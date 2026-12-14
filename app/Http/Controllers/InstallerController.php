<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\User;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Web Installer untuk Plesk/cPanel (tanpa SSH).
 * Diakses via route /installer — tidak perlu file install.php terpisah.
 */
class InstallerController extends Controller
{
    // Jika file ini ada, installer sudah selesai dan tidak bisa diakses lagi
    private function isInstalled(): bool
    {
        if (! file_exists(base_path('.env'))) {
            return false;
        }

        try {
            if (! Schema::hasTable('users')) {
                return false;
            }

            return User::where('role', 'superadmin')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $step = (int) $request->get('step', 1);

        if ($this->isInstalled() && $step !== 7) {
            return response()->view('installer.already-installed');
        }

        return response()->view('installer.index', [
            'step' => $step,
        ]);
    }

    // Step 2 — Simpan konfigurasi database ke .env
    public function storeDatabase(Request $request): RedirectResponse
    {
        $request->validate([
            'db_host' => ['required', 'string'],
            'db_port' => ['required', 'numeric'],
            'db_database' => ['required', 'string'],
            'db_username' => ['required', 'string'],
            'db_password' => ['nullable', 'string'],
            'app_url' => ['required', 'url'],
        ]);

        // Test koneksi
        try {
            $pdo = new \PDO(
                "mysql:host={$request->db_host};port={$request->db_port};dbname={$request->db_database};charset=utf8mb4",
                $request->db_username,
                $request->db_password ?? '',
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 5]
            );
        } catch (\PDOException $e) {
            return back()->withErrors(['db_host' => 'Koneksi database gagal: '.$e->getMessage()])->withInput();
        }

        // Update .env
        $this->updateEnv([
            'DB_HOST' => $request->db_host,
            'DB_PORT' => $request->db_port,
            'DB_DATABASE' => $request->db_database,
            'DB_USERNAME' => $request->db_username,
            'DB_PASSWORD' => $request->db_password ?? '',
            'APP_URL' => rtrim($request->app_url, '/'),
        ]);

        return redirect()->route('installer.index', ['step' => 3]);
    }

    // Step 3 — Jalankan migrate, seed, generate key
    public function runSetup(): RedirectResponse
    {
        try {
            // 1. Generate APP_KEY langsung ke .env via PHP murni
            $envPath = base_path('.env');
            $envContent = file_exists($envPath) ? file_get_contents($envPath) : '';
            $currentKey = '';
            if (preg_match('/^APP_KEY=(.+)$/m', $envContent, $m)) {
                $currentKey = trim($m[1], " \t\"'");
            }

            if (empty($currentKey) || $currentKey === 'SomeRandomString') {
                $newKey = 'base64:'.base64_encode(random_bytes(32));
                if (preg_match('/^APP_KEY=/m', $envContent)) {
                    $envContent = preg_replace('/^APP_KEY=.*/m', 'APP_KEY='.$newKey, $envContent);
                } else {
                    $envContent .= "\nAPP_KEY=".$newKey;
                }
                file_put_contents($envPath, $envContent);
                config(['app.key' => $newKey]);
            }

            // 2. Migrate
            Artisan::call('migrate', ['--force' => true]);

            // 3. Seed pengaturan
            Artisan::call('db:seed', ['--class' => 'PengaturanSeeder', '--force' => true]);

            // 4. Buat template surat
            Artisan::call('surat:buat-template', ['jenis' => 'semua']);

            // 5. Storage link
            if (! is_link(public_path('storage'))) {
                try {
                    Artisan::call('storage:link');
                } catch (\Throwable) {
                    @symlink(storage_path('app/public'), public_path('storage'));
                }
            }

            session(['setup_done' => true]);

            return redirect()->route('installer.index', ['step' => 4]);

        } catch (\Throwable $e) {
            // Simpan error ke session agar tampil di view
            return redirect()
                ->route('installer.index', ['step' => 3])
                ->withErrors(['setup' => $e->getMessage()]);
        }
    }

    // Step 4 — Simpan data prodi pertama
    public function storeProdi(Request $request): RedirectResponse
    {
        $request->validate([
            'nama_prodi' => ['required', 'string', 'max:255'],
            'kode_prodi' => ['required', 'string', 'max:50'],
            'nama_fakultas' => ['nullable', 'string', 'max:255'],
            'nama_universitas' => ['nullable', 'string', 'max:255'],
            'kota_prodi' => ['nullable', 'string', 'max:100'],
            'kode_institusi' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $prodi = Prodi::create([
                'nama_prodi' => $request->nama_prodi,
                'kode_prodi' => $request->kode_prodi,
                'nama_fakultas' => $request->nama_fakultas,
                'nama_universitas' => $request->nama_universitas,
                'kota_prodi' => $request->kota_prodi,
                'kode_institusi' => $request->kode_institusi,
                'is_aktif' => true,
            ]);

            // Seed pengaturan default dulu
            (new PengaturanSeeder)->run($prodi->id);

            // Update nilai pengaturan dari data yang diinput
            $map = [
                'nama_prodi' => $request->nama_prodi,
                'nama_fakultas' => $request->nama_fakultas ?? '',
                'nama_universitas' => $request->nama_universitas ?? '',
                'kota_prodi' => $request->kota_prodi ?? '',
                'kode_prodi' => $request->kode_prodi,
                'kode_institusi' => $request->kode_institusi ?? '',
            ];
            foreach ($map as $key => $value) {
                DB::table('pengaturan')
                    ->where('key', $key)
                    ->where('prodi_id', $prodi->id)
                    ->update(['value' => $value]);
            }

            session(['installer_prodi_id' => $prodi->id]);

            return redirect()->route('installer.index', ['step' => 5]);
        } catch (\Throwable $e) {
            return back()->withErrors(['nama_prodi' => 'Gagal membuat prodi: '.$e->getMessage()])->withInput();
        }
    }

    // Step 5 — Buat akun Superadmin
    public function storeSuperadmin(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $request->nama,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'superadmin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        session(['installer_superadmin_email' => $request->email]);

        return redirect()->route('installer.index', ['step' => 6]);
    }

    // Step 6 — Buat akun Admin & Kaprodi
    public function storeAkun(Request $request): RedirectResponse
    {
        // Ambil prodi_id dari database langsung — tidak pakai session
        // agar tidak error jika session expire
        $prodi = Prodi::latest()->first();
        $prodiId = $prodi?->id;

        if (! $prodiId) {
            return redirect()->route('installer.index', ['step' => 4])
                ->withErrors(['prodi' => 'Data prodi tidak ditemukan. Silakan ulangi Step 4.']);
        }

        $request->validate([
            'admin_nama' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'kaprodi_nama' => ['required', 'string', 'max:255'],
            'kaprodi_email' => ['required', 'email', 'unique:users,email', 'different:admin_email'],
            'kaprodi_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'admin_email.unique' => 'Email admin sudah digunakan. Gunakan email lain.',
            'kaprodi_email.unique' => 'Email kaprodi sudah digunakan. Gunakan email lain.',
            'kaprodi_email.different' => 'Email kaprodi tidak boleh sama dengan email admin.',
            'admin_password.confirmed' => 'Konfirmasi password admin tidak cocok.',
            'kaprodi_password.confirmed' => 'Konfirmasi password kaprodi tidak cocok.',
        ]);

        try {
            User::create([
                'name' => $request->admin_nama,
                'email' => $request->admin_email,
                'password' => Hash::make($request->admin_password),
                'role' => 'admin',
                'prodi_id' => $prodiId,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            User::create([
                'name' => $request->kaprodi_nama,
                'email' => $request->kaprodi_email,
                'password' => Hash::make($request->kaprodi_password),
                'role' => 'kaprodi',
                'prodi_id' => $prodiId,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        } catch (\Throwable $e) {
            return redirect()
                ->route('installer.index', ['step' => 6])
                ->withErrors(['admin_email' => 'Gagal membuat akun: '.$e->getMessage()])
                ->withInput();
        }

        session([
            'installer_admin_email' => $request->admin_email,
            'installer_kaprodi_email' => $request->kaprodi_email,
        ]);

        // Hapus semua session lama agar tidak ada konflik CSRF setelah install
        $sessionPath = storage_path('framework/sessions');
        if (is_dir($sessionPath)) {
            foreach (glob($sessionPath.'/*') as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }

        // Simpan marker file — jika gagal tulis (shared hosting permission), middleware
        // tetap bisa detect via DB query (ada superadmin). Tidak gunakan @ suppressor
        // agar error bisa di-log jika terjadi masalah permission.
        $lockPath = storage_path('app/installed.lock');
        $lockDir  = dirname($lockPath);
        if (is_writable($lockDir)) {
            file_put_contents($lockPath, now()->toISOString());
        }

        return redirect()->route('installer.index', ['step' => 7]);
    }

    // Helper — update nilai di .env
    private function updateEnv(array $data): void
    {
        $envPath = base_path('.env');

        if (! file_exists($envPath) && file_exists(base_path('cpanel-setup/.env.cpanel'))) {
            copy(base_path('cpanel-setup/.env.cpanel'), $envPath);
        }

        $content = file_exists($envPath) ? file_get_contents($envPath) : '';

        foreach ($data as $key => $value) {
            $escaped = preg_match('/[\s#"\'\\\\]/', $value) ? '"'.addslashes($value).'"' : $value;
            if (preg_match('/^'.preg_quote($key, '/').'=/m', $content)) {
                $content = preg_replace('/^'.preg_quote($key, '/').'=.*/m', $key.'='.$escaped, $content);
            } else {
                $content .= "\n".$key.'='.$escaped;
            }
        }

        file_put_contents($envPath, $content);
    }
}
