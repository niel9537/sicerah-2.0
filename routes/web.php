<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluasiImportController;
use App\Http\Controllers\EvaluasiRenjaController;
use App\Http\Controllers\IndikatorController;
use App\Http\Controllers\IndikatorImportController;
use App\Http\Controllers\JdihController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LkpjController;
use App\Http\Controllers\OpdController;
use App\Http\Controllers\PasadaController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\PilotDataAdminController;
use App\Http\Controllers\PilotDataController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\PublicIndikatorController;
use App\Http\Controllers\RealisasiKinerjaController;
use App\Http\Controllers\StrukturImportController;
use App\Http\Controllers\SubKegiatanController;
use App\Http\Controllers\TargetTahunanController;
use App\Http\Controllers\UrusanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

/* ---------------- Publik (tanpa login) ---------------- */
// Landing page menggantikan redirect langsung ke /dashboard: menampilkan
// capaian IKU, dasbor kinerja ringkas, indikator makro daerah, JDIH, dan
// profil Bappelitbangda kepada siapa saja tanpa perlu masuk ke sistem.
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::middleware(['auth','role:super_admin,admin_bappeda,operator_opd'])->prefix('dashboard/dokumen-evaluasi')->name('quarterly.')->controller(\App\Http\Controllers\QuarterlyReportController::class)->group(function(){
    Route::get('/','index')->name('index');
    Route::post('/','store')->name('store');
    Route::get('/{document}','show')->name('show');
    Route::post('/{document}/kirim','submit')->name('submit');
    Route::get('/{document}/pdf','pdf')->name('pdf');
    Route::get('/{document}/lembar-kerja','worksheet')->name('worksheet');
    Route::put('/{document}/lembar-kerja','saveWorksheet')->name('worksheet.save');
    Route::get('/{document}/export/{format}','export')->whereIn('format',['xlsx','pdf','docx'])->name('export');
});
Route::get('/beranda/publikasi-eksternal', [LandingController::class, 'externalPublications'])->name('landing.external-publications');
Route::get('/spasial/pojok-warga', [\App\Http\Controllers\CitizenProposalController::class, 'index'])->name('citizen.index');
Route::post('/spasial/pojok-warga', [\App\Http\Controllers\CitizenProposalController::class, 'store'])->middleware('throttle:5,60')->name('citizen.store');
Route::get('/spasial/pojok-warga/{proposal}', [\App\Http\Controllers\CitizenProposalController::class, 'show'])->whereNumber('proposal')->name('citizen.show');
Route::get('/spasial/pojok-warga/{proposal}/foto', [\App\Http\Controllers\CitizenProposalController::class, 'photo'])->whereNumber('proposal')->name('citizen.photo');
Route::post('/spasial/pojok-warga/{proposal}/komentar', [\App\Http\Controllers\CitizenProposalController::class, 'comment'])->middleware('throttle:10,60')->whereNumber('proposal')->name('citizen.comment');
Route::post('/api/asisten-indikator', \App\Http\Controllers\IndicatorAssistantController::class)
    ->middleware('throttle:10,1')->name('indikator.assistant');
Route::get('/rpjmd/visi-misi', [\App\Http\Controllers\RpjmdContentController::class, 'show'])->name('publik.rpjmd');
Route::get('/rpjmd/indikator/{indikator}', [\App\Http\Controllers\RpjmdContentController::class, 'indicator'])->whereNumber('indikator')->name('publik.rpjmd.indikator');
Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
Route::get('/api/cuaca/nias-barat', \App\Http\Controllers\WeatherController::class)->name('weather.nias-barat');
Route::get('/indikator-publik', [PublicIndikatorController::class, 'index'])->name('indikator.publik');
Route::get('/kinerja/si-pintar', \App\Http\Controllers\PlanningAnalysisController::class)->name('kinerja.analisis');
require __DIR__.'/webgis.php';
Route::get('/bps', [\App\Http\Controllers\BpsController::class, 'index'])->name('bps.index');
Route::get('/konvergensi-stunting', [\App\Http\Controllers\KonvergensiController::class, 'index'])->name('konvergensi.index');
Route::get('/api/konvergensi-stunting/ringkasan', [\App\Http\Controllers\KonvergensiController::class, 'summary'])->name('konvergensi.summary');
Route::get('/bps/tabel/{id}', [\App\Http\Controllers\BpsController::class, 'table'])->whereNumber('id')->name('bps.table');

