<?php

use App\Http\Controllers\Auth\SsoAuthController;
use App\Http\Controllers\Dosen\BimbinganController as DosenBimbinganController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Dosen\SeminarProposalController as DosenSeminarProposalController;
use App\Http\Controllers\Dosen\SidangAkhirController as DosenSidangAkhirController;
use App\Http\Controllers\Dosen\SidangKelayakanController as DosenSidangKelayakanController;
use App\Http\Controllers\Kaprodi\DashboardController as KaprodiDashboardController;
use App\Http\Controllers\Kaprodi\PlottingController as KaprodiPlottingController;
use App\Http\Controllers\Kaprodi\ScheduleController as KaprodiScheduleController;
use App\Http\Controllers\Kaprodi\YudisiumController as KaprodiYudisiumController;
use App\Http\Controllers\Mahasiswa\AttendanceResumeController;
use App\Http\Controllers\Mahasiswa\BimbinganController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\Mahasiswa\SeminarProposalController;
use App\Http\Controllers\Mahasiswa\SidangAkhirController;
use App\Http\Controllers\Mahasiswa\SidangKelayakanController;
use App\Http\Controllers\Mahasiswa\YudisiumController;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return redirect()->to(SsoService::homeRouteForRole($request->user()->role));
    }

    return redirect()->route('login');
})->name('home');

Route::get('/login', [SsoAuthController::class, 'showLogin'])
    ->name('login');

Route::prefix('auth')->name('sso.')->group(function (): void {
    Route::get('/login', [SsoAuthController::class, 'redirectToSso'])
        ->name('login');

    Route::get('/callback', [SsoAuthController::class, 'callback'])
        ->name('callback');

    Route::post('/dev-login', [SsoAuthController::class, 'devLogin'])
        ->name('dev-login');

    Route::post('/logout', [SsoAuthController::class, 'logout'])
        ->middleware('auth')
        ->name('logout');
});

Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['auth', 'portal.role:mahasiswa'])
    ->group(function (): void {
    Route::get('/beranda', [DashboardController::class, 'beranda'])
        ->name('beranda.alias');

    Route::get('/jadwal-sidang', [DashboardController::class, 'jadwalSidang'])
        ->name('jadwal-sidang');

    Route::get('/bimbingan', [BimbinganController::class, 'index'])
        ->name('bimbingan.index');

    Route::post('/bimbingan', [BimbinganController::class, 'store'])
        ->name('bimbingan.store');

    Route::post('/resume-kehadiran', [AttendanceResumeController::class, 'store'])
        ->name('resume.store');

    Route::get('/resume-kehadiran/template', [AttendanceResumeController::class, 'downloadTemplate'])
        ->name('resume.template');

    Route::get('/seminar-proposal', [SeminarProposalController::class, 'index'])
        ->name('sempro.index');

    Route::post('/seminar-proposal', [SeminarProposalController::class, 'store'])
        ->name('sempro.store');

    Route::post('/seminar-proposal/perbaikan', [SeminarProposalController::class, 'storeRevision'])
        ->name('sempro.revision.store');

    Route::get('/seminar-proposal/dokumen/{type}', [SeminarProposalController::class, 'downloadDocument'])
        ->name('sempro.download');

    Route::get('/sidang-kelayakan', [SidangKelayakanController::class, 'index'])
        ->name('kelayakan.index');

    Route::post('/sidang-kelayakan', [SidangKelayakanController::class, 'store'])
        ->name('kelayakan.store');

    Route::post('/sidang-kelayakan/perbaikan', [SidangKelayakanController::class, 'storeRevision'])
        ->name('kelayakan.revision.store');

    Route::get('/sidang-kelayakan/dokumen/{type}', [SidangKelayakanController::class, 'downloadDocument'])
        ->name('kelayakan.document');

    Route::get('/sidang-akhir', [SidangAkhirController::class, 'index'])
        ->name('sidang-akhir.index');

    Route::post('/sidang-akhir', [SidangAkhirController::class, 'store'])
        ->name('sidang-akhir.store');

    Route::post('/sidang-akhir/perbaikan', [SidangAkhirController::class, 'storeRevision'])
        ->name('sidang-akhir.revision.store');

    Route::post('/sidang-akhir/ajukan-konfirmasi', [SidangAkhirController::class, 'submitRevisionConfirmation'])
        ->name('sidang-akhir.confirm-revision');

    Route::get('/sidang-akhir/dokumen/{type}', [SidangAkhirController::class, 'downloadDocument'])
        ->name('sidang-akhir.document');

    Route::get('/yudisium', [YudisiumController::class, 'index'])
        ->name('yudisium.index');

    Route::post('/yudisium', [YudisiumController::class, 'store'])
        ->name('yudisium.store');

    Route::get('/yudisium/dokumen/{type}', [YudisiumController::class, 'downloadDocument'])
        ->name('yudisium.document');
});

Route::redirect('/dosen', '/dosen/beranda');

