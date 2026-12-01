<?php
/**
 * Web Installer — Sistem Administrasi Digital
 * Upload file ini ke: public/install.php
 * Akses via browser: https://yourdomain.com/install.php
 *
 * Flow 7 step (Multi-Prodi v2):
 *  1. Requirement check
 *  2. Database config
 *  3. Setup (migrate, seed, key)
 *  4. Data Prodi Pertama
 *  5. Akun Superadmin
 *  6. Akun Admin & Kaprodi
 *  7. Selesai
 */

define('BASE_PATH', defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__));
define('ENV_PATH', defined('ENV_PATH') ? ENV_PATH : BASE_PATH . '/.env');
define('CPANEL_ENV_PATH', defined('CPANEL_ENV_PATH') ? CPANEL_ENV_PATH : BASE_PATH . '/cpanel-setup/.env.cpanel');

// ─── Cek vendor/ sebelum apapun ──────────────────────────────────────────────
if (!file_exists(BASE_PATH . '/vendor/autoload.php')) {
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8">
    <title>Installer Error</title>
    <style>
        body { font-family: sans-serif; background: #f8f9fa; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: white; border-radius: 12px; padding: 40px; max-width: 560px; box-shadow: 0 4px 24px rgba(0,0,0,.08); text-align: center; }
        h2 { color: #dc2626; margin-bottom: 12px; }
        p { color: #555; line-height: 1.6; }
        code { background: #fef2f2; color: #dc2626; padding: 2px 6px; border-radius: 4px; font-size: 0.9em; }
        .steps { text-align: left; background: #f9fafb; border-radius: 8px; padding: 16px 20px; margin-top: 20px; }
        .steps li { margin-bottom: 8px; color: #374151; }
    </style>
    </head><body>
    <div class="box">
        <h2>⚠️ Folder vendor/ Tidak Ditemukan</h2>
        <p>File ZIP yang diupload tidak menyertakan folder <code>vendor/</code> yang diperlukan untuk menjalankan aplikasi.</p>
        <div class="steps">
            <strong>Cara memperbaiki:</strong>
            <ol class="steps">
                <li>Minta tim developer untuk membuat ulang file ZIP <strong>dengan menyertakan folder <code>vendor/</code></strong></li>
                <li>Extract ulang dan upload kembali ke hosting</li>
                <li>Akses kembali halaman installer ini</li>
            </ol>
        </div>
    </div>
    </body></html>';
    exit;
}

// ─── Session ──────────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Helper Functions ────────────────────────────────────────────────────────

function readEnv(string $path): array {
    if (!file_exists($path)) return [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $data = [];
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $data[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
    return $data;
}

function writeEnv(string $path, array $data): bool {
    $lines = [];
    foreach ($data as $key => $value) {
        if (preg_match('/[\s#"\'\\\\]/', $value)) {
            $value = '"' . addslashes($value) . '"';
        }
        $lines[] = $key . '=' . $value;
    }
    return file_put_contents($path, implode("\n", $lines) . "\n") !== false;
}

function getEnvValue(string $content, string $key): string {
    if (preg_match('/^' . preg_quote($key, '/') . '=(.*)$/m', $content, $matches)) {
        return trim($matches[1], " \t\"'");
    }
    return '';
}

function setEnvValue(string $content, string $key, string $value): string {
    $escaped = addslashes($value);
    $writeVal = (preg_match('/[\s#"\'\\\\]/', $value)) ? '"' . $escaped . '"' : $value;
    if (preg_match('/^' . preg_quote($key, '/') . '=/m', $content)) {
        return preg_replace('/^' . preg_quote($key, '/') . '=.*/m', $key . '=' . $writeVal, $content);
    }
    return $content . "\n" . $key . '=' . $writeVal;
}

function testDbConnection(string $host, string $port, string $db, string $user, string $pass): array {
    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        return ['ok' => true, 'pdo' => $pdo];
    } catch (PDOException $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function getDbPdo(): ?PDO {
    $env = readEnv(ENV_PATH);
    try {
        $dsn = "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_DATABASE']};charset=utf8mb4";
        return new PDO($dsn, $env['DB_USERNAME'], $env['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    } catch (Throwable $e) {
        return null;
    }
}

function runArtisan(string $command): array {
    $php = PHP_BINARY ?: 'php';
    $artisan = BASE_PATH . '/artisan';
    $fullCmd = escapeshellarg($php) . ' ' . escapeshellarg($artisan) . ' ' . $command . ' 2>&1';

    if (function_exists('exec')) {
        exec($fullCmd, $output, $code);
        return ['ok' => $code === 0, 'output' => implode("\n", $output), 'method' => 'exec'];
    }

    if (function_exists('shell_exec')) {
        $output = shell_exec($fullCmd);
        return ['ok' => true, 'output' => $output ?? '', 'method' => 'shell_exec'];
    }

    $envContent = file_exists(ENV_PATH) ? file_get_contents(ENV_PATH) : '';
    $appKey = '';
    if (preg_match('/^APP_KEY=(.+)$/m', $envContent, $m)) {
        $appKey = trim($m[1], " \t\"'");
    }
    if (empty($appKey) || $appKey === 'SomeRandomString') {
        return ['ok' => false, 'output' => 'exec/shell_exec tidak tersedia dan APP_KEY belum ada.', 'method' => 'none'];
    }

    try {
        if (!defined('LARAVEL_BOOTED')) {
            require_once BASE_PATH . '/vendor/autoload.php';
            define('LARAVEL_BOOTED', true);
        }
        $app = require BASE_PATH . '/bootstrap/app.php';
        $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
        $parts = explode(' ', $command, 2);
        $artisanCmd = $parts[0];
        $args = ['--force' => true];
        $exitCode = $kernel->call($artisanCmd, $args);
        return ['ok' => $exitCode === 0, 'output' => 'Ran via Laravel kernel', 'method' => 'kernel'];
    } catch (Throwable $e) {
        return ['ok' => false, 'output' => $e->getMessage(), 'method' => 'kernel'];
    }
}

function isAlreadyInstalled(): bool {
    if (!file_exists(ENV_PATH)) return false;
    $env = readEnv(ENV_PATH);
    if (empty($env['APP_KEY'])) return false;
    try {
        $pdo = new PDO(
            "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_DATABASE']};charset=utf8mb4",
            $env['DB_USERNAME'],
            $env['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        return $count > 0;
    } catch (Throwable $e) {
        return false;
    }
}

// ─── Step handling ────────────────────────────────────────────────────────────

$step = (int) ($_GET['step'] ?? $_POST['step'] ?? 1);
$error = $_SESSION['installer_error'] ?? '';
$success = $_SESSION['installer_success'] ?? '';
unset($_SESSION['installer_error'], $_SESSION['installer_success']);

// Handle unlink action (step 7 final)
if (isset($_POST['action']) && $_POST['action'] === 'delete_installer') {
    $appUrl = '';
    if (file_exists(ENV_PATH)) {
        $env = readEnv(ENV_PATH);
        $appUrl = rtrim($env['APP_URL'] ?? '', '/');
    }
    if (@unlink(__FILE__)) {
        header('Location: ' . $appUrl . '/login');
        exit;
    } else {
        $_SESSION['installer_error'] = 'Gagal menghapus file install.php secara otomatis. Hapus manual via File Manager cPanel.';
        header('Location: ?step=7');
        exit;
    }
}

// ── Step 2 POST — save DB config ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $host   = trim($_POST['db_host'] ?? 'localhost');
    $port   = trim($_POST['db_port'] ?? '3306');
    $dbname = trim($_POST['db_database'] ?? '');
    $user   = trim($_POST['db_username'] ?? '');
    $pass   = $_POST['db_password'] ?? '';
    $appUrl = rtrim(trim($_POST['app_url'] ?? ''), '/');

    if (!$dbname || !$user) {
        $_SESSION['installer_error'] = 'Nama database dan username wajib diisi.';
        header('Location: ?step=2');
        exit;
    }

    $conn = testDbConnection($host, $port, $dbname, $user, $pass);
    if (!$conn['ok']) {
        $_SESSION['installer_error'] = 'Koneksi database gagal: ' . htmlspecialchars($conn['error']);
        header('Location: ?step=2');
        exit;
    }

    if (file_exists(ENV_PATH)) {
        $content = file_get_contents(ENV_PATH);
    } elseif (file_exists(CPANEL_ENV_PATH)) {
        $content = file_get_contents(CPANEL_ENV_PATH);
    } else {
        $content = "APP_NAME=\"Sistem Administrasi Digital\"\nAPP_ENV=production\nAPP_KEY=\nAPP_DEBUG=false\nAPP_URL=\nLOG_CHANNEL=daily\nLOG_LEVEL=warning\nDB_CONNECTION=mysql\nDB_HOST=localhost\nDB_PORT=3306\nDB_DATABASE=\nDB_USERNAME=\nDB_PASSWORD=\nSESSION_DRIVER=database\nSESSION_LIFETIME=120\nSESSION_ENCRYPT=false\nSESSION_SECURE_COOKIE=true\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nFILESYSTEM_DISK=local\nMAIL_MAILER=smtp\nMAIL_PORT=587\nMAIL_ENCRYPTION=tls\nBROADCAST_CONNECTION=log\n";
    }

    $content = setEnvValue($content, 'DB_HOST', $host);
    $content = setEnvValue($content, 'DB_PORT', $port);
    $content = setEnvValue($content, 'DB_DATABASE', $dbname);
    $content = setEnvValue($content, 'DB_USERNAME', $user);
    $content = setEnvValue($content, 'DB_PASSWORD', $pass);
    if ($appUrl) {
        $content = setEnvValue($content, 'APP_URL', $appUrl);
    }
    file_put_contents(ENV_PATH, $content);

    $_SESSION['db_host']     = $host;
    $_SESSION['db_port']     = $port;
    $_SESSION['db_database'] = $dbname;
    $_SESSION['db_username'] = $user;
    $_SESSION['db_password'] = $pass;
    $_SESSION['app_url']     = $appUrl;

    header('Location: ?step=3');
    exit;
}

// ── Step 3 POST — run artisan commands ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    $logs = [];

    // a) Generate APP_KEY
    $keyResult = runArtisan('key:generate --force');
    if (!$keyResult['ok']) {
        try {
            $key = 'base64:' . base64_encode(random_bytes(32));
            $content = file_get_contents(ENV_PATH);
            $content = setEnvValue($content, 'APP_KEY', $key);
            file_put_contents(ENV_PATH, $content);
            $logs[] = ['label' => 'Generate APP_KEY', 'ok' => true, 'output' => 'Key generated manually: ' . substr($key, 0, 20) . '...'];
        } catch (Throwable $e) {
            $logs[] = ['label' => 'Generate APP_KEY', 'ok' => false, 'output' => $e->getMessage()];
        }
    } else {
        $logs[] = ['label' => 'Generate APP_KEY', 'ok' => true, 'output' => $keyResult['output'] ?: 'Berhasil'];
    }

    // b) Migration
    $migrateResult = runArtisan('migrate --force');
    if (!$migrateResult['ok']) {
        try {
            require_once BASE_PATH . '/vendor/autoload.php';
            $app    = require BASE_PATH . '/bootstrap/app.php';
            $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            $exitCode = $kernel->call('migrate', ['--force' => true]);
            $logs[] = ['label' => 'Migrasi Database', 'ok' => $exitCode === 0, 'output' => 'Dijalankan via Laravel kernel'];
        } catch (Throwable $e) {
            $logs[] = ['label' => 'Migrasi Database', 'ok' => false, 'output' => $e->getMessage()];
        }
    } else {
        $logs[] = ['label' => 'Migrasi Database', 'ok' => true, 'output' => $migrateResult['output'] ?: 'Berhasil'];
    }

    // c) Seeder
    $seedResult = runArtisan('db:seed --class=PengaturanSeeder --force');
    if (!$seedResult['ok']) {
        try {
            if (!class_exists('Illuminate\Contracts\Console\Kernel')) {
                require_once BASE_PATH . '/vendor/autoload.php';
                $app    = require BASE_PATH . '/bootstrap/app.php';
                $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            }
            $exitCode = $kernel->call('db:seed', ['--class' => 'PengaturanSeeder', '--force' => true]);
            $logs[] = ['label' => 'Seeder PengaturanSeeder', 'ok' => $exitCode === 0, 'output' => 'Dijalankan via kernel'];
        } catch (Throwable $e) {
            $logs[] = ['label' => 'Seeder PengaturanSeeder', 'ok' => false, 'output' => $e->getMessage()];
        }
    } else {
        $logs[] = ['label' => 'Seeder PengaturanSeeder', 'ok' => true, 'output' => $seedResult['output'] ?: 'Berhasil'];
    }

    // d) Template surat
    $templateResult = runArtisan('surat:buat-template semua');
    if (!$templateResult['ok']) {
        try {
            if (!class_exists('Illuminate\Contracts\Console\Kernel')) {
                require_once BASE_PATH . '/vendor/autoload.php';
                $app    = require BASE_PATH . '/bootstrap/app.php';
                $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            }
            $exitCode = $kernel->call('surat:buat-template', ['jenis' => 'semua']);
            $logs[] = ['label' => 'Buat Template Surat', 'ok' => $exitCode === 0, 'output' => 'Dijalankan via kernel'];
        } catch (Throwable $e) {
            $logs[] = ['label' => 'Buat Template Surat', 'ok' => false, 'output' => $e->getMessage()];
        }
    } else {
        $logs[] = ['label' => 'Buat Template Surat', 'ok' => true, 'output' => $templateResult['output'] ?: 'Berhasil'];
    }

    // e) Storage link
    $storageLinkResult = runArtisan('storage:link');
    if (!$storageLinkResult['ok']) {
        $target = BASE_PATH . '/storage/app/public';
        $link   = BASE_PATH . '/public/storage';
        if (is_link($link)) {
            $logs[] = ['label' => 'Storage Link', 'ok' => true, 'output' => 'Symlink sudah ada'];
        } elseif (@symlink($target, $link)) {
            $logs[] = ['label' => 'Storage Link', 'ok' => true, 'output' => 'Symlink dibuat manual'];
        } else {
            $logs[] = ['label' => 'Storage Link', 'ok' => false, 'output' => 'Gagal membuat symlink. Buat manual atau hubungi support hosting.'];
        }
    } else {
        $logs[] = ['label' => 'Storage Link', 'ok' => true, 'output' => $storageLinkResult['output'] ?: 'Berhasil'];
    }

    $_SESSION['setup_logs'] = $logs;
    header('Location: ?step=3&done=1');
    exit;
}

// ── Step 4 POST — simpan data prodi pertama ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 4) {
    $namaProdi       = trim($_POST['nama_prodi'] ?? '');
    $kodeProdi       = strtoupper(trim($_POST['kode_prodi'] ?? ''));
    $namaFakultas    = trim($_POST['nama_fakultas'] ?? '');
    $namaUniversitas = trim($_POST['nama_universitas'] ?? '');
    $kotaProdi       = trim($_POST['kota_prodi'] ?? '');
    $kodeInstitusi   = trim($_POST['kode_institusi'] ?? '');

    $errs = [];
    if (!$namaProdi)  $errs[] = 'Nama program studi wajib diisi.';
    if (!$kodeProdi)  $errs[] = 'Kode program studi wajib diisi.';
    if (strlen($kodeProdi) > 20) $errs[] = 'Kode prodi maksimal 20 karakter.';

    if ($errs) {
        $_SESSION['installer_error'] = implode('<br>', $errs);
        header('Location: ?step=4');
        exit;
    }

    $pdo = getDbPdo();
    if (!$pdo) {
        $_SESSION['installer_error'] = 'Koneksi database gagal. Kembali ke Step 2 dan periksa konfigurasi.';
        header('Location: ?step=4');
        exit;
    }

    // Pastikan tabel prodis sudah ada
    try {
        $pdo->query("SELECT 1 FROM prodis LIMIT 1");
    } catch (PDOException $e) {
        $_SESSION['installer_error'] = 'Tabel prodis tidak ditemukan. Pastikan migrasi berhasil di Step 3.';
        header('Location: ?step=4');
        exit;
    }

    // Cek kode prodi unik
    $dup = $pdo->prepare("SELECT COUNT(*) FROM prodis WHERE kode_prodi = ?");
    $dup->execute([$kodeProdi]);
    if ($dup->fetchColumn() > 0) {
        $_SESSION['installer_error'] = 'Kode prodi sudah digunakan. Gunakan kode lain.';
        header('Location: ?step=4');
        exit;
    }

    try {
        $now  = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "INSERT INTO prodis (nama_prodi, kode_prodi, nama_fakultas, nama_universitas, kota_prodi, kode_institusi, is_aktif, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)"
        );
        $stmt->execute([$namaProdi, $kodeProdi, $namaFakultas ?: null, $namaUniversitas ?: null, $kotaProdi ?: null, $kodeInstitusi ?: null, $now, $now]);
        $prodiId = $pdo->lastInsertId();

        $_SESSION['prodi_id']             = $prodiId;
        $_SESSION['created_prodi_nama']   = $namaProdi;
        $_SESSION['created_prodi_kode']   = $kodeProdi;

        header('Location: ?step=5');
        exit;
    } catch (PDOException $e) {
        $_SESSION['installer_error'] = 'Gagal menyimpan data prodi: ' . htmlspecialchars($e->getMessage());
        header('Location: ?step=4');
        exit;
    }
}

// ── Step 5 POST — buat akun superadmin ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 5) {
    $superName  = trim($_POST['superadmin_name'] ?? '');
    $superEmail = trim($_POST['superadmin_email'] ?? '');
    $superPass  = $_POST['superadmin_password'] ?? '';
    $superPass2 = $_POST['superadmin_password_confirm'] ?? '';

    $errs = [];
    if (!$superName || !$superEmail || !$superPass) $errs[] = 'Semua field akun Superadmin wajib diisi.';
    if (!filter_var($superEmail, FILTER_VALIDATE_EMAIL))  $errs[] = 'Format email Superadmin tidak valid.';
    if (strlen($superPass) < 8)   $errs[] = 'Password minimal 8 karakter.';
    if ($superPass !== $superPass2) $errs[] = 'Password dan konfirmasi tidak cocok.';

    if ($errs) {
        $_SESSION['installer_error'] = implode('<br>', $errs);
        header('Location: ?step=5');
        exit;
    }

    $pdo = getDbPdo();
    if (!$pdo) {
        $_SESSION['installer_error'] = 'Koneksi database gagal.';
        header('Location: ?step=5');
        exit;
    }

    // Cek tabel users
    try {
        $pdo->query("SELECT 1 FROM users LIMIT 1");
    } catch (PDOException $e) {
        $_SESSION['installer_error'] = 'Tabel users tidak ditemukan. Pastikan migrasi berhasil di Step 3.';
        header('Location: ?step=5');
        exit;
    }

    // Cek email unik
    $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $dup->execute([$superEmail]);
    if ($dup->fetchColumn() > 0) {
        $_SESSION['installer_error'] = 'Email sudah terdaftar, gunakan email lain.';
        header('Location: ?step=5');
        exit;
    }

    try {
        $now  = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password, role, prodi_id, is_active, email_verified_at, created_at, updated_at)
             VALUES (?, ?, ?, 'superadmin', NULL, 1, ?, ?, ?)"
        );
        $stmt->execute([$superName, $superEmail, password_hash($superPass, PASSWORD_BCRYPT), $now, $now, $now]);

        $_SESSION['created_superadmin_email'] = $superEmail;

        header('Location: ?step=6');
        exit;
    } catch (PDOException $e) {
        $_SESSION['installer_error'] = 'Gagal membuat akun Superadmin: ' . htmlspecialchars($e->getMessage());
        header('Location: ?step=5');
        exit;
    }
}

// ── Step 6 POST — buat akun admin & kaprodi ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 6) {
    $adminName  = trim($_POST['admin_name'] ?? '');
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminPass  = $_POST['admin_password'] ?? '';
    $adminPass2 = $_POST['admin_password_confirm'] ?? '';

    $kaprodiName  = trim($_POST['kaprodi_name'] ?? '');
    $kaprodiEmail = trim($_POST['kaprodi_email'] ?? '');
    $kaprodiPass  = $_POST['kaprodi_password'] ?? '';
    $kaprodiPass2 = $_POST['kaprodi_password_confirm'] ?? '';

    $superEmail = $_SESSION['created_superadmin_email'] ?? '';

    $errs = [];
    if (!$adminName || !$adminEmail || !$adminPass)       $errs[] = 'Semua field akun Admin wajib diisi.';
    if ($adminPass !== $adminPass2)                        $errs[] = 'Password Admin tidak cocok.';
    if (strlen($adminPass) < 8)                            $errs[] = 'Password Admin minimal 8 karakter.';
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL))   $errs[] = 'Format email Admin tidak valid.';
    if (!$kaprodiName || !$kaprodiEmail || !$kaprodiPass)  $errs[] = 'Semua field akun Kaprodi wajib diisi.';
    if ($kaprodiPass !== $kaprodiPass2)                    $errs[] = 'Password Kaprodi tidak cocok.';
    if (strlen($kaprodiPass) < 8)                          $errs[] = 'Password Kaprodi minimal 8 karakter.';
    if (!filter_var($kaprodiEmail, FILTER_VALIDATE_EMAIL)) $errs[] = 'Format email Kaprodi tidak valid.';
    if ($adminEmail === $kaprodiEmail)                     $errs[] = 'Email Admin dan Kaprodi tidak boleh sama.';
    if ($superEmail && $adminEmail === $superEmail)        $errs[] = 'Email Admin tidak boleh sama dengan email Superadmin.';
    if ($superEmail && $kaprodiEmail === $superEmail)      $errs[] = 'Email Kaprodi tidak boleh sama dengan email Superadmin.';

    if ($errs) {
        $_SESSION['installer_error'] = implode('<br>', $errs);
        header('Location: ?step=6');
        exit;
    }

    $pdo = getDbPdo();
    if (!$pdo) {
        $_SESSION['installer_error'] = 'Koneksi database gagal.';
        header('Location: ?step=6');
        exit;
    }

    $prodiId = $_SESSION['prodi_id'] ?? null;
    if (!$prodiId) {
        $_SESSION['installer_error'] = 'Data prodi tidak ditemukan. Kembali ke Step 4 dan isi ulang.';
        header('Location: ?step=6');
        exit;
    }

    // Cek email tidak duplikat di DB
    foreach ([['Admin', $adminEmail], ['Kaprodi', $kaprodiEmail]] as [$role, $email]) {
        $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $dup->execute([$email]);
        if ($dup->fetchColumn() > 0) {
            $_SESSION['installer_error'] = "Email {$role} sudah terdaftar, gunakan email lain.";
            header('Location: ?step=6');
            exit;
        }
    }

    try {
        $now  = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, password, role, prodi_id, is_active, email_verified_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)"
        );

        $stmt->execute([$adminName, $adminEmail, password_hash($adminPass, PASSWORD_BCRYPT), 'admin', $prodiId, $now, $now, $now]);
        $stmt->execute([$kaprodiName, $kaprodiEmail, password_hash($kaprodiPass, PASSWORD_BCRYPT), 'kaprodi', $prodiId, $now, $now, $now]);

        $_SESSION['created_admin_email']   = $adminEmail;
        $_SESSION['created_kaprodi_email'] = $kaprodiEmail;

        header('Location: ?step=7');
        exit;
    } catch (PDOException $e) {
        $_SESSION['installer_error'] = 'Gagal membuat akun: ' . htmlspecialchars($e->getMessage());
        header('Location: ?step=6');
        exit;
    }
}

// ─── Collected data for display ───────────────────────────────────────────────

$envData          = readEnv(ENV_PATH);
$alreadyInstalled = isAlreadyInstalled();
$confirmedReinstall = isset($_GET['confirm_reinstall']);

// Step 1 checks
$phpChecks = [];
if ($step === 1) {
    $phpChecks = [
        ['label' => 'PHP versi >= 8.2', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
        ['label' => 'Extension pdo_mysql', 'ok' => extension_loaded('pdo_mysql')],
        ['label' => 'Extension mbstring',  'ok' => extension_loaded('mbstring')],
        ['label' => 'Extension openssl',   'ok' => extension_loaded('openssl')],
        ['label' => 'Extension tokenizer', 'ok' => extension_loaded('tokenizer')],
        ['label' => 'Extension xml',       'ok' => extension_loaded('xml')],
        ['label' => 'Extension ctype',     'ok' => extension_loaded('ctype')],
        ['label' => 'Extension json',      'ok' => extension_loaded('json')],
        ['label' => 'Extension bcmath',    'ok' => extension_loaded('bcmath')],
        ['label' => 'Extension fileinfo',  'ok' => extension_loaded('fileinfo')],
        ['label' => 'Folder storage/ writable',          'ok' => is_writable(BASE_PATH . '/storage')],
        ['label' => 'Folder bootstrap/cache/ writable',  'ok' => is_writable(BASE_PATH . '/bootstrap/cache')],
        ['label' => 'File vendor/autoload.php ada',      'ok' => file_exists(BASE_PATH . '/vendor/autoload.php')],
        ['label' => 'File .env ada', 'ok' => file_exists(ENV_PATH), 'warn_only' => true],
    ];
}

$setupLogs = $_SESSION['setup_logs'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Installer — Sistem Administrasi Digital</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f0fdf4;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;padding:24px 16px}
.container{width:100%;max-width:680px}
.header{text-align:center;margin-bottom:28px}
.header h1{font-size:1.5rem;color:#15803d;font-weight:700}
.header p{color:#6b7280;font-size:.9rem;margin-top:4px}
/* Progress */
.progress-bar{display:flex;align-items:center;justify-content:center;margin-bottom:28px;gap:0;overflow-x:auto;padding-bottom:4px}
.step-node{display:flex;flex-direction:column;align-items:center;gap:4px}
.step-circle{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;border:2px solid #d1d5db;background:#fff;color:#9ca3af;position:relative;z-index:1;flex-shrink:0}
.step-circle.active{background:#16a34a;border-color:#16a34a;color:#fff}
.step-circle.done{background:#22c55e;border-color:#22c55e;color:#fff}
.step-label{font-size:.65rem;color:#9ca3af;text-align:center;max-width:64px;white-space:nowrap}
.step-label.active{color:#16a34a;font-weight:600}
.step-connector{height:2px;width:28px;background:#d1d5db;margin-bottom:20px;flex-shrink:0}
.step-connector.done{background:#22c55e}
/* Card */
.card{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);padding:32px;margin-bottom:24px}
.card h2{font-size:1.2rem;color:#1e293b;font-weight:700;margin-bottom:8px}
.card p.sub{color:#6b7280;font-size:.9rem;margin-bottom:24px}
/* Checklist */
.checklist{list-style:none;display:flex;flex-direction:column;gap:8px;margin-bottom:24px}
.checklist li{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;font-size:.9rem}
.checklist li.ok{background:#f0fdf4;color:#15803d}
.checklist li.fail{background:#fef2f2;color:#dc2626}
.checklist li.warn{background:#fefce8;color:#a16207}
.check-icon{font-size:1.1rem;flex-shrink:0}
/* Forms */
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.85rem;font-weight:600;color:#374151;margin-bottom:6px}
.form-group input{width:100%;padding:10px 14px;border:1.5px solid #d1d5db;border-radius:8px;font-size:.95rem;outline:none;transition:border-color .2s}
.form-group input:focus{border-color:#16a34a}
.form-group small{display:block;margin-top:4px;color:#9ca3af;font-size:.78rem}
.section-title{font-size:.95rem;font-weight:700;color:#2563eb;padding:10px 0 8px;border-bottom:1px solid #e5e7eb;margin-bottom:16px}
/* Buttons */
.btn{display:inline-block;padding:12px 28px;border-radius:8px;font-weight:600;font-size:.95rem;cursor:pointer;text-decoration:none;border:none;transition:background .2s,transform .1s}
.btn:active{transform:scale(.98)}
.btn-green{background:#16a34a;color:#fff}
.btn-green:hover{background:#15803d}
.btn-blue{background:#2563eb;color:#fff}
.btn-blue:hover{background:#1d4ed8}
.btn-red{background:#dc2626;color:#fff}
.btn-red:hover{background:#b91c1c}
.btn-outline{background:#fff;color:#374151;border:1.5px solid #d1d5db}
.btn-outline:hover{background:#f9fafb}
.btn-row{display:flex;gap:12px;flex-wrap:wrap;margin-top:20px}
/* Alerts */
.alert{padding:14px 18px;border-radius:8px;margin-bottom:20px;font-size:.9rem;line-height:1.5}
.alert-error{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.alert-success{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0}
.alert-warning{background:#fefce8;color:#92400e;border:1px solid #fde68a}
/* Log table */
.log-table{width:100%;border-collapse:collapse;margin-bottom:16px;font-size:.88rem}
.log-table th{text-align:left;padding:8px 12px;background:#f8fafc;color:#374151;font-weight:600;border-bottom:2px solid #e5e7eb}
.log-table td{padding:8px 12px;border-bottom:1px solid #f1f5f9;vertical-align:top}
.log-table tr:last-child td{border-bottom:none}
.badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:.78rem;font-weight:700}
.badge-ok{background:#dcfce7;color:#15803d}
.badge-fail{background:#fee2e2;color:#dc2626}
.log-output{font-family:monospace;font-size:.78rem;color:#6b7280;margin-top:4px;white-space:pre-wrap;word-break:break-all}
/* Success page */
.success-icon{font-size:4rem;margin-bottom:16px;text-align:center}
.info-table{width:100%;border-collapse:collapse;margin:16px 0}
.info-table td{padding:8px 12px;border-bottom:1px solid #f1f5f9;font-size:.9rem}
.info-table td:first-child{color:#6b7280;width:40%}
.info-table td:last-child{font-weight:600;color:#1e293b}
/* Two col */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:520px){.two-col{grid-template-columns:1fr}.step-connector{width:14px}.step-label{font-size:.58rem}}
hr.sep{border:none;border-top:1px solid #e5e7eb;margin:24px 0}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>🎓 Installer Aplikasi</h1>
    <p>Sistem Administrasi Digital — Multi-Prodi v2</p>
  </div>

  <!-- Progress Bar (7 step) -->
  <?php
  $stepLabels = ['Requirement','Database','Setup','Data Prodi','Superadmin','Admin &amp; Kaprodi','Selesai'];
  $totalSteps = count($stepLabels);
  echo '<div class="progress-bar">';
  foreach ($stepLabels as $i => $label) {
      $num = $i + 1;
      $nodeClass  = $num < $step ? 'done' : ($num === $step ? 'active' : '');
      $labelClass = $num === $step ? 'active' : '';
      echo '<div class="step-node">';
      echo '<div class="step-circle ' . $nodeClass . '">' . ($num < $step ? '✓' : $num) . '</div>';
      echo '<div class="step-label ' . $labelClass . '">' . $label . '</div>';
      echo '</div>';
      if ($num < $totalSteps) {
          $connClass = $num < $step ? 'done' : '';
          echo '<div class="step-connector ' . $connClass . '"></div>';
      }
  }
  echo '</div>';
  ?>

  <?php if ($error): ?>
  <div class="alert alert-error">⚠️ <?= $error ?></div>
  <?php endif; ?>

  <?php if ($success): ?>
  <div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- Already installed warning -->
  <?php if ($alreadyInstalled && !$confirmedReinstall && $step !== 7): ?>
  <div class="card">
    <div class="alert alert-warning">
      ⚠️ <strong>Aplikasi tampaknya sudah terinstall.</strong><br>
      Sudah ada APP_KEY dan data user di database. Melanjutkan installer dapat menimpa data yang ada.
    </div>
    <div class="btn-row">
      <a href="?step=<?= $step ?>&confirm_reinstall=1" class="btn btn-red">Lanjutkan Tetap (Hati-hati)</a>
      <a href="<?= htmlspecialchars(rtrim($envData['APP_URL'] ?? '/', '/')) ?>/login" class="btn btn-green">Buka Halaman Login</a>
    </div>
  </div>

  <?php elseif ($step === 1): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 1: Requirements
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 1 — Cek Requirements</h2>
    <p class="sub">Memastikan server mendukung semua kebutuhan aplikasi.</p>
    <ul class="checklist">
    <?php foreach ($phpChecks as $check):
        $isOk      = $check['ok'];
        $isWarnOnly = $check['warn_only'] ?? false;
        $cls  = $isOk ? 'ok' : ($isWarnOnly ? 'warn' : 'fail');
        $icon = $isOk ? '✓' : ($isWarnOnly ? '⚠' : '✗');
    ?>
      <li class="<?= $cls ?>">
        <span class="check-icon"><?= $icon ?></span>
        <?= htmlspecialchars($check['label']) ?>
        <?php if (isset($check['value'])): ?>
          <span style="margin-left:auto;font-size:.8rem;opacity:.7"><?= htmlspecialchars($check['value']) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
    </ul>

    <?php $criticalFails = array_filter($phpChecks, fn($c) => !$c['ok'] && !($c['warn_only'] ?? false)); ?>
    <?php if ($criticalFails): ?>
    <div class="alert alert-warning">
      ⚠️ Ada <strong><?= count($criticalFails) ?> item</strong> yang belum terpenuhi. Hubungi support hosting untuk mengaktifkan ekstensi yang dibutuhkan. Anda masih bisa mencoba melanjutkan.
    </div>
    <?php endif; ?>

    <div class="btn-row">
      <a href="?step=2<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>" class="btn btn-green">Lanjutkan ke Konfigurasi Database →</a>
    </div>
  </div>

  <?php elseif ($step === 2): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 2: Database Config
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 2 — Konfigurasi Database</h2>
    <p class="sub">Masukkan detail koneksi database MySQL dari cPanel Anda.</p>
    <form method="POST" action="?step=2<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>">
      <input type="hidden" name="step" value="2">
      <div class="two-col">
        <div class="form-group">
          <label>DB Host</label>
          <input type="text" name="db_host" value="<?= htmlspecialchars($_SESSION['db_host'] ?? $envData['DB_HOST'] ?? 'localhost') ?>" required>
        </div>
        <div class="form-group">
          <label>DB Port</label>
          <input type="text" name="db_port" value="<?= htmlspecialchars($_SESSION['db_port'] ?? $envData['DB_PORT'] ?? '3306') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Nama Database</label>
        <input type="text" name="db_database" value="<?= htmlspecialchars($_SESSION['db_database'] ?? $envData['DB_DATABASE'] ?? '') ?>" required placeholder="username_eadmin">
        <small>Format cPanel: username_namadb</small>
      </div>
      <div class="two-col">
        <div class="form-group">
          <label>Username Database</label>
          <input type="text" name="db_username" value="<?= htmlspecialchars($_SESSION['db_username'] ?? $envData['DB_USERNAME'] ?? '') ?>" required placeholder="username_dbuser">
        </div>
        <div class="form-group">
          <label>Password Database</label>
          <input type="password" name="db_password" placeholder="••••••••">
        </div>
      </div>
      <div class="form-group">
        <label>URL Aplikasi</label>
        <input type="url" name="app_url" value="<?= htmlspecialchars($_SESSION['app_url'] ?? $envData['APP_URL'] ?? '') ?>" required placeholder="https://akademik.namadomain.com">
        <small>URL lengkap subdomain Anda, tanpa garis miring di akhir</small>
      </div>
      <div class="btn-row">
        <button type="submit" class="btn btn-green">Test Koneksi &amp; Lanjutkan →</button>
        <a href="?step=1" class="btn btn-outline">← Kembali</a>
      </div>
    </form>
  </div>

  <?php elseif ($step === 3): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 3: Setup Aplikasi
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 3 — Setup Aplikasi</h2>
    <p class="sub">Generate key, jalankan migrasi database, dan buat template surat.</p>

    <?php if (isset($_GET['done']) && $setupLogs): ?>
      <?php $allOk = !array_filter($setupLogs, fn($l) => !$l['ok']); ?>
      <?php if ($allOk): ?>
        <div class="alert alert-success">✅ Semua proses setup berhasil!</div>
      <?php else: ?>
        <div class="alert alert-warning">⚠️ Beberapa proses mengalami masalah. Periksa detail di bawah.</div>
      <?php endif; ?>

      <table class="log-table">
        <thead><tr><th>Proses</th><th>Status</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($setupLogs as $log): ?>
          <tr>
            <td><?= htmlspecialchars($log['label']) ?></td>
            <td><span class="badge <?= $log['ok'] ? 'badge-ok' : 'badge-fail' ?>"><?= $log['ok'] ? '✓ OK' : '✗ Gagal' ?></span></td>
            <td><div class="log-output"><?= htmlspecialchars(substr($log['output'], 0, 300)) ?></div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <div class="btn-row">
        <a href="?step=4<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>" class="btn btn-green">Lanjutkan ke Data Prodi →</a>
        <?php if (!$allOk): ?>
        <form method="POST" action="?step=3<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>" style="display:inline">
          <input type="hidden" name="step" value="3">
          <button type="submit" class="btn btn-outline">🔄 Coba Lagi</button>
        </form>
        <?php endif; ?>
        <a href="?step=2" class="btn btn-outline">← Kembali</a>
      </div>
    <?php else: ?>
      <div class="alert alert-warning">
        ℹ️ Proses ini akan menjalankan migrasi database dan membuat template surat. Pastikan konfigurasi database sudah benar sebelum melanjutkan.
      </div>
      <ul style="margin:0 0 20px 20px;color:#374151;font-size:.9rem;line-height:2">
        <li>Generate APP_KEY untuk enkripsi</li>
        <li>Migrasi tabel database (termasuk tabel prodis &amp; prodi_id)</li>
        <li>Jalankan Seeder pengaturan awal</li>
        <li>Buat template surat bawaan</li>
        <li>Setup storage link</li>
      </ul>
      <form method="POST" action="?step=3<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>">
        <input type="hidden" name="step" value="3">
        <div class="btn-row">
          <button type="submit" class="btn btn-green">▶ Jalankan Setup</button>
          <a href="?step=2" class="btn btn-outline">← Kembali</a>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <?php elseif ($step === 4): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 4: Data Prodi Pertama (BARU)
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 4 — Data Program Studi Pertama</h2>
    <p class="sub">Daftarkan program studi pertama. Admin dan Kaprodi di langkah berikutnya akan otomatis terkait ke prodi ini.</p>
    <form method="POST" action="?step=4<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>">
      <input type="hidden" name="step" value="4">

      <div class="two-col">
        <div class="form-group">
          <label>Nama Program Studi <span style="color:#dc2626">*</span></label>
          <input type="text" name="nama_prodi" value="<?= htmlspecialchars($_POST['nama_prodi'] ?? '') ?>" required placeholder="Ilmu Komunikasi">
        </div>
        <div class="form-group">
          <label>Kode Prodi <span style="color:#dc2626">*</span></label>
          <input type="text" name="kode_prodi" value="<?= htmlspecialchars($_POST['kode_prodi'] ?? '') ?>" required placeholder="ILKOM" style="text-transform:uppercase" maxlength="20">
          <small>Unik, maks. 20 karakter, akan diubah ke HURUF KAPITAL</small>
        </div>
      </div>
      <div class="form-group">
        <label>Nama Fakultas</label>
        <input type="text" name="nama_fakultas" value="<?= htmlspecialchars($_POST['nama_fakultas'] ?? '') ?>" placeholder="Fakultas Ilmu Sosial dan Ilmu Politik">
      </div>
      <div class="form-group">
        <label>Nama Universitas / Institusi</label>
        <input type="text" name="nama_universitas" value="<?= htmlspecialchars($_POST['nama_universitas'] ?? '') ?>" placeholder="Universitas Syiah Kuala">
      </div>
      <div class="two-col">
        <div class="form-group">
          <label>Kota</label>
          <input type="text" name="kota_prodi" value="<?= htmlspecialchars($_POST['kota_prodi'] ?? '') ?>" placeholder="Banda Aceh">
        </div>
        <div class="form-group">
          <label>Kode Institusi / Pokok</label>
          <input type="text" name="kode_institusi" value="<?= htmlspecialchars($_POST['kode_institusi'] ?? '') ?>" placeholder="001">
          <small>Digunakan pada nomor surat</small>
        </div>
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-green">Simpan &amp; Lanjutkan →</button>
        <a href="?step=3<?= isset($_GET['done']) || $setupLogs ? '&done=1' : '' ?>" class="btn btn-outline">← Kembali</a>
      </div>
    </form>
  </div>

  <?php elseif ($step === 5): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 5: Akun Superadmin (BARU)
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 5 — Buat Akun Superadmin</h2>
    <p class="sub">Superadmin adalah developer/pengelola sistem. Akun ini tidak terikat ke satu prodi manapun dan dapat mengelola seluruh prodi.</p>
    <form method="POST" action="?step=5<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>">
      <input type="hidden" name="step" value="5">

      <div class="form-group">
        <label>Nama Lengkap <span style="color:#dc2626">*</span></label>
        <input type="text" name="superadmin_name" value="<?= htmlspecialchars($_POST['superadmin_name'] ?? '') ?>" required placeholder="Administrator Sistem">
      </div>
      <div class="form-group">
        <label>Email <span style="color:#dc2626">*</span></label>
        <input type="email" name="superadmin_email" value="<?= htmlspecialchars($_POST['superadmin_email'] ?? '') ?>" required placeholder="superadmin@domain.com">
        <small>Email ini digunakan untuk login sebagai Superadmin</small>
      </div>
      <div class="two-col">
        <div class="form-group">
          <label>Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="superadmin_password" required placeholder="Min. 8 karakter">
        </div>
        <div class="form-group">
          <label>Konfirmasi Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="superadmin_password_confirm" required placeholder="Ulangi password">
        </div>
      </div>

      <?php if (!empty($_SESSION['created_prodi_nama'])): ?>
      <div class="alert alert-success" style="margin-top:4px">
        ✅ Prodi terdaftar: <strong><?= htmlspecialchars($_SESSION['created_prodi_nama']) ?></strong>
        [<?= htmlspecialchars($_SESSION['created_prodi_kode'] ?? '') ?>]
      </div>
      <?php endif; ?>

      <div class="btn-row">
        <button type="submit" class="btn btn-green">Buat Akun Superadmin →</button>
        <a href="?step=4" class="btn btn-outline">← Kembali</a>
      </div>
    </form>
  </div>

  <?php elseif ($step === 6): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 6: Akun Admin & Kaprodi
  ══════════════════════════════════════════════════════ -->
  <div class="card">
    <h2>Step 6 — Buat Akun Admin &amp; Kaprodi</h2>
    <p class="sub">Buat akun untuk Program Studi
      <strong><?= htmlspecialchars($_SESSION['created_prodi_nama'] ?? '') ?></strong>
      <?php if (!empty($_SESSION['created_prodi_kode'])): ?>
      [<?= htmlspecialchars($_SESSION['created_prodi_kode']) ?>]
      <?php endif; ?>.
      Kedua akun ini otomatis terikat ke prodi tersebut.
    </p>
    <form method="POST" action="?step=6<?= $confirmedReinstall ? '&confirm_reinstall=1' : '' ?>">
      <input type="hidden" name="step" value="6">

      <div class="section-title">👤 Akun Admin</div>
      <div class="form-group">
        <label>Nama Lengkap <span style="color:#dc2626">*</span></label>
        <input type="text" name="admin_name" value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>" required placeholder="Administrator Prodi">
      </div>
      <div class="form-group">
        <label>Email <span style="color:#dc2626">*</span></label>
        <input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>" required placeholder="admin@domain.com">
        <small>Tidak boleh sama dengan email Superadmin atau Kaprodi</small>
      </div>
      <div class="two-col">
        <div class="form-group">
          <label>Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="admin_password" required placeholder="Min. 8 karakter">
        </div>
        <div class="form-group">
          <label>Konfirmasi Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="admin_password_confirm" required placeholder="Ulangi password">
        </div>
      </div>

      <hr class="sep">
      <div class="section-title">🎓 Akun Kaprodi</div>
      <div class="form-group">
        <label>Nama Lengkap <span style="color:#dc2626">*</span></label>
        <input type="text" name="kaprodi_name" value="<?= htmlspecialchars($_POST['kaprodi_name'] ?? '') ?>" required placeholder="Ketua Program Studi">
      </div>
      <div class="form-group">
        <label>Email <span style="color:#dc2626">*</span></label>
        <input type="email" name="kaprodi_email" value="<?= htmlspecialchars($_POST['kaprodi_email'] ?? '') ?>" required placeholder="kaprodi@domain.com">
        <small>Tidak boleh sama dengan email Superadmin atau Admin</small>
      </div>
      <div class="two-col">
        <div class="form-group">
          <label>Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="kaprodi_password" required placeholder="Min. 8 karakter">
        </div>
        <div class="form-group">
          <label>Konfirmasi Password <span style="color:#dc2626">*</span></label>
          <input type="password" name="kaprodi_password_confirm" required placeholder="Ulangi password">
        </div>
      </div>

      <div class="btn-row">
        <button type="submit" class="btn btn-green">Buat Akun &amp; Selesai →</button>
        <a href="?step=5" class="btn btn-outline">← Kembali</a>
      </div>
    </form>
  </div>

  <?php elseif ($step === 7): ?>
  <!-- ═══════════════════════════════════════════════════════
       STEP 7: Selesai
  ══════════════════════════════════════════════════════ -->
  <div class="card" style="text-align:center">
    <div class="success-icon">🎉</div>
    <h2 style="color:#16a34a;font-size:1.5rem">Instalasi Berhasil!</h2>
    <p class="sub" style="margin-top:8px">Aplikasi siap digunakan. Semua prodi, akun, dan konfigurasi sudah tersimpan.</p>

    <?php $appUrl = rtrim($envData['APP_URL'] ?? '', '/'); ?>
    <table class="info-table" style="text-align:left">
      <tr><td>URL Aplikasi</td><td><a href="<?= htmlspecialchars($appUrl) ?>" target="_blank"><?= htmlspecialchars($appUrl) ?></a></td></tr>
      <tr><td>Prodi Pertama</td><td><?= htmlspecialchars($_SESSION['created_prodi_nama'] ?? '-') ?> [<?= htmlspecialchars($_SESSION['created_prodi_kode'] ?? '') ?>]</td></tr>
      <tr><td>Email Superadmin</td><td><?= htmlspecialchars($_SESSION['created_superadmin_email'] ?? '-') ?></td></tr>
      <tr><td>Email Admin</td><td><?= htmlspecialchars($_SESSION['created_admin_email'] ?? '-') ?></td></tr>
      <tr><td>Email Kaprodi</td><td><?= htmlspecialchars($_SESSION['created_kaprodi_email'] ?? '-') ?></td></tr>
    </table>

    <div class="alert alert-warning" style="text-align:left;margin-top:20px">
      🔐 <strong>Penting — Hapus file installer!</strong><br>
      File <code>install.php</code> memberikan akses penuh ke setup aplikasi. Hapus sekarang untuk keamanan.
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error" style="text-align:left">⚠️ <?= $error ?></div>
    <div class="alert alert-warning" style="text-align:left">
      Hapus file <code>install.php</code> secara manual via File Manager cPanel di:<br>
      <strong>e-administrasi/public/install.php</strong>
    </div>
    <div class="btn-row" style="justify-content:center">
      <a href="<?= htmlspecialchars($appUrl . '/login') ?>" class="btn btn-green">Buka Halaman Login</a>
    </div>
    <?php else: ?>
    <form method="POST" action="?step=7">
      <input type="hidden" name="action" value="delete_installer">
      <div class="btn-row" style="justify-content:center">
        <button type="submit" class="btn btn-red" onclick="return confirm('File install.php akan dihapus dan Anda akan diarahkan ke halaman login. Lanjutkan?')">🗑️ Hapus Installer &amp; Buka Login</button>
        <a href="<?= htmlspecialchars($appUrl . '/login') ?>" class="btn btn-outline">Buka Login (tanpa hapus)</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <p style="text-align:center;color:#9ca3af;font-size:.78rem;margin-top:8px">Installer v2.0 — Sistem Administrasi Digital Multi-Prodi</p>
</div>
</body>
</html>