Route::view('/struktur-hierarki', 'public.struktur')->name('publik.struktur');
Route::get('/kinerja/iku-opd', [PublicIndikatorController::class, 'opd'])->name('publik.iku-opd');
Route::get('/publikasi', [\App\Http\Controllers\PublicationController::class, 'index'])->name('publik.publikasi');
Route::get('/publikasi/sinkronisasi-pembangunan', \App\Http\Controllers\DevelopmentSynchronizationController::class)->name('publik.sinkronisasi');
Route::get('/publikasi/data-pasada', [PasadaController::class, 'index'])->name('pasada.index');
Route::get('/publikasi/data-pasada/{wilayah}/tabel/{id}', [PasadaController::class, 'table'])
    ->whereIn('wilayah', ['nias-barat', 'sumut'])->whereNumber('id')->name('pasada.table');
Route::get('/publikasi/data-pilot', [\App\Http\Controllers\PilotCascadeController::class, 'index'])->name('pilot.public.index');
Route::get('/publikasi/data-pilot/katalog', [PilotDataController::class, 'index'])->name('pilot.public.catalog');
Route::get('/publikasi/data-pilot/cascade/children', [\App\Http\Controllers\PilotCascadeController::class, 'children'])->name('pilot.cascade.children');
Route::get('/publikasi/data-pilot/cascade/detail', [\App\Http\Controllers\PilotCascadeController::class, 'detail'])->name('pilot.cascade.detail');
Route::get('/publikasi/data-pilot/rekaman/{record}', [PilotDataController::class, 'detail'])->name('pilot.public.detail');
Route::get('/publikasi/data-pilot/unduh/{format}', [PilotDataController::class, 'export'])
    ->whereIn('format', ['csv', 'json'])->name('pilot.public.export');
Route::get('/publikasi/{publication}', [\App\Http\Controllers\PublicationController::class, 'show'])->name('publik.publikasi.show');
Route::middleware(['auth', 'role:super_admin,admin_bappeda'])->prefix('dashboard/cms')->name('cms.')->group(function () {
    Route::get('/pojok-warga', [\App\Http\Controllers\CitizenProposalAdminController::class, 'index'])->name('citizen.index');
    Route::patch('/pojok-warga/usulan/{proposal}', [\App\Http\Controllers\CitizenProposalAdminController::class, 'proposal'])->name('citizen.proposal');
    Route::patch('/pojok-warga/komentar/{comment}', [\App\Http\Controllers\CitizenProposalAdminController::class, 'comment'])->name('citizen.comment');
});
Route::middleware(['auth', 'role:super_admin,admin_bappeda,operator_opd'])->prefix('dashboard/cms/renja')->name('cms.renja.')->group(function () {
    Route::get('/', [\App\Http\Controllers\RenjaDocumentController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\RenjaDocumentController::class, 'store'])->name('store');
    Route::get('/{document}/edit', [\App\Http\Controllers\RenjaDocumentController::class, 'edit'])->name('edit');
    Route::put('/{document}', [\App\Http\Controllers\RenjaDocumentController::class, 'update'])->name('update');
    Route::get('/{document}/preview', [\App\Http\Controllers\RenjaDocumentController::class, 'preview'])->name('preview');
    Route::get('/{document}/export/{format}', [\App\Http\Controllers\RenjaDocumentController::class, 'export'])->whereIn('format', ['docx', 'pdf'])->name('export');
});
Route::middleware(['auth', 'role:super_admin'])->prefix('dashboard/cms')->name('cms.')->group(function () {
    Route::get('/beranda-perencanaan', [\App\Http\Controllers\PlanningPublicContentController::class, 'edit'])->name('planning.edit');
    Route::put('/beranda-perencanaan', [\App\Http\Controllers\PlanningPublicContentController::class, 'update'])->name('planning.update');
    Route::get('/rpjmd', [\App\Http\Controllers\RpjmdContentController::class, 'edit'])->name('rpjmd.edit');
    Route::put('/rpjmd', [\App\Http\Controllers\RpjmdContentController::class, 'update'])->name('rpjmd.update');
    Route::resource('publications', \App\Http\Controllers\PublicationAdminController::class)->except('show');
    Route::get('/data-pasada', [PasadaController::class, 'admin'])->name('pasada.index');
    Route::post('/data-pasada', [PasadaController::class, 'refresh'])->name('pasada.refresh');
    Route::get('/data-pilot', [PilotDataAdminController::class, 'index'])->name('pilot.index');
    Route::get('/data-pilot/{record}', [PilotDataAdminController::class, 'show'])->name('pilot.show');
    Route::patch('/data-pilot/{record}', [PilotDataAdminController::class, 'update'])->name('pilot.update');
});

