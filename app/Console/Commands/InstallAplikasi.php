<?php

namespace App\Console\Commands;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class InstallAplikasi extends Command
{
    protected $signature = 'aplikasi:install
                            {--superadmin-nama= : Nama lengkap superadmin}
                            {--superadmin-email= : Email superadmin}
                            {--superadmin-password= : Password superadmin}
                            {--prodi-nama= : Nama program studi pertama}
                            {--prodi-kode= : Kode program studi (unik)}
                            {--admin-nama= : Nama lengkap admin}
                            {--admin-email= : Email admin}
                            {--admin-password= : Password admin}
                            {--kaprodi-nama= : Nama lengkap kaprodi}
                            {--kaprodi-email= : Email kaprodi}
                            {--kaprodi-password= : Password kaprodi}
                            {--force : Skip konfirmasi jika sudah pernah install}';

    protected $description = 'Instalasi awal aplikasi — buat superadmin, prodi pertama, admin dan kaprodi';

    public function handle(): int
    {
        // ── Banner ────────────────────────────────────────────────────────────
        $this->line('');
        $this->line('╔══════════════════════════════════════════════════════════════╗');
        $this->line('║   SISTEM ADMINISTRASI DIGITAL                               ║');
        $this->line('║   Installer — Instalasi Pertama                             ║');
        $this->line('╚══════════════════════════════════════════════════════════════╝');
        $this->line('');

        // ── Step 1: Cek sudah install ─────────────────────────────────────────
        if (Schema::hasTable('users') && User::exists() && ! $this->option('force')) {
            $this->warn('Aplikasi sepertinya sudah pernah diinstall.');
            if (! $this->confirm('Lanjutkan instalasi ulang? Data akun lama tidak akan dihapus.')) {
                return 0;
            }
            $this->line('');
        }

        // ── Step 2: Migrasi database ──────────────────────────────────────────
        $this->info('[1/7] Menjalankan migrasi database...');
        $this->call('migrate', ['--force' => true]);
        $this->info('✓ Migrasi berhasil');
        $this->line('');

        // ── Step 3: Seed pengaturan ───────────────────────────────────────────
        $this->info('[2/7] Mengisi pengaturan awal...');
        $this->call('db:seed', ['--class' => 'PengaturanSeeder', '--force' => true]);
        $this->info('✓ Pengaturan awal berhasil dibuat');
        $this->line('');

        // ── Step 4: Generate template surat ──────────────────────────────────
        $this->info('[3/7] Membuat template surat...');
        $this->call('surat:buat-template', ['jenis' => 'semua']);
        $this->info('✓ Template surat berhasil dibuat');
        $this->line('');

        // ── Step 5: Buat akun Superadmin ─────────────────────────────────────
        $this->info('[4/7] Buat Akun Superadmin (Developer)');
        $emailSuperadmin = $this->buatAkun('superadmin');
        $this->info('✓ Akun Superadmin berhasil dibuat');
        $this->line('');

        // ── Step 6: Buat Program Studi Pertama ───────────────────────────────
        $this->info('[5/7] Buat Program Studi Pertama');
        $prodi = $this->buatProdi();
        $this->info("✓ Program studi [{$prodi->nama_prodi}] berhasil dibuat");
        $this->line('');

        // ── Step 7: Buat akun Admin ───────────────────────────────────────────
        $this->info('[6/7] Buat Akun Administrator');
        $emailAdmin = $this->buatAkunProdi('admin', $prodi, $emailSuperadmin);
        $this->info('✓ Akun Admin berhasil dibuat');
        $this->line('');

        // ── Step 8: Buat akun Kaprodi ─────────────────────────────────────────
        $this->info('[7/7] Buat Akun Kepala Program Studi');
        $emailKaprodi = $this->buatAkunProdi('kaprodi', $prodi, $emailAdmin);
        $this->info('✓ Akun Kaprodi berhasil dibuat');
        $this->line('');

        // ── Selesai ───────────────────────────────────────────────────────────
        $this->line('════════════════════════════════════════════════════════════');
        $this->info('✓ Instalasi selesai!');
        $this->line('');
        $this->line("  Superadmin : {$emailSuperadmin}");
        $this->line("  Prodi      : {$prodi->nama_prodi} [{$prodi->kode_prodi}]");
        $this->line("  Admin      : {$emailAdmin}");
        $this->line("  Kaprodi    : {$emailKaprodi}");
        $this->line('');
        $this->line('  Langkah selanjutnya:');
        $this->line('  1. Login sebagai Superadmin untuk mengelola prodi');
        $this->line('  2. Login sebagai Admin dan isi Pengaturan Sistem');
        $this->line('     (nama prodi, nama kaprodi, kode institusi, dll)');
        $this->line('  3. Mahasiswa dan Dosen dapat diimport via menu Master Data');
        $this->line('════════════════════════════════════════════════════════════');
        $this->line('');

        return self::SUCCESS;
    }

