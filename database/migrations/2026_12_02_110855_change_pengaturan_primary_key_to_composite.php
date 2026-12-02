<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop foreign key dulu sebelum ubah primary key
        DB::statement('ALTER TABLE pengaturan DROP FOREIGN KEY pengaturan_prodi_id_foreign');

        // Ganti primary key dari key saja menjadi composite (key, prodi_id)
        // NULL dianggap sama, jadi pakai 0 untuk prodi_id null
        DB::statement('ALTER TABLE pengaturan DROP PRIMARY KEY');

        // Update existing records: set prodi_id = 1 untuk yang NULL
        DB::statement('UPDATE pengaturan SET prodi_id = 1 WHERE prodi_id IS NULL');

        // Ubah kolom prodi_id menjadi NOT NULL dengan default 0
        DB::statement('ALTER TABLE pengaturan MODIFY prodi_id BIGINT UNSIGNED NOT NULL DEFAULT 0');

        // Set composite primary key
        DB::statement('ALTER TABLE pengaturan ADD PRIMARY KEY (prodi_id, `key`)');

        // Tambah kembali foreign key
        DB::statement('ALTER TABLE pengaturan ADD CONSTRAINT pengaturan_prodi_id_foreign FOREIGN KEY (prodi_id) REFERENCES prodis(id) ON DELETE CASCADE');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pengaturan DROP FOREIGN KEY pengaturan_prodi_id_foreign');
        DB::statement('ALTER TABLE pengaturan DROP PRIMARY KEY');
        DB::statement('ALTER TABLE pengaturan MODIFY prodi_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE pengaturan ADD PRIMARY KEY (`key`)');
        DB::statement('ALTER TABLE pengaturan ADD CONSTRAINT pengaturan_prodi_id_foreign FOREIGN KEY (prodi_id) REFERENCES prodis(id) ON DELETE SET NULL');
    }
};
