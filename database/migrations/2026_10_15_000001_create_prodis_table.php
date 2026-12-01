<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prodis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_prodi');
            $table->string('kode_prodi')->unique();
            $table->string('nama_fakultas')->nullable();
            $table->string('nama_universitas')->nullable();
            $table->string('alamat_prodi')->nullable();
            $table->string('kota_prodi')->nullable();
            $table->string('kode_institusi')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prodis');
    }
};
