<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProdiSeeder extends Seeder
{
    public function run(): void
    {
        // Baca data dari tabel pengaturan
        $get = fn (string $key): ?string => DB::table('pengaturan')
            ->where('key', $key)
            ->value('value');

        $namaProdi = $get('nama_prodi') ?: 'Prodi Default';
        $kodeProdi = $get('kode_prodi') ?: 'DEFAULT-001';
        $namaFakultas = $get('nama_fakultas');
        $namaUniversitas = $get('nama_universitas');
        $alamatProdi = $get('alamat_prodi');
        $kotaProdi = $get('kota_prodi');
        $kodeInstitusi = $get('kode_institusi');

        // Insert prodi pertama — idempotent via insertOrIgnore (berdasarkan kode_prodi unique)
        DB::table('prodis')->insertOrIgnore([
            'id' => 1,
            'nama_prodi' => $namaProdi,
            'kode_prodi' => $kodeProdi,
            'nama_fakultas' => $namaFakultas,
            'nama_universitas' => $namaUniversitas,
            'alamat_prodi' => $alamatProdi,
            'kota_prodi' => $kotaProdi,
            'kode_institusi' => $kodeInstitusi,
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Dapatkan id prodi pertama
        $prodiId = DB::table('prodis')->orderBy('id')->value('id') ?? 1;

        // Update semua tabel — set prodi_id untuk record yang belum punya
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
            if (DB::getSchemaBuilder()->hasColumn($tableName, 'prodi_id')) {
                DB::table($tableName)
                    ->whereNull('prodi_id')
                    ->update(['prodi_id' => $prodiId]);
            }
        }
    }
}