    /**
     * Buat akun superadmin tanpa prodi.
     */
    private function buatAkun(string $role): string
    {
        $namaOpt     = $this->option("{$role}-nama");
        $emailOpt    = $this->option("{$role}-email");
        $passwordOpt = $this->option("{$role}-password");

        if ($namaOpt && $emailOpt && $passwordOpt) {
            $this->validasiEmail($emailOpt, null);
            $this->validasiPassword($passwordOpt);

            User::create([
                'name'      => $namaOpt,
                'email'     => $emailOpt,
                'password'  => Hash::make($passwordOpt),
                'role'      => $role,
                'is_active' => true,
            ]);

            return $emailOpt;
        }

        $label = 'superadmin';

        while (true) {
            $nama  = $namaOpt  ?? $this->ask("Nama lengkap {$label}");
            $email = $emailOpt ?? $this->ask("Email {$label}");

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('✗ Format email tidak valid.');
                $namaOpt = null;
                $emailOpt = null;

                continue;
            }

            if (User::where('email', $email)->exists()) {
                $this->error('✗ Email sudah terdaftar.');
                $emailOpt = null;

                continue;
            }

            $password    = $passwordOpt ?? $this->secret('Password (min. 8 karakter)');
            $konfirmasi  = $passwordOpt ?? $this->secret('Konfirmasi password');

            if (strlen($password) < 8) {
                $this->error('✗ Password minimal 8 karakter.');
                $passwordOpt = null;

                continue;
            }

            if ($password !== $konfirmasi) {
                $this->error('✗ Password dan konfirmasi tidak cocok.');
                $passwordOpt = null;

                continue;
            }

            User::create([
                'name'      => $nama,
                'email'     => $email,
                'password'  => Hash::make($password),
                'role'      => $role,
                'is_active' => true,
            ]);

            return $email;
        }
    }

    /**
     * Buat program studi pertama.
     */
    private function buatProdi(): Prodi
    {
        $namaOpt = $this->option('prodi-nama');
        $kodeOpt = $this->option('prodi-kode');

        while (true) {
            $nama = $namaOpt ?? $this->ask('Nama program studi (contoh: Ilmu Komunikasi)');
            $kode = $kodeOpt ?? $this->ask('Kode prodi unik (contoh: ILKOM)');

            if (empty($nama) || empty($kode)) {
                $this->error('✗ Nama dan kode prodi tidak boleh kosong.');
                $namaOpt = null;
                $kodeOpt = null;

                continue;
            }

            if (Prodi::where('kode_prodi', strtoupper($kode))->exists()) {
                $this->error("✗ Kode prodi sudah digunakan: {$kode}");
                $kodeOpt = null;

                continue;
            }

            return Prodi::create([
                'nama_prodi' => $nama,
                'kode_prodi' => strtoupper($kode),
                'is_aktif'   => true,
            ]);
        }
    }

    /**
     * Buat akun admin/kaprodi dan kaitkan ke prodi.
     */
    private function buatAkunProdi(string $role, Prodi $prodi, ?string $emailLain = null): string
    {
        $namaOpt     = $this->option("{$role}-nama");
        $emailOpt    = $this->option("{$role}-email");
        $passwordOpt = $this->option("{$role}-password");

        if ($namaOpt && $emailOpt && $passwordOpt) {
            $this->validasiEmail($emailOpt, $emailLain);
            $this->validasiPassword($passwordOpt);

            User::create([
                'name'      => $namaOpt,
                'email'     => $emailOpt,
                'password'  => Hash::make($passwordOpt),
                'role'      => $role,
                'prodi_id'  => $prodi->id,
                'is_active' => true,
            ]);

            return $emailOpt;
        }

        $label = $role === 'admin' ? 'admin' : 'kaprodi';

        while (true) {
            $nama  = $namaOpt  ?? $this->ask("Nama lengkap {$label}");
            $email = $emailOpt ?? $this->ask("Email {$label}");

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('✗ Format email tidak valid.');
                $namaOpt  = null;
                $emailOpt = null;

                continue;
            }

            if ($emailLain !== null && $email === $emailLain) {
                $this->error('✗ Email tidak boleh sama dengan email sebelumnya.');
                $emailOpt = null;

                continue;
            }

            if (User::where('email', $email)->exists()) {
                $this->error('✗ Email sudah terdaftar.');
                $emailOpt = null;

                continue;
            }

            $password   = $passwordOpt ?? $this->secret('Password (min. 8 karakter)');
            $konfirmasi = $passwordOpt ?? $this->secret('Konfirmasi password');

            if (strlen($password) < 8) {
                $this->error('✗ Password minimal 8 karakter.');
                $passwordOpt = null;

                continue;
            }

            if ($password !== $konfirmasi) {
                $this->error('✗ Password dan konfirmasi tidak cocok.');
                $passwordOpt = null;

                continue;
            }

            User::create([
                'name'      => $nama,
                'email'     => $email,
                'password'  => Hash::make($password),
                'role'      => $role,
                'prodi_id'  => $prodi->id,
                'is_active' => true,
            ]);

            return $email;
        }
    }

    private function validasiEmail(string $email, ?string $emailLain): void
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("✗ Format email tidak valid: {$email}");
            exit(1);
        }

        if ($emailLain !== null && $email === $emailLain) {
            $this->error('✗ Email tidak boleh sama dengan email sebelumnya.');
            exit(1);
        }

        if (User::where('email', $email)->exists()) {
            $this->error("✗ Email sudah terdaftar: {$email}");
            exit(1);
        }
    }

    private function validasiPassword(string $password): void
    {
        if (strlen($password) < 8) {
            $this->error('✗ Password minimal 8 karakter.');
            exit(1);
        }
    }
}
