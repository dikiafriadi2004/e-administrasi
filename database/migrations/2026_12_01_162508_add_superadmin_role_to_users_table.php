<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan 'superadmin' ke enum role di tabel users
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin','admin','kaprodi','mahasiswa') NOT NULL DEFAULT 'mahasiswa'");
    }

    public function down(): void
    {
        // Kembalikan ke enum sebelumnya (tanpa superadmin)
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','kaprodi','mahasiswa') NOT NULL DEFAULT 'mahasiswa'");
    }
};
