<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Mapping tabel ke kolom posisi after (kolom pertama yang pasti ada)
    private array $tables = [
        'users'           => 'id',
        'mahasiswas'      => 'id',
        'dosens'          => 'id',
        'pengajuan_surat' => 'id',
        'pengajuan_judul' => 'id',
        'pengaturan'      => 'key',   // pengaturan tidak punya kolom id
        'templates_surat' => 'id',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName => $afterColumn) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $afterColumn) {
                if (! Schema::hasColumn($tableName, 'prodi_id')) {
                    $table->unsignedBigInteger('prodi_id')->nullable()->after($afterColumn);
                    $table->foreign('prodi_id')->references('id')->on('prodis')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'prodi_id')) {
                    $table->dropForeign(["{$tableName}_prodi_id_foreign"]);
                    $table->dropColumn('prodi_id');
                }
            });
        }
    }
};