Route::prefix('dosen')
    ->name('dosen.')
    ->middleware(['auth', 'portal.role:dosen,kaprodi'])
    ->group(function (): void {
    Route::get('/beranda', [DosenDashboardController::class, 'beranda'])
        ->name('beranda');

    Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])
        ->name('bimbingan.index');

    Route::get('/bimbingan/{nim}', [DosenBimbinganController::class, 'show'])
        ->name('bimbingan.show');

    Route::post('/bimbingan/{nim}/sesi/{sessionNumber}', [DosenBimbinganController::class, 'reviewSession'])
        ->whereNumber('sessionNumber')
        ->name('bimbingan.session.review');

    Route::post('/bimbingan/{nim}/nilai-d04', [DosenBimbinganController::class, 'storeEvaluation'])
        ->name('bimbingan.d04.store');

    Route::get('/bimbingan/{nim}/kartu-bimbingan', [DosenBimbinganController::class, 'downloadCard'])
        ->name('bimbingan.card.download');

    Route::post('/bimbingan/{nim}/revisi-kelayakan', [DosenBimbinganController::class, 'reviewKelayakanRevision'])
        ->name('bimbingan.kelayakan.review');

    Route::get('/bimbingan/{nim}/revisi-kelayakan/unduh', [DosenBimbinganController::class, 'downloadKelayakanRevision'])
        ->name('bimbingan.kelayakan.download');

    Route::get('/pengujian/seminar-proposal', [DosenSeminarProposalController::class, 'index'])
        ->name('pengujian.sempro.index');

    Route::get('/pengujian/seminar-proposal/{nim}', [DosenSeminarProposalController::class, 'show'])
        ->name('pengujian.sempro.show');

    Route::post('/pengujian/seminar-proposal/{nim}/nilai', [DosenSeminarProposalController::class, 'storeEvaluation'])
        ->name('pengujian.sempro.store');

    Route::post('/pengujian/seminar-proposal/{nim}/verifikasi-revisi', [DosenSeminarProposalController::class, 'verifyRevision'])
        ->name('pengujian.sempro.revision.verify');

    Route::get('/pengujian/seminar-proposal/{nim}/dokumen/{type}', [DosenSeminarProposalController::class, 'downloadDocument'])
        ->name('pengujian.sempro.download');

    Route::get('/pengujian/sidang-kelayakan', [DosenSidangKelayakanController::class, 'index'])
        ->name('pengujian.kelayakan.index');

    Route::get('/pengujian/sidang-kelayakan/{nim}', [DosenSidangKelayakanController::class, 'show'])
        ->name('pengujian.kelayakan.show');

    Route::post('/pengujian/sidang-kelayakan/{nim}/nilai', [DosenSidangKelayakanController::class, 'storeEvaluation'])
        ->name('pengujian.kelayakan.store');

    Route::post('/pengujian/sidang-kelayakan/{nim}/verifikasi-revisi', [DosenSidangKelayakanController::class, 'verifyRevision'])
        ->name('pengujian.kelayakan.revision.verify');

    Route::get('/pengujian/sidang-kelayakan/{nim}/dokumen/{type}', [DosenSidangKelayakanController::class, 'downloadDocument'])
        ->name('pengujian.kelayakan.download');

    Route::get('/pengujian/sidang-akhir', [DosenSidangAkhirController::class, 'index'])
        ->name('pengujian.akhir.index');

    Route::get('/pengujian/sidang-akhir/{nim}', [DosenSidangAkhirController::class, 'show'])
        ->name('pengujian.akhir.show');

    Route::post('/pengujian/sidang-akhir/{nim}/nilai', [DosenSidangAkhirController::class, 'storeEvaluation'])
        ->name('pengujian.akhir.store');

    Route::post('/pengujian/sidang-akhir/{nim}/verifikasi-revisi', [DosenSidangAkhirController::class, 'verifyRevision'])
        ->name('pengujian.akhir.revision.verify');

    Route::get('/pengujian/sidang-akhir/{nim}/dokumen/{type}', [DosenSidangAkhirController::class, 'downloadDocument'])
        ->name('pengujian.akhir.download');
});

Route::redirect('/kaprodi', '/kaprodi/beranda');

Route::prefix('kaprodi')
    ->name('kaprodi.')
    ->middleware(['auth', 'portal.role:kaprodi,staff_kaprodi,admin'])
    ->group(function (): void {
    Route::get('/beranda', [KaprodiDashboardController::class, 'beranda'])
        ->name('beranda');

    Route::get('/plotting', [KaprodiPlottingController::class, 'index'])
        ->name('plotting.index');

    Route::post('/plotting/{stage}/{nim}/verifikasi', [KaprodiPlottingController::class, 'verify'])
        ->name('plotting.verify');

    Route::post('/plotting/{stage}/{nim}/penguji', [KaprodiPlottingController::class, 'assignBoard'])
        ->name('plotting.assign');

    Route::post('/plotting/sempro/{nim}/pembimbing', [KaprodiPlottingController::class, 'assignSupervisors'])
        ->name('plotting.supervisors');

    Route::get('/jadwal', [KaprodiScheduleController::class, 'index'])
        ->name('jadwal.index');

    Route::post('/jadwal', [KaprodiScheduleController::class, 'store'])
        ->name('jadwal.store');

    Route::post('/jadwal/{id}/publikasi', [KaprodiScheduleController::class, 'togglePublish'])
        ->name('jadwal.publish');

    Route::get('/yudisium', [KaprodiYudisiumController::class, 'index'])
        ->name('yudisium.index');

    Route::post('/yudisium/{nim}/sahkan', [KaprodiYudisiumController::class, 'approve'])
        ->name('yudisium.approve');

    Route::get('/yudisium/{nim}/skl', [KaprodiYudisiumController::class, 'downloadSk'])
        ->name('yudisium.skl');
});
