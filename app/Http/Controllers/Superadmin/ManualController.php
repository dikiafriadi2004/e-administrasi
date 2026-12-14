<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManualController extends Controller
{
    public function download(): StreamedResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        Artisan::call('manual:generate');

        $path = Storage::disk('private')->path('manual/manual-book.docx');

        abort_unless(file_exists($path), 500, 'File manual book tidak ditemukan setelah proses generate.');

        return response()->streamDownload(function () use ($path) {
            readfile($path);
        }, 'manual-book.docx', [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="manual-book.docx"',
        ]);
    }
}
