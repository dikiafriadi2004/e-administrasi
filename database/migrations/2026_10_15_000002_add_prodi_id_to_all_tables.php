<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'users',
            'mahasiswas',
            'dosens',
            'pengajuan_surat',
            'pengajuan_judul',
            'pengaturan',
            'templates_surat',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'prodi_id')) {
                    $table->unsignedBigInteger('prodi_id')->nullable()->after('id');
                    $table->foreign('prodi_id')->references('id')->on('prodis')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'users',
            'mahasiswas',
            'dosens',
            'pengajuan_surat',
            'pengajuan_judul',
            'pengaturan',
            'templates_surat',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'prodi_id')) {
                    $table->dropForeign([$tableName === 'pengaturan' ? 'pengaturan_prodi_id_foreign' : "{$tableName}_prodi_id_foreign"]);
                    $table->dropColumn('prodi_id');
                }
            });
        }
    }
};