Route::prefix('jdih')->name('jdih.')->group(function () {
    Route::get('/', [JdihController::class, 'index'])->name('index');
});

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    foreach (['documents', 'evaluation', 'reports', 'data'] as $section) {
        Route::get('/perencanaan/menu/'.$section, function () use ($section) {
            return view('planning.section', ['section' => config('planning_navigation.'.$section)]);
        })->middleware($section === 'data'
            ? 'role:super_admin,admin_bappeda'
            : 'role:super_admin,admin_bappeda,verifikator,operator_opd,pimpinan')
            ->name('planning.'.$section);
    }
    Route::get('/perencanaan', [\App\Http\Controllers\PlanningRegisterController::class, 'index'])
        ->middleware('role:super_admin,admin_bappeda,verifikator,operator_opd,pimpinan')->name('planning.index');

    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /* ---------------- Master Data ---------------- */
    Route::middleware('role:super_admin,admin_bappeda')->group(function () {
        Route::prefix('dashboard/perencanaan/impor')->name('planning.import.')->group(function () {
            Route::get('/', [\App\Http\Controllers\PlanningImportController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\PlanningImportController::class, 'store'])->name('store');
            Route::get('/{document}', [\App\Http\Controllers\PlanningImportController::class, 'show'])->whereNumber('document')->name('show');
            Route::get('/baris/{row}', [\App\Http\Controllers\PlanningImportController::class, 'row'])->whereNumber('row')->name('row');
        });
        Route::patch('/dashboard/perencanaan/indikator/{indicator}', [\App\Http\Controllers\PlanningImportController::class, 'updateIndicator'])
            ->whereNumber('indicator')->name('planning.indicator.update');
        Route::post('/dashboard/perencanaan/indikator/{indicator}/pemetaan', [\App\Http\Controllers\PlanningImportController::class, 'mapIndicator'])
            ->whereNumber('indicator')->name('planning.indicator.map');
        Route::resource('opd', OpdController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('urusan', UrusanController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('program', ProgramController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('kegiatan', KegiatanController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('subkegiatan', SubKegiatanController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('target-tahunan', TargetTahunanController::class)->only(['index', 'store', 'update', 'destroy']);

        // Impor/ekspor massal struktur Urusan → Program → Kegiatan → Sub Kegiatan lewat Excel
        Route::prefix('struktur/import')->name('struktur.import.')->group(function () {
            Route::get('/', [StrukturImportController::class, 'form'])->name('form');
            Route::get('/template', [StrukturImportController::class, 'template'])->name('template');
            Route::post('/', [StrukturImportController::class, 'import'])->name('store');
        });

        Route::resource('periode', PeriodeController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/periode/{periode}/toggle', [PeriodeController::class, 'toggleStatus'])->name('periode.toggle');

        Route::resource('user', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/audit', fn () => view('placeholder', ['title' => 'Audit Log']))->name('audit.index');

        /* ---------------- Indikator (IKU/IKK/IKD) ---------------- */
        Route::get('/rpjmd', [\App\Http\Controllers\RpjmdController::class, 'index'])->name('rpjmd.index');
        Route::resource('indikator', IndikatorController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/indikator/{indikator}/kelola', [IndikatorController::class, 'kelola'])->name('indikator.kelola');
        Route::post('/indikator/{indikator}/kelola/{tahun}/target', [IndikatorController::class, 'simpanTarget'])
            ->whereNumber('tahun')->name('indikator.target.simpan');
    Route::post('/indikator/{indikator}/kelola/{tahun}/{triwulan}/target', [IndikatorController::class, 'simpanTarget'])
        ->whereNumber('tahun')->where('triwulan', '[1-4]')->name('indikator.target.triwulan');
        Route::post('/indikator/{indikator}/kelola/{tahun}/{triwulan}/realisasi', [IndikatorController::class, 'simpanRealisasi'])
        ->whereNumber('tahun')->where('triwulan', '[0-4]')->name('indikator.realisasi.simpan');

        // Impor/ekspor massal target & realisasi indikator lewat Excel
        Route::get('/indikator/import', [IndikatorImportController::class, 'form'])->name('indikator.import.form');
        Route::get('/indikator/import/template', [IndikatorImportController::class, 'template'])->name('indikator.import.template');
        Route::post('/indikator/import', [IndikatorImportController::class, 'import'])->name('indikator.import.store');
        Route::post('/indikator/import/bank-data', [IndikatorImportController::class, 'importBankData'])->name('indikator.import.bank-data');

        Route::redirect('/webgis-admin', '/dashboard/webgis/kelola');

    });

    /* ---------------- LKPJ (Operator OPD miliknya sendiri, Admin semua) ---------------- */
    Route::middleware('role:operator_opd,admin_bappeda,super_admin')->group(function () {
        Route::resource('lkpj', LkpjController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    /* ---------------- Evaluasi Renja ---------------- */
    Route::middleware('role:operator_opd,admin_bappeda,super_admin')->prefix('evaluasi')->name('evaluasi.')->group(function () {
        Route::get('/', [EvaluasiRenjaController::class, 'index'])->name('index');
        Route::get('/pilih', [EvaluasiRenjaController::class, 'pilih'])->name('pilih');
        Route::get('/kelola/{subkegiatan}/{tahun}', [EvaluasiRenjaController::class, 'kelola'])
            ->whereNumber('tahun')->name('kelola');
        Route::post('/kelola/{subkegiatan}/{tahun}/{triwulan}/simpan', [EvaluasiRenjaController::class, 'simpanTriwulan'])
            ->whereNumber('tahun')->where('triwulan', '[1-4]')->name('simpan');
        Route::patch('/kelola/{subkegiatan}/{tahun}/{triwulan}/ajukan', [EvaluasiRenjaController::class, 'ajukanTriwulan'])
            ->whereNumber('tahun')->where('triwulan', '[1-4]')->name('ajukan');
        Route::delete('/kelola/{subkegiatan}/{tahun}/{triwulan}', [EvaluasiRenjaController::class, 'hapusTriwulan'])
            ->whereNumber('tahun')->where('triwulan', '[1-4]')->name('hapus');

        // Impor/ekspor massal evaluasi renja lewat Excel — sengaja dibatasi admin saja
        // (bukan operator_opd) karena impor tidak menerapkan pembatasan kepemilikan OPD
        // per baris seperti alur input manual.
        Route::middleware('role:super_admin,admin_bappeda')->prefix('import')->name('import.')->group(function () {
            Route::get('/', [EvaluasiImportController::class, 'form'])->name('form');
            Route::get('/template', [EvaluasiImportController::class, 'template'])->name('template');
            Route::post('/', [EvaluasiImportController::class, 'import'])->name('store');
        });
    });

    /* ---------------- Verifikasi ---------------- */
    Route::middleware('role:verifikator,admin_bappeda,super_admin')->prefix('verifikasi')->name('verifikasi.')->group(function () {
        Route::get('/', [VerifikasiController::class, 'index'])->name('index');
        Route::get('/{evaluasi}', [VerifikasiController::class, 'show'])->name('show');
        Route::patch('/{evaluasi}/approve', [VerifikasiController::class, 'approve'])->name('approve');
        Route::patch('/{evaluasi}/reject', [VerifikasiController::class, 'reject'])->name('reject');
    });

    Route::get('/emonev-prosn-2026', [\App\Http\Controllers\ProsnController::class, 'index'])->name('prosn.index');
    Route::middleware('role:inspektorat')->group(function () {
        Route::get('/emonev-prosn-2026/{prosn}/validasi', [\App\Http\Controllers\ProsnController::class, 'validasi'])->name('prosn.validasi');
        Route::post('/emonev-prosn-2026/{prosn}/validasi', [\App\Http\Controllers\ProsnController::class, 'validateItem'])->name('prosn.validate');
    });
    Route::get('/emonev-prosn-2026/export', [\App\Http\Controllers\ProsnController::class, 'export'])->name('prosn.export');
    Route::middleware('role:super_admin,admin_bappeda')->group(function () {
        Route::get('/emonev-prosn-2026/{prosn}/edit', [\App\Http\Controllers\ProsnController::class, 'edit'])->name('prosn.edit');
        Route::put('/emonev-prosn-2026/{prosn}', [\App\Http\Controllers\ProsnController::class, 'update'])->name('prosn.update');
    });

    /* ---------------- Realisasi Kinerja (semua role, read-only) ---------------- */
    Route::get('/realisasi', [RealisasiKinerjaController::class, 'index'])->name('realisasi.index');

    Route::prefix('form81')->name('form81.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Form81Controller::class, 'index'])->name('index');
    Route::get('/export/excel', [\App\Http\Controllers\Form81Controller::class, 'exportExcel'])->name('excel');
    Route::get('/export/pdf', [\App\Http\Controllers\Form81Controller::class, 'exportPdf'])->name('pdf');
});
});

require __DIR__.'/auth.php';
require __DIR__.'/rad.php';
