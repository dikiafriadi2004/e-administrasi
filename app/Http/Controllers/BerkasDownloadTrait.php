<?php

namespace App\Http\Controllers;

use App\Models\BerkasPengajuan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait BerkasDownloadTrait
{
    /**
     * Download berkas syarat yang diupload mahasiswa.
     * Subclass harus override authorizeDownloadBerkas() untuk scope akses.
     */
    public function downloadBerkas(BerkasPengajuan $berkas): StreamedResponse
    {
        $this->authorizeDownloadBerkas($berkas);

        abort_if(
            str_contains($berkas->path_file, '..') || str_contains($berkas->path_file, '//'),
            403,
            'Invalid file path'
        );
        abort_unless(Storage::disk('private')->exists($berkas->path_file), 404, 'File tidak ditemukan.');

        return Storage::disk('private')->download($berkas->path_file, $berkas->nama_asli);
    }

    /**
     * Subclass WAJIB override method ini untuk validasi kepemilikan berkas.
     * Default abort(403) mencegah akses tidak sengaja jika subclass lupa override.
     */
    protected function authorizeDownloadBerkas(BerkasPengajuan $berkas): void
    {
        abort(403, 'authorizeDownloadBerkas() belum diimplementasikan di subclass.');
    }
}
