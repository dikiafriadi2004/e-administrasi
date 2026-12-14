<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Font;
use PhpOffice\PhpWord\IOFactory;

class GenerateManualBook extends Command
{
    protected $signature = 'manual:generate';

    protected $description = 'Generate manual book Word (.docx) untuk klien';

    // ── Font constants ──────────────────────────────────────────────────────
    private const FONT_BODY    = 'Calibri';
    private const SIZE_BODY    = 24;   // half-points (12pt)
    private const SIZE_H1      = 32;   // half-points (16pt)
    private const SIZE_H2      = 28;   // half-points (14pt)
    private const SIZE_CAPTION = 20;   // half-points (10pt)

    public function handle(): int
    {
        $this->info('Membuat manual book...');

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName(self::FONT_BODY);
        $phpWord->setDefaultFontSize(12);

        // ── Page settings A4, margin dalam twips (1cm ≈ 567 twips) ──────────
        $section = $phpWord->addSection([
            'paperSize'    => 'A4',
            'marginLeft'   => 1701,  // 3 cm
            'marginRight'  => 1418,  // 2.5 cm
            'marginTop'    => 1418,
            'marginBottom' => 1418,
            'footerHeight' => 720,
        ]);

        // ── Footer: nomor halaman ─────────────────────────────────────────────
        $footer = $section->addFooter();
        $footer->addPreserveText('{PAGE}', ['name' => self::FONT_BODY, 'size' => 10], ['alignment' => Jc::CENTER]);

        // ── Styles ─────────────────────────────────────────────────────────────
        $phpWord->addTitleStyle(1, [
            'name'      => self::FONT_BODY,
            'size'      => 16,
            'bold'      => true,
            'color'     => '1F3864',
        ], [
            'spaceAfter'  => 240,
            'spaceBefore' => 480,
            'alignment'   => Jc::START,
        ]);

        $phpWord->addTitleStyle(2, [
            'name'  => self::FONT_BODY,
            'size'  => 14,
            'bold'  => true,
            'color' => '2E5090',
        ], [
            'spaceAfter'  => 160,
            'spaceBefore' => 320,
        ]);

        $bodyStyle = [
            'spaceAfter'  => 160,
            'spaceBefore' => 0,
            'lineHeight'  => 1.15,
        ];

        $fontBody = ['name' => self::FONT_BODY, 'size' => 12];
        $fontBold = ['name' => self::FONT_BODY, 'size' => 12, 'bold' => true];

        // ════════════════════════════════════════════════════════════════════
        // HALAMAN SAMPUL
        // ════════════════════════════════════════════════════════════════════
        $section->addTextBreak(6);

        $coverStyle = ['alignment' => Jc::CENTER, 'spaceAfter' => 160];
        $section->addText(
            'MANUAL PENGGUNAAN',
            ['name' => self::FONT_BODY, 'size' => 24, 'bold' => true, 'color' => '1F3864'],
            $coverStyle
        );
        $section->addText(
            'Sistem Administrasi Digital',
            ['name' => self::FONT_BODY, 'size' => 18, 'bold' => true, 'color' => '2E5090'],
            $coverStyle
        );
        $section->addText(
            'Ilmu Komunikasi',
            ['name' => self::FONT_BODY, 'size' => 18, 'bold' => true, 'color' => '2E5090'],
            $coverStyle
        );
        $section->addTextBreak(2);
        $section->addText(
            'Universitas Syiah Kuala',
            ['name' => self::FONT_BODY, 'size' => 14, 'color' => '444444'],
            $coverStyle
        );
        $section->addText(
            '2026',
            ['name' => self::FONT_BODY, 'size' => 14, 'color' => '444444'],
            $coverStyle
        );

        // Page break setelah sampul
        $section->addPageBreak();

        // ════════════════════════════════════════════════════════════════════
        // BAB 1 — PENDAHULUAN
        // ════════════════════════════════════════════════════════════════════
        $section->addTitle('BAB 1  PENDAHULUAN', 1);

        $section->addTitle('1.1  Tentang Sistem', 2);
        $section->addText(
            'Sistem Administrasi Digital Ilmu Komunikasi adalah aplikasi berbasis web yang '
            . 'dirancang untuk mempermudah proses administrasi akademik di Program Studi Ilmu '
            . 'Komunikasi Universitas Syiah Kuala. Sistem ini mengelola pengajuan surat, '
            . 'pengajuan judul skripsi, jadwal seminar proposal, serta jadwal sidang skripsi '
            . 'secara digital dan terstruktur.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('1.2  Fitur Utama', 2);
        $this->addBullet($section, 'Pengajuan dan penerbitan surat administrasi (Aktif Kuliah, Izin Magang, Rekomendasi, Penelitian, Keluar Prodi)', $fontBody);
        $this->addBullet($section, 'Pengajuan dan verifikasi judul skripsi', $fontBody);
        $this->addBullet($section, 'Penjadwalan Seminar Proposal dan Sidang Skripsi', $fontBody);
        $this->addBullet($section, 'Manajemen data mahasiswa dan dosen', $fontBody);
        $this->addBullet($section, 'Arsip surat digital dengan fitur filter dan ekspor', $fontBody);
        $this->addBullet($section, 'Template surat yang dapat dikustomisasi', $fontBody);
        $this->addBullet($section, 'Monitoring rasio dosen pembimbing', $fontBody);
        $section->addTextBreak(1);

        $section->addTitle('1.3  Peran Pengguna', 2);
        $section->addText(
            'Sistem ini memiliki tiga peran pengguna utama:',
            $fontBody,
            $bodyStyle
        );

        $tableStyle = ['borderSize' => 6, 'borderColor' => 'CCCCCC', 'cellMarginLeft' => 80, 'cellMarginRight' => 80, 'cellMarginTop' => 60, 'cellMarginBottom' => 60];
        $table = $section->addTable($tableStyle);
        $headerFont = ['name' => self::FONT_BODY, 'size' => 12, 'bold' => true];
        $headerCell = ['bgColor' => 'DCE6F1'];

        $table->addRow();
        $table->addCell(2000, $headerCell)->addText('Peran', $headerFont);
        $table->addCell(7000, $headerCell)->addText('Kewenangan', $headerFont);

        $roles = [
            ['Admin',      'Mengelola seluruh data sistem: mahasiswa, dosen, surat, jadwal, arsip, dan template surat.'],
            ['Kaprodi',    'Menyetujui atau menolak pengajuan judul, seminar, dan sidang; menetapkan dosen pembimbing dan penguji; memantau rasio dosen.'],
            ['Mahasiswa',  'Mengajukan surat administrasi, judul skripsi, seminar proposal, dan sidang skripsi; memantau status pengajuan; mengunduh surat.'],
        ];
        foreach ($roles as [$role, $desc]) {
            $table->addRow();
            $table->addCell(2000)->addText($role, $fontBold);
            $table->addCell(7000)->addText($desc, $fontBody);
        }
        $section->addTextBreak(1);

        $section->addTitle('1.4  Cara Login', 2);
        $section->addText(
            'Untuk mengakses sistem, buka alamat URL aplikasi di browser. Pada halaman login, '
            . 'masukkan email dan password Anda, kemudian klik tombol Masuk.',
            $fontBody,
            $bodyStyle
        );
        $section->addText(
            'Mahasiswa dapat login menggunakan alamat email atau NIM (Nomor Induk Mahasiswa). '
            . 'Pada login pertama kali, mahasiswa diwajibkan mengganti password sebelum dapat '
            . 'menggunakan fitur lainnya.',
            $fontBody,
            $bodyStyle
        );

        // ════════════════════════════════════════════════════════════════════
        // BAB 2 — PANDUAN ADMINISTRATOR
        // ════════════════════════════════════════════════════════════════════
        $section->addPageBreak();
        $section->addTitle('BAB 2  PANDUAN ADMINISTRATOR', 1);

        $section->addTitle('2.1  Login sebagai Admin', 2);
        $section->addText(
            'Gunakan email dan password akun Administrator yang telah diberikan. Setelah login '
            . 'berhasil, Anda akan diarahkan ke halaman Dashboard Administrator.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('2.2  Pengaturan Sistem', 2);
        $section->addText(
            'Menu Pengaturan memungkinkan Admin mengonfigurasi identitas institusi yang akan '
            . 'digunakan pada semua surat yang diterbitkan. Navigasi ke Pengaturan → Sistem, '
            . 'kemudian isi atau perbarui data berikut:',
            $fontBody,
            $bodyStyle
        );
        $this->addBullet($section, 'Nama Program Studi', $fontBody);
        $this->addBullet($section, 'Nama dan NIP Kepala Program Studi (Kaprodi)', $fontBody);
        $this->addBullet($section, 'Nama dan NIP Dekan', $fontBody);
        $this->addBullet($section, 'Kode Institusi dan Kode Prodi (digunakan pada nomor surat)', $fontBody);
        $this->addBullet($section, 'Tahun Akademik dan Semester Aktif', $fontBody);
        $this->addBullet($section, 'Alamat, kota, telepon, dan email prodi', $fontBody);
        $section->addText('Klik Simpan untuk menyimpan perubahan.', $fontBody, $bodyStyle);
        $section->addTextBreak(1);

        $section->addTitle('2.3  Manajemen Mahasiswa', 2);
        $section->addText('Admin dapat menambahkan data mahasiswa dengan dua cara:', $fontBody, $bodyStyle);
        $section->addText('Tambah Manual:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Navigasi ke menu Mahasiswa → Tambah Mahasiswa.', $fontBody, 1);
        $this->addNumbered($section, 'Isi formulir: NIM, nama lengkap, email, angkatan, dan alamat.', $fontBody, 2);
        $this->addNumbered($section, 'Klik Simpan. Sistem akan membuat akun login secara otomatis.', $fontBody, 3);
        $section->addTextBreak(1);
        $section->addText('Import dari Excel:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Unduh template Excel yang tersedia di halaman import.', $fontBody, 1);
        $this->addNumbered($section, 'Isi data mahasiswa sesuai format template.', $fontBody, 2);
        $this->addNumbered($section, 'Unggah file Excel, kemudian klik Import.', $fontBody, 3);
        $section->addTextBreak(1);
        $section->addText(
            'Admin juga dapat mengaktifkan atau menonaktifkan akun mahasiswa melalui tombol '
            . 'Aktif/Nonaktif pada daftar mahasiswa. Akun yang dinonaktifkan tidak dapat login.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('2.4  Manajemen Dosen', 2);
        $section->addText('Data dosen digunakan untuk penugasan pembimbing dan penguji. Cara menambahkan dosen:', $fontBody, $bodyStyle);
        $section->addText('Tambah Manual:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Navigasi ke menu Dosen → Tambah Dosen.', $fontBody, 1);
        $this->addNumbered($section, 'Isi formulir: NIP, nama lengkap, dan bidang keahlian.', $fontBody, 2);
        $this->addNumbered($section, 'Klik Simpan.', $fontBody, 3);
        $section->addTextBreak(1);
        $section->addText('Import dari Excel:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Unduh template Excel di halaman import dosen.', $fontBody, 1);
        $this->addNumbered($section, 'Isi data dosen sesuai format.', $fontBody, 2);
        $this->addNumbered($section, 'Unggah file lalu klik Import.', $fontBody, 3);

        $section->addTitle('2.5  Antrian Surat Masuk', 2);
        $section->addText(
            'Halaman ini menampilkan semua pengajuan surat dari mahasiswa yang menunggu '
            . 'diproses. Admin melakukan langkah-langkah berikut:',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Klik Detail pada pengajuan untuk memeriksa kelengkapan data.', $fontBody, 1);
        $this->addNumbered($section, 'Isi nomor surat jika diperlukan, kemudian klik Generate DOCX untuk membuat file surat.', $fontBody, 2);
        $this->addNumbered($section, 'Unduh file DOCX, cetak, dan minta tanda tangan Kaprodi.', $fontBody, 3);
        $this->addNumbered($section, 'Scan surat yang telah ditandatangani, kemudian unggah file scan melalui tombol Upload Scan TTD.', $fontBody, 4);
        $this->addNumbered($section, 'Klik Selesaikan untuk menyelesaikan pengajuan, atau Tolak jika pengajuan tidak memenuhi syarat.', $fontBody, 5);
        $section->addText(
            'Mahasiswa akan dapat mengunduh surat scan TTD melalui halaman Riwayat Pengajuan '
            . 'setelah status diubah menjadi Selesai.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('2.6  Antrian Judul Skripsi', 2);
        $section->addText(
            'Halaman ini menampilkan pengajuan judul skripsi yang masuk dari mahasiswa.',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Klik Detail untuk memeriksa berkas yang diunggah mahasiswa (proposal, lembar persetujuan, dll.).', $fontBody, 1);
        $this->addNumbered($section, 'Jika berkas lengkap, klik Teruskan ke Kaprodi untuk diteruskan ke Kepala Program Studi.', $fontBody, 2);
        $this->addNumbered($section, 'Jika berkas tidak lengkap, klik Tolak dan isi keterangan penolakan.', $fontBody, 3);

        $section->addTitle('2.7  Jadwal Seminar & Sidang', 2);
        $section->addText(
            'Admin mengelola penjadwalan Seminar Proposal dan Sidang Skripsi yang telah '
            . 'disetujui oleh Kaprodi.',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Buka halaman Jadwal Seminar atau Jadwal Sidang.', $fontBody, 1);
        $this->addNumbered($section, 'Klik Detail pada pengajuan yang sudah disetujui Kaprodi.', $fontBody, 2);
        $this->addNumbered($section, 'Isi tanggal, waktu, dan tempat pelaksanaan, kemudian klik Tetapkan Jadwal.', $fontBody, 3);
        $this->addNumbered($section, 'Klik Generate Undangan untuk membuat surat undangan seminar/sidang dalam format DOCX.', $fontBody, 4);
        $this->addNumbered($section, 'Setelah pelaksanaan, unggah file daftar hadir (absensi) melalui tombol Upload Absensi.', $fontBody, 5);
        $this->addNumbered($section, 'Untuk sidang: unggah berkas post-sidang (berita acara, lembar penilaian) melalui tombol Upload Post-Sidang.', $fontBody, 6);

        $section->addTitle('2.8  Arsip Surat', 2);
        $section->addText(
            'Halaman Arsip menampilkan seluruh surat yang telah selesai diproses. Tersedia '
            . 'fitur filter berdasarkan jenis surat, nama mahasiswa, NIM, atau rentang tanggal. '
            . 'Klik Export Excel untuk mengunduh data arsip dalam format spreadsheet.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('2.9  Template Surat', 2);
        $section->addText(
            'Admin dapat mengelola template surat yang digunakan untuk membuat dokumen secara '
            . 'otomatis.',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Navigasi ke menu Template Surat.', $fontBody, 1);
        $this->addNumbered($section, 'Klik Upload Template untuk mengunggah file .docx template baru.', $fontBody, 2);
        $this->addNumbered($section, 'Template harus menggunakan placeholder dalam format ${nama_placeholder} agar nilai dapat diisi otomatis oleh sistem.', $fontBody, 3);
        $this->addNumbered($section, 'Daftar placeholder yang tersedia tercantum di Lampiran dokumen ini.', $fontBody, 4);

        $section->addTitle('2.10  Buat Surat Langsung', 2);
        $section->addText(
            'Fitur ini memungkinkan Admin membuat surat tanpa melalui pengajuan dari mahasiswa, '
            . 'misalnya untuk keperluan internal. Navigasi ke menu Buat Surat, pilih jenis '
            . 'surat, isi data yang diperlukan, lalu klik Generate.',
            $fontBody,
            $bodyStyle
        );

        // ════════════════════════════════════════════════════════════════════
        // BAB 3 — PANDUAN KAPRODI
        // ════════════════════════════════════════════════════════════════════
        $section->addPageBreak();
        $section->addTitle('BAB 3  PANDUAN KEPALA PROGRAM STUDI (KAPRODI)', 1);

        $section->addTitle('3.1  Login sebagai Kaprodi', 2);
        $section->addText(
            'Gunakan email dan password akun Kaprodi yang telah diberikan oleh Admin. '
            . 'Setelah login, Anda akan diarahkan ke halaman Dashboard Kaprodi.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('3.2  Dashboard', 2);
        $section->addText(
            'Dashboard menampilkan ringkasan jumlah pengajuan yang menunggu tindakan Kaprodi, '
            . 'meliputi judul skripsi, seminar proposal, dan sidang skripsi yang perlu '
            . 'disetujui atau ditolak.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('3.3  Antrian Akademik', 2);
        $section->addText(
            'Halaman ini merupakan pusat kerja Kaprodi untuk menangani persetujuan akademik.',
            $fontBody,
            $bodyStyle
        );

        $section->addText('Persetujuan Judul Skripsi:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Buka tab Judul Skripsi pada halaman Antrian Akademik.', $fontBody, 1);
        $this->addNumbered($section, 'Klik Detail untuk memeriksa judul, latar belakang, dan berkas yang diteruskan oleh Admin.', $fontBody, 2);
        $this->addNumbered($section, 'Jika disetujui: klik Setujui, kemudian tetapkan Dosen Pembimbing 1 dan Dosen Pembimbing 2.', $fontBody, 3);
        $this->addNumbered($section, 'Jika ditolak: klik Tolak dan isi alasan penolakan yang akan diterima oleh mahasiswa.', $fontBody, 4);
        $section->addTextBreak(1);

        $section->addText('Persetujuan Seminar Proposal:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Buka tab Seminar Proposal.', $fontBody, 1);
        $this->addNumbered($section, 'Periksa berkas syarat yang diunggah mahasiswa.', $fontBody, 2);
        $this->addNumbered($section, 'Jika disetujui: klik Setujui, kemudian tetapkan Dosen Penguji 1 dan Dosen Penguji 2.', $fontBody, 3);
        $this->addNumbered($section, 'Jika ditolak: klik Tolak dan isi alasan penolakan.', $fontBody, 4);
        $section->addTextBreak(1);

        $section->addText('Persetujuan Sidang Skripsi:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Buka tab Sidang Skripsi.', $fontBody, 1);
        $this->addNumbered($section, 'Periksa 16 berkas persyaratan sidang yang diunggah mahasiswa.', $fontBody, 2);
        $this->addNumbered($section, 'Jika disetujui: klik Setujui, kemudian tetapkan Dosen Penguji 1 dan Dosen Penguji 2.', $fontBody, 3);
        $this->addNumbered($section, 'Jika ditolak: klik Tolak dan isi alasan penolakan.', $fontBody, 4);

        $section->addTitle('3.4  Monitoring Surat', 2);
        $section->addText(
            'Halaman ini menampilkan daftar seluruh surat yang telah diterbitkan untuk '
            . 'mahasiswa di bawah program studi yang bersangkutan. Kaprodi dapat memantau '
            . 'status masing-masing surat (Menunggu, Selesai, atau Ditolak).',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('3.5  Rasio Dosen', 2);
        $section->addText(
            'Halaman Rasio Dosen menampilkan jumlah mahasiswa bimbingan aktif dan yang telah '
            . 'selesai untuk setiap dosen. Tersedia filter berdasarkan tahun dan bulan untuk '
            . 'menyesuaikan rentang data yang ditampilkan.',
            $fontBody,
            $bodyStyle
        );
        $this->addBullet($section, 'Bimbingan Aktif: jumlah mahasiswa yang masih dalam proses bimbingan.', $fontBody);
        $this->addBullet($section, 'Bimbingan Selesai: jumlah mahasiswa yang telah menyelesaikan sidang skripsi.', $fontBody);

        // ════════════════════════════════════════════════════════════════════
        // BAB 4 — PANDUAN MAHASISWA
        // ════════════════════════════════════════════════════════════════════
        $section->addPageBreak();
        $section->addTitle('BAB 4  PANDUAN MAHASISWA', 1);

        $section->addTitle('4.1  Login', 2);
        $section->addText(
            'Mahasiswa dapat masuk ke sistem menggunakan salah satu dari dua cara:',
            $fontBody,
            $bodyStyle
        );
        $this->addBullet($section, 'Email: masukkan alamat email yang terdaftar di sistem.', $fontBody);
        $this->addBullet($section, 'NIM: masukkan Nomor Induk Mahasiswa sebagai identitas pengganti email.', $fontBody);
        $section->addText(
            'Masukkan password kemudian klik Masuk.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.2  Ganti Password (Login Pertama)', 2);
        $section->addText(
            'Pada login pertama kali, sistem akan mengarahkan mahasiswa ke halaman Ganti '
            . 'Password. Mahasiswa wajib menetapkan password baru sebelum dapat menggunakan '
            . 'fitur sistem. Password baru minimal 8 karakter.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.3  Pengajuan Judul Skripsi', 2);
        $this->addNumbered($section, 'Navigasi ke menu Pengajuan Judul Skripsi.', $fontBody, 1);
        $this->addNumbered($section, 'Isi formulir: judul skripsi, bidang kajian, latar belakang singkat, dan metode penelitian.', $fontBody, 2);
        $this->addNumbered($section, 'Unggah berkas persyaratan (proposal awal, lembar persetujuan, dll.) sesuai ketentuan prodi.', $fontBody, 3);
        $this->addNumbered($section, 'Klik Ajukan untuk mengirimkan pengajuan.', $fontBody, 4);
        $section->addTextBreak(1);
        $section->addText(
            'Pantau status pengajuan di halaman Riwayat Pengajuan. Jika status adalah '
            . 'Revisi Diperlukan, mahasiswa dapat membuka detail pengajuan, memperbaiki data '
            . 'atau berkas, lalu mengajukan kembali.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.4  Pengajuan Surat', 2);
        $section->addText(
            'Tersedia lima jenis surat yang dapat diajukan mahasiswa:',
            $fontBody,
            $bodyStyle
        );

        $suratTypes = [
            ['Surat Aktif Kuliah',         'Digunakan untuk membuktikan status aktif sebagai mahasiswa.'],
            ['Surat Izin Magang',           'Permohonan izin mengikuti kegiatan magang di instansi tertentu.'],
            ['Surat Rekomendasi Magang',    'Surat rekomendasi resmi dari program studi untuk kegiatan magang.'],
            ['Surat Izin Penelitian',       'Permohonan izin melaksanakan penelitian di lapangan atau instansi.'],
            ['Surat Keluar Program Studi',  'Pengajuan pindah atau keluar dari program studi.'],
        ];
        $table2 = $section->addTable($tableStyle);
        $table2->addRow();
        $table2->addCell(3000, $headerCell)->addText('Jenis Surat', $headerFont);
        $table2->addCell(6000, $headerCell)->addText('Keterangan', $headerFont);
        foreach ($suratTypes as [$jenis, $ket]) {
            $table2->addRow();
            $table2->addCell(3000)->addText($jenis, $fontBody);
            $table2->addCell(6000)->addText($ket, $fontBody);
        }
        $section->addTextBreak(1);

        $section->addText('Langkah pengajuan surat:', $fontBold, ['spaceAfter' => 60]);
        $this->addNumbered($section, 'Buka menu Pengajuan Surat, kemudian pilih jenis surat.', $fontBody, 1);
        $this->addNumbered($section, 'Isi formulir sesuai kebutuhan surat yang dipilih.', $fontBody, 2);
        $this->addNumbered($section, 'Klik Ajukan untuk mengirimkan permohonan.', $fontBody, 3);
        $this->addNumbered($section, 'Pantau status di halaman Riwayat Pengajuan.', $fontBody, 4);
        $this->addNumbered($section, 'Setelah status Selesai, unduh surat melalui tombol Download Surat.', $fontBody, 5);

        $section->addTitle('4.5  Pengajuan Seminar Proposal', 2);
        $section->addText(
            'Mahasiswa dapat mengajukan Seminar Proposal setelah judul skripsi mendapat '
            . 'persetujuan dari Kaprodi.',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Navigasi ke menu Pengajuan Seminar Proposal.', $fontBody, 1);
        $this->addNumbered($section, 'Isi data rencana seminar (tanggal rencana, tempat, keterangan).', $fontBody, 2);
        $this->addNumbered($section, 'Unggah berkas persyaratan seminar sesuai ketentuan program studi.', $fontBody, 3);
        $this->addNumbered($section, 'Klik Ajukan.', $fontBody, 4);
        $section->addText(
            'Pengajuan akan masuk ke antrian Admin untuk verifikasi berkas, kemudian '
            . 'diteruskan ke Kaprodi untuk persetujuan dan penetapan penguji.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.6  Pengajuan Sidang Skripsi', 2);
        $section->addText(
            'Pengajuan Sidang Skripsi hanya dapat dilakukan setelah mahasiswa menyelesaikan '
            . 'Seminar Proposal. Mahasiswa wajib melengkapi 16 berkas persyaratan sidang.',
            $fontBody,
            $bodyStyle
        );
        $this->addNumbered($section, 'Navigasi ke menu Pengajuan Sidang Skripsi.', $fontBody, 1);
        $this->addNumbered($section, 'Isi data rencana sidang dan unggah seluruh 16 berkas persyaratan.', $fontBody, 2);
        $this->addNumbered($section, 'Klik Ajukan.', $fontBody, 3);
        $section->addText(
            'Pengajuan akan diverifikasi oleh Admin, kemudian disetujui dan dijadwalkan '
            . 'oleh Kaprodi.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.7  Riwayat Pengajuan', 2);
        $section->addText(
            'Halaman Riwayat Pengajuan menampilkan seluruh riwayat pengajuan mahasiswa '
            . 'beserta status terkininya.',
            $fontBody,
            $bodyStyle
        );
        $this->addBullet($section, 'Menunggu: pengajuan telah dikirim dan menunggu pemrosesan Admin atau Kaprodi.', $fontBody);
        $this->addBullet($section, 'Diproses: sedang dalam tahap verifikasi atau persetujuan.', $fontBody);
        $this->addBullet($section, 'Selesai: pengajuan telah disetujui dan surat/berkas dapat diunduh.', $fontBody);
        $this->addBullet($section, 'Ditolak: pengajuan ditolak beserta alasan yang diberikan.', $fontBody);
        $section->addText(
            'Mahasiswa dapat mengunduh surat (Download Surat) dan berkas post-sidang '
            . '(Download Berkas) melalui halaman ini setelah status pengajuan menjadi Selesai.',
            $fontBody,
            $bodyStyle
        );

        $section->addTitle('4.8  Profil dan Ganti Password', 2);
        $section->addText(
            'Navigasi ke menu Profil untuk melihat dan memperbarui data diri. Mahasiswa '
            . 'dapat mengganti password kapan saja melalui menu Ganti Password di halaman '
            . 'profil. Masukkan password lama, password baru, dan konfirmasi password baru, '
            . 'kemudian klik Simpan.',
            $fontBody,
            $bodyStyle
        );

        // ════════════════════════════════════════════════════════════════════
        // LAMPIRAN — PARAMETER TEMPLATE SURAT
        // ════════════════════════════════════════════════════════════════════
        $section->addPageBreak();
        $section->addTitle('LAMPIRAN — PARAMETER TEMPLATE SURAT', 1);
        $section->addText(
            'Berikut adalah daftar placeholder yang dapat digunakan dalam template surat '
            . '(.docx). Setiap placeholder ditulis dalam format ${nama_placeholder} di dalam '
            . 'dokumen template.',
            $fontBody,
            $bodyStyle
        );
        $section->addTextBreak(1);

        $placeholders = [
            // Nomor surat
            ['nomor_surat',       'Nomor surat lengkap (kompatibilitas mundur)'],
            ['nomor_urut',        'Nomor urut surat'],
            ['kode_institusi',    'Kode institusi (dari Pengaturan Sistem)'],
            ['kode_prodi',        'Kode program studi (dari Pengaturan Sistem)'],
            ['bulan_surat',       'Bulan pembuatan surat dalam angka (01–12)'],
            ['nama_bulan_surat',  'Bulan pembuatan surat dalam teks (Januari–Desember)'],
            ['tahun_surat',       'Tahun pembuatan surat (contoh: 2026)'],
            // Universal
            ['tanggal_surat',     'Tanggal pembuatan surat (format: D MMMM Y)'],
            ['nama_mahasiswa',    'Nama lengkap mahasiswa'],
            ['nim',               'Nomor Induk Mahasiswa'],
            ['angkatan',          'Tahun angkatan mahasiswa'],
            ['alamat_mahasiswa',  'Alamat tempat tinggal mahasiswa'],
            ['nama_kaprodi',      'Nama Kepala Program Studi (dari Pengaturan)'],
            ['nip_kaprodi',       'NIP Kepala Program Studi (dari Pengaturan)'],
            ['nama_dekan',        'Nama Dekan (dari Pengaturan)'],
            ['nip_dekan',         'NIP Dekan (dari Pengaturan)'],
            // Institusi
            ['nama_prodi',        'Nama Program Studi'],
            ['nama_fakultas',     'Nama Fakultas'],
            ['nama_universitas',  'Nama Universitas'],
            ['alamat_prodi',      'Alamat kantor Program Studi'],
            ['telepon_prodi',     'Nomor telepon Program Studi'],
            ['email_prodi',       'Alamat email Program Studi'],
            ['kota_prodi',        'Kota lokasi Program Studi'],
            // Kalender akademik
            ['semester_aktif',    'Semester yang sedang berjalan (dari Pengaturan)'],
            ['tahun_akademik',    'Tahun akademik aktif (dari Pengaturan)'],
            // Keperluan surat
            ['keperluan',         'Keperluan/tujuan surat aktif kuliah'],
            ['tujuan_instansi',   'Nama instansi tujuan surat'],
            // Judul & seminar
            ['judul_skripsi',     'Judul skripsi yang telah disetujui'],
            ['bidang_kajian',     'Bidang kajian/konsentrasi skripsi'],
            ['tanggal_seminar',   'Tanggal pelaksanaan seminar proposal'],
            ['tanggal_sidang',    'Tanggal pelaksanaan sidang skripsi'],
            ['waktu_sidang',      'Waktu (jam) pelaksanaan sidang'],
            ['tempat_sidang',     'Tempat/ruangan pelaksanaan sidang'],
            // Pembimbing
            ['nama_pembimbing',   'Nama Dosen Pembimbing (alias pembimbing_1)'],
            ['nip_pembimbing',    'NIP Dosen Pembimbing (alias pembimbing_1)'],
            ['nama_pembimbing_1', 'Nama Dosen Pembimbing 1'],
            ['nip_pembimbing_1',  'NIP Dosen Pembimbing 1'],
            ['nama_pembimbing_2', 'Nama Dosen Pembimbing 2'],
            ['nip_pembimbing_2',  'NIP Dosen Pembimbing 2'],
            // Penguji
            ['nama_penguji',      'Nama Dosen Penguji (alias penguji_1)'],
            ['nip_penguji',       'NIP Dosen Penguji (alias penguji_1)'],
            ['nama_penguji_1',    'Nama Dosen Penguji 1'],
            ['nip_penguji_1',     'NIP Dosen Penguji 1'],
            ['nama_penguji_2',    'Nama Dosen Penguji 2'],
            ['nip_penguji_2',     'NIP Dosen Penguji 2'],
            // Magang & penelitian
            ['nama_instansi',     'Nama instansi tempat magang/penelitian'],
            ['alamat_instansi',   'Alamat instansi tempat magang/penelitian'],
            ['tanggal_mulai',     'Tanggal mulai kegiatan (format: D MMMM Y)'],
            ['tanggal_selesai',   'Tanggal selesai kegiatan (format: D MMMM Y)'],
            ['judul_penelitian',  'Judul penelitian (untuk surat izin penelitian)'],
            ['bidang_penelitian', 'Bidang penelitian'],
        ];

        $table3 = $section->addTable($tableStyle);
        $table3->addRow();
        $table3->addCell(3000, $headerCell)->addText('Placeholder', $headerFont);
        $table3->addCell(6000, $headerCell)->addText('Keterangan', $headerFont);
        foreach ($placeholders as [$key, $desc]) {
            $table3->addRow();
            $table3->addCell(3000)->addText('${' . $key . '}', ['name' => 'Courier New', 'size' => 10]);
            $table3->addCell(6000)->addText($desc, $fontBody);
        }

        // ── Simpan file ───────────────────────────────────────────────────────
        $outputDir = Storage::disk('private')->path('manual');
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        $outputPath = $outputDir . DIRECTORY_SEPARATOR . 'manual-book.docx';

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($outputPath);

        $this->info("✓ Manual book berhasil dibuat: {$outputPath}");

        return self::SUCCESS;
    }

    /**
     * Tambahkan baris bullet sederhana.
     */
    private function addBullet($section, string $text, array $font): void
    {
        $section->addListItem($text, 0, $font, 'listBullet');
    }

    /**
     * Tambahkan item bernomor (simulasi dengan teks manual).
     */
    private function addNumbered($section, string $text, array $font, int $num): void
    {
        $section->addText("{$num}. {$text}", $font, ['spaceAfter' => 80, 'indent' => 360]);
    }
}
