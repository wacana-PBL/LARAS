<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BeritaAcaraController;
use App\Http\Controllers\Dashboard;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\JudulTawaranController;
use App\Http\Controllers\KelulusanController;
use App\Http\Controllers\KonsultasiController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\NeonRealtimeController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PendaftaranSkripsiController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\PlottingDosenPengajuanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\RubrikController;
use App\Http\Controllers\SeminarProposalController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::redirect('/', 'login')->withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
]);

Route::middleware('auth')->group(function () {
    // dashboard
    Route::get('/dashboard', function (Request $request) {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'mahasiswa' => redirect()->route('mahasiswa.dashboard'),
            'dosen' => redirect()->route('dosen.dashboard'),
        };
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/realtime/seal', [NeonRealtimeController::class, 'seal'])->name('neon.realtime.seal');

    Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');

    Route::middleware('Role:mahasiswa')
        ->prefix('mahasiswa')
        ->name('mahasiswa.')
        ->group(function () {

            Route::get('/pengajuan/pembimbing', [PengajuanController::class, 'create'])->name('pengajuan.pembimbing');
            Route::post('/create/pengajuan/pembimbing', [PengajuanController::class, 'store'])->name('create.pengajuan.pembimbing');
            Route::get('/edit/pengajuan/jadwal', [PengajuanController::class, 'edit'])->name('edit.pengajuan.jadwal');
            Route::get('/dashboard', [MahasiswaController::class, 'index'])->name('dashboard');
            Route::get('/bimbingan', [KonsultasiController::class, 'studentIndex'])->name('bimbingan');
            Route::post('/logbook', [KonsultasiController::class, 'store'])->name('logbook.store');
            Route::patch('/logbook/{konsultasi}', [KonsultasiController::class, 'update'])->name('logbook.update');
            Route::get('/logbook/{konsultasi}/draft', [KonsultasiController::class, 'download'])->name('logbook.download');
            Route::post('/skripsi-final', [KelulusanController::class, 'store'])->name('skripsi-final.store');
            Route::get('/dokumen/{dokumen}/unduh', [KelulusanController::class, 'download'])->name('dokumen.unduh');
            Route::get('/jadwal', [JadwalController::class, 'mahasiswaIndex'])->name('jadwal');
            Route::get('/pengajuan', [PengajuanController::class, 'create'])->name('pengajuan');
            Route::get('/pendaftaran/sempro', [SeminarProposalController::class, 'create'])->name('pendaftaran.sempro');
            Route::post('/pendaftaran/sempro', [DokumenController::class, 'store'])->name('pendaftaran.sempro.store');
            Route::get('/pendaftaran/skripsi', [PendaftaranSkripsiController::class, 'create'])->name('pendaftaran.skripsi');
            Route::post('/pendaftaran/skripsi', [PendaftaranSkripsiController::class, 'store'])->name('pendaftaran.skripsi.store');
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');

        });
    Route::middleware('Role:dosen')
        ->prefix('dosen')
        ->name('dosen.')
        ->group(function () {
            Route::get('/dashboard', [DosenController::class, 'dashboard'])->name('dashboard');
            Route::get('/bimbingan', [KonsultasiController::class, 'lecturerIndex'])->name('bimbingan');
            Route::patch('/logbook/{konsultasi}/review', [KonsultasiController::class, 'review'])->name('logbook.review');
            Route::patch('/logbook/{konsultasi}/presensi', [KonsultasiController::class, 'attendance'])->name('logbook.presensi');
            Route::get('/logbook/{konsultasi}/draft', [KonsultasiController::class, 'download'])->name('logbook.download');
            Route::get('/pengajuan', [PengajuanController::class, 'dosenIndex'])->name('pengajuan');
            Route::patch('/pengajuan/{pengajuan}/keputusan', [PengajuanController::class, 'decidePlotting'])->name('pengajuan.keputusan');
            Route::get('/judul-tawaran', [JudulTawaranController::class, 'index'])->name('judul-tawaran');
            Route::post('/judul-tawaran', [JudulTawaranController::class, 'store'])->name('judul-tawaran.store');
            Route::get('/judul-tawaran/{judulTawaran}/ubah', [JudulTawaranController::class, 'edit'])->name('judul-tawaran.edit');
            Route::put('/judul-tawaran/{judulTawaran}', [JudulTawaranController::class, 'update'])->name('judul-tawaran.update');
            Route::patch('/judul-tawaran/{judulTawaran}/status', [JudulTawaranController::class, 'status'])->name('judul-tawaran.status');
            Route::get('/jadwal', [JadwalController::class, 'dosenIndex'])->name('jadwal');
            Route::get('/profil', [ProfileController::class, 'edit'])->name('profil');
            Route::get('/detail-penilaian', [PenilaianController::class, 'index'])->name('detail-penilaian');
            Route::get('/detail-penilaian/{pengajuan?}', [PenilaianController::class, 'detailSempro'])->name('detail-penilaian.form');
            Route::post('/detail-penilaian/{pengajuan}', [PenilaianController::class, 'storeSempro'])->name('detail-penilaian.store');
            Route::get('/pantauan-mahasiswa', [DosenController::class, 'pantauanMahasiswa'])->name('pantauan-mahasiswa');
            Route::get('/penilaian/{pengajuan}', [PenilaianController::class, 'show'])->name('penilaian.show');
            Route::post('/penilaian/{pengajuan}', [PenilaianController::class, 'store'])->name('penilaian.store');
        });
    Route::middleware('Role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', [ProfileController::class, 'index'])->name('dashboard');

            // Ruangan Routes
            Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan');
            Route::get('/create/ruangan/form', [RuanganController::class, 'create'])->name('create.ruangan.form');
            Route::post('/store/ruangan', [RuanganController::class, 'store'])->name('store.ruangan');
            Route::get('/edit/ruangan/{ruangan}', [RuanganController::class, 'show'])->name('edit.ruangan');
            Route::put('/update/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('update.ruangan');
            Route::delete('/delete/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('delete.ruangan');

            // Account Routes
            Route::get('/account', [AccountController::class, 'index'])->name('account');
            Route::post('/store/account', [AccountController::class, 'store'])->name('store.account');
            Route::put('/update/account/{user}', [AccountController::class, 'update'])->name('update.account');
            Route::delete('/delete/account/{user}', [AccountController::class, 'destroy'])->name('delete.account');
            Route::get('/dokumen/{dokumen}', [DokumenController::class, 'show'])->name('dokumen.show');
            Route::patch('/dokumen/{dokumen}/verifikasi', [DokumenController::class, 'verify'])->name('dokumen.verify');
            Route::get('/verifikasi', [PengajuanController::class, 'queue'])->name('verifikasi');
            Route::get('/berita-acara', [BeritaAcaraController::class, 'index'])->name('berita-acara');
            Route::post('/berita-acara/{pengajuan}/draft', [BeritaAcaraController::class, 'draft'])->name('berita-acara.draft');
            Route::post('/berita-acara/{pengajuan}/terbit', [BeritaAcaraController::class, 'publish'])->name('berita-acara.publish');
            Route::get('/berita-acara/{pengajuan}/pratinjau', [BeritaAcaraController::class, 'preview'])->name('berita-acara.preview');
            Route::post('/berita-acara/{pengajuan}/email', [BeritaAcaraController::class, 'kirimEmail'])->name('berita-acara.email');
            Route::get('/berita-acara/{pengajuan}/unduh', [BeritaAcaraController::class, 'download'])->name('berita-acara.download');
            Route::get('/verifikasi/{pengajuan}', [PengajuanController::class, 'detail'])->name('verifikasi.detail');
            Route::patch('/verifikasi/{pengajuan}', [PengajuanController::class, 'decide'])->name('verifikasi.decide');
            Route::patch('/kelulusan/{pengajuan}', [KelulusanController::class, 'tetapkan'])->name('kelulusan.tetapkan');
            Route::patch('/dokumen/{dokumen}/kelulusan', [KelulusanController::class, 'verifikasi'])->name('dokumen.verifikasi');
            Route::get('/dokumen/{dokumen}/unduh', [KelulusanController::class, 'download'])->name('dokumen.unduh');
            Route::get('/plotting', [PlottingDosenPengajuanController::class, 'index'])->name('plotting');
            Route::put('/plotting/{pengajuan}', [PlottingDosenPengajuanController::class, 'update'])->name('plotting.update');
            Route::get('/daftar-dosen', [PlottingDosenPengajuanController::class, 'dosens'])->name('daftar-dosen');
            Route::get('/rubrik', [RubrikController::class, 'index'])->name('rubrik');
            Route::put('/rubrik', [RubrikController::class, 'update'])->name('rubrik.update');

            // Jadwal Routes
            Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
            Route::get('/jadwal/{tanggal}', [JadwalController::class, 'show'])->name('jadwal.bulan');
            // Alamat lama, dipertahankan agar tautan lama tetap jalan.
            Route::redirect('/pengajuan/antrean', '/admin/verifikasi')->name('pengajuan.antrean');
            Route::get('/create/jadwal/form', [JadwalController::class, 'create'])->name('create.jadwal.form');
            Route::post('/store/jadwal', [JadwalController::class, 'store'])->name('store.jadwal');
            Route::get('/edit/jadwal/{jadwal}', [JadwalController::class, 'edit'])->name('edit.jadwal');
            Route::put('/update/jadwal/{jadwal}', [JadwalController::class, 'update'])->name('update.jadwal');
            Route::delete('/delete/jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('delete.jadwal');

            // Dosen Routes
            Route::get('/display/dosen', [DosenController::class, 'index'])->name('dosen');
            Route::get('/create/dosen/form', [DosenController::class, 'create'])->name('create.dosen.form');
            Route::post('/store/dosen', [DosenController::class, 'store'])->name('store.dosen');
            Route::get('/edit/dosen/{dosen}', [DosenController::class, 'edit'])->name('edit.dosen');
            Route::put('/update/dosen/{dosen}', [DosenController::class, 'update'])->name('update.dosen');
            Route::delete('/delete/dosen/{dosen}', [DosenController::class, 'destroy'])->name('delete.dosen');

            // Mahasiswa Routes
            Route::post('/store/mahasiswa', [MahasiswaController::class, 'store'])->name('store.mahasiswa');

        });
});

require __DIR__.'/auth.php';
