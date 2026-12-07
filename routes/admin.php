<?php

use App\Http\Controllers\Admin\AchievementCategoryController;
use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AspirationController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\LetterController;
use App\Http\Controllers\Admin\ManagementController;
use App\Http\Controllers\Admin\MeetingController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\OrganizationContentController;
use App\Http\Controllers\Admin\PartnershipController;
use App\Http\Controllers\Admin\PeriodController;
use App\Http\Controllers\Admin\PositionTierController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HMIF Management System
|--------------------------------------------------------------------------
| Every route is guarded by a permission slug, enforced server-side.
*/

Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // ---------------- B. Manajemen anggota ----------------
    Route::controller(MemberController::class)->prefix('anggota')->name('members.')->group(function () {
        Route::get('/', 'index')->middleware('permission:members.view')->name('index');
        Route::get('/template-import', 'importTemplate')->middleware('permission:members.export')->name('import-template');
        Route::get('/export', 'export')->middleware('permission:members.export')->name('export');
        Route::post('/import', 'import')->middleware('permission:members.export')->name('import');
        Route::get('/create', 'create')->middleware('permission:members.create')->name('create');
        Route::post('/', 'store')->middleware('permission:members.create')->name('store');
        Route::get('{member}', 'show')->middleware('permission:members.view')->name('show');
        Route::get('{member}/edit', 'edit')->middleware('permission:members.update')->name('edit');
        Route::put('{member}', 'update')->middleware('permission:members.update')->name('update');
        Route::delete('{member}', 'destroy')->middleware('permission:members.delete')->name('destroy');
    });

    // ---------------- C. Kepengurusan & periode ----------------
    Route::controller(PeriodController::class)->prefix('periode')->name('periods.')->group(function () {
        Route::get('/', 'index')->middleware('permission:management.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:management.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:management.manage')->name('store');
        Route::get('{period}', 'show')->middleware('permission:management.view')->name('show');
        Route::get('{period}/edit', 'edit')->middleware('permission:management.manage')->name('edit');
        Route::put('{period}', 'update')->middleware('permission:management.manage')->name('update');
        Route::patch('{period}/activate', 'activate')->middleware('permission:management.manage')->name('activate');
        Route::patch('{period}/archive', 'archive')->middleware('permission:management.archive')->name('archive');
        Route::delete('{period}', 'destroy')->middleware('permission:management.manage')->name('destroy');
    });

    Route::controller(ManagementController::class)->prefix('kepengurusan')->name('management.')->group(function () {
        Route::get('/', 'index')->middleware('permission:management.view')->name('index');
        Route::get('/positions/create', 'createPosition')->middleware('permission:management.manage')->name('positions.create');
        Route::post('/positions', 'storePosition')->middleware('permission:management.manage')->name('positions.store');
        Route::get('/positions/{position}/edit', 'editPosition')->middleware('permission:management.manage')->name('positions.edit');
        Route::put('/positions/{position}', 'updatePosition')->middleware('permission:management.manage')->name('positions.update');
        Route::delete('/positions/{position}', 'destroyPosition')->middleware('permission:management.manage')->name('positions.destroy');
        Route::post('/assign', 'assign')->middleware('permission:management.manage')->name('assign');
        Route::delete('/assignments/{assignment}', 'unassign')->middleware('permission:management.manage')->name('unassign');

        Route::controller(PositionTierController::class)->prefix('tiers')->name('tiers.')->group(function () {
            Route::post('/', 'store')->middleware('permission:management.manage')->name('store');
            Route::put('{positionTier}', 'update')->middleware('permission:management.manage')->name('update');
            Route::delete('{positionTier}', 'destroy')->middleware('permission:management.manage')->name('destroy');
        });
    });

    // ---------------- D. Departemen & divisi ----------------
    Route::controller(DepartmentController::class)->prefix('departemen')->name('departments.')->group(function () {
        Route::get('/', 'index')->middleware('permission:departments.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:departments.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:departments.manage')->name('store');
        Route::get('{department}', 'show')->middleware('permission:departments.view')->name('show');
        Route::get('{department}/edit', 'edit')->middleware('permission:departments.manage')->name('edit');
        Route::put('{department}', 'update')->middleware('permission:departments.manage')->name('update');
        Route::delete('{department}', 'destroy')->middleware('permission:departments.manage')->name('destroy');
        Route::post('{department}/divisions', 'storeDivision')->middleware('permission:departments.manage')->name('divisions.store');
        Route::put('/divisions/{division}', 'updateDivision')->middleware('permission:departments.manage')->name('divisions.update');
        Route::delete('/divisions/{division}', 'destroyDivision')->middleware('permission:departments.manage')->name('divisions.destroy');
    });

    // ---------------- E. Program kerja ----------------
    Route::controller(ProgramController::class)->prefix('program-kerja')->name('programs.')->group(function () {
        Route::get('/', 'index')->middleware('permission:programs.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:programs.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:programs.manage')->name('store');
        Route::get('{program}', 'show')->middleware('permission:programs.view')->name('show');
        Route::get('{program}/edit', 'edit')->middleware('permission:programs.manage')->name('edit');
        Route::put('{program}', 'update')->middleware('permission:programs.manage')->name('update');
        Route::patch('{program}/progress', 'progress')->middleware('permission:programs.manage')->name('progress');
        Route::delete('{program}', 'destroy')->middleware('permission:programs.manage')->name('destroy');
        Route::post('{program}/documents', 'storeDocument')->middleware('permission:programs.manage')->name('documents.store');
        Route::get('documents/{document}/unduh', 'downloadDocument')->middleware('permission:programs.view')->name('documents.download');
        Route::delete('documents/{document}', 'destroyDocument')->middleware('permission:programs.manage')->name('documents.destroy');
        Route::post('{program}/reports', 'storeReport')->middleware('permission:programs.report')->name('reports.store');
        Route::get('reports/{report}/unduh', 'downloadReport')->middleware('permission:programs.view')->name('reports.download');
        Route::delete('reports/{report}', 'destroyReport')->middleware('permission:programs.report')->name('reports.destroy');
    });

    // ---------------- F. Tugas (Kanban) ----------------
    Route::controller(TaskController::class)->prefix('tugas')->name('tasks.')->group(function () {
        Route::get('/', 'index')->middleware('permission:tasks.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:tasks.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:tasks.manage')->name('store');
        Route::get('{task}', 'show')->middleware('permission:tasks.view')->name('show');
        Route::get('{task}/edit', 'edit')->middleware('permission:tasks.manage')->name('edit');
        Route::put('{task}', 'update')->middleware('permission:tasks.manage')->name('update');
        Route::patch('{task}/move', 'move')->middleware('permission:tasks.manage')->name('move');
        Route::delete('{task}', 'destroy')->middleware('permission:tasks.manage')->name('destroy');
        Route::post('{task}/comments', 'storeComment')->middleware('permission:tasks.view')->name('comments.store');
        Route::post('{task}/attachments', 'storeAttachment')->middleware('permission:tasks.manage')->name('attachments.store');
        Route::delete('attachments/{attachment}', 'destroyAttachment')->middleware('permission:tasks.manage')->name('attachments.destroy');
        Route::get('attachments/{attachment}/unduh', 'downloadAttachment')->middleware('permission:tasks.view')->name('attachments.download');
    });

    // ---------------- G. Administrasi surat ----------------
    Route::controller(LetterController::class)->prefix('surat')->name('letters.')->group(function () {
        Route::get('/', 'index')->middleware('permission:letters.view')->name('index');
        Route::get('/masuk', 'incoming')->middleware('permission:letters.view')->name('incoming');
        Route::get('/masuk/create', 'createIncoming')->middleware('permission:letters.manage')->name('incoming.create');
        Route::post('/masuk', 'storeIncoming')->middleware('permission:letters.manage')->name('incoming.store');
        Route::get('/masuk/{letter}', 'showIncoming')->middleware('permission:letters.view')->name('incoming.show');
        Route::get('/masuk/{letter}/edit', 'editIncoming')->middleware('permission:letters.manage')->name('incoming.edit');
        Route::put('/masuk/{letter}', 'updateIncoming')->middleware('permission:letters.manage')->name('incoming.update');
        Route::delete('/masuk/{letter}', 'destroyIncoming')->middleware('permission:letters.manage')->name('incoming.destroy');
        Route::post('/masuk/{letter}/disposisi', 'storeDisposition')->middleware('permission:letters.disposition')->name('dispositions.store');
        Route::patch('/disposisi/{disposition}', 'updateDisposition')->middleware('permission:letters.disposition')->name('dispositions.update');

        Route::get('/keluar', 'outgoing')->middleware('permission:letters.view')->name('outgoing');
        Route::get('/keluar/create', 'createOutgoing')->middleware('permission:letters.manage')->name('outgoing.create');
        Route::post('/keluar', 'storeOutgoing')->middleware('permission:letters.manage')->name('outgoing.store');
        Route::get('/keluar/{letter}', 'showOutgoing')->middleware('permission:letters.view')->name('outgoing.show');
        Route::get('/keluar/{letter}/edit', 'editOutgoing')->middleware('permission:letters.manage')->name('outgoing.edit');
        Route::put('/keluar/{letter}', 'updateOutgoing')->middleware('permission:letters.manage')->name('outgoing.update');
        Route::delete('/keluar/{letter}', 'destroyOutgoing')->middleware('permission:letters.manage')->name('outgoing.destroy');
        Route::patch('/keluar/{letter}/status', 'updateOutgoingStatus')->middleware('permission:letters.manage')->name('outgoing.status');
        Route::get('/keluar/{letter}/cetak', 'printOutgoing')->middleware('permission:letters.view')->name('outgoing.print');

        Route::get('/kategori', 'categories')->middleware('permission:letters.manage')->name('categories');
        Route::post('/kategori', 'storeCategory')->middleware('permission:letters.manage')->name('categories.store');
        Route::delete('/kategori/{category}', 'destroyCategory')->middleware('permission:letters.manage')->name('categories.destroy');
    });

    // ---------------- Dokumen ----------------
    Route::controller(DocumentController::class)->prefix('dokumen')->name('documents.')->group(function () {
        Route::get('/', 'index')->middleware('permission:letters.view')->name('index');
        Route::post('/', 'store')->middleware('permission:letters.manage')->name('store');
        Route::get('{document}/unduh', 'download')->middleware('permission:letters.view')->name('download');
        Route::delete('{document}', 'destroy')->middleware('permission:letters.manage')->name('destroy');
    });

    // ---------------- H. Keuangan ----------------
    Route::controller(FinanceController::class)->prefix('keuangan')->name('finance.')->group(function () {
        Route::get('/', 'index')->middleware('permission:finance.view')->name('index');
        Route::get('/transaksi', 'transactions')->middleware('permission:finance.view')->name('transactions');
        Route::get('/transaksi/create', 'createTransaction')->middleware('permission:finance.manage')->name('transactions.create');
        Route::post('/transaksi', 'storeTransaction')->middleware('permission:finance.manage')->name('transactions.store');
        Route::get('/transaksi/{transaction}', 'showTransaction')->middleware('permission:finance.view')->name('transactions.show');
        Route::get('/transaksi/{transaction}/edit', 'editTransaction')->middleware('permission:finance.manage')->name('transactions.edit');
        Route::put('/transaksi/{transaction}', 'updateTransaction')->middleware('permission:finance.manage')->name('transactions.update');
        Route::patch('/transaksi/{transaction}/setujui', 'approveTransaction')->middleware('permission:finance.approve')->name('transactions.approve');
        Route::patch('/transaksi/{transaction}/tolak', 'rejectTransaction')->middleware('permission:finance.approve')->name('transactions.reject');
        Route::delete('/transaksi/{transaction}', 'destroyTransaction')->middleware('permission:finance.manage')->name('transactions.destroy');
        Route::get('/kategori', 'categories')->middleware('permission:finance.manage')->name('categories');
        Route::post('/kategori', 'storeCategory')->middleware('permission:finance.manage')->name('categories.store');
        Route::delete('/kategori/{category}', 'destroyCategory')->middleware('permission:finance.manage')->name('categories.destroy');
        Route::get('/anggaran', 'budgets')->middleware('permission:finance.view')->name('budgets');
        Route::post('/anggaran', 'storeBudget')->middleware('permission:finance.manage')->name('budgets.store');
        Route::delete('/anggaran/{budget}', 'destroyBudget')->middleware('permission:finance.manage')->name('budgets.destroy');
        Route::get('/iuran', 'dues')->middleware('permission:finance.dues')->name('dues');
        Route::post('/iuran/generate', 'generateDues')->middleware('permission:finance.dues')->name('dues.generate');
        Route::patch('/iuran/{due}/bayar', 'recordDue')->middleware('permission:finance.dues')->name('dues.pay');
        Route::get('/laporan/{period?}', 'report')->middleware('permission:finance.view')->name('report');
    });

    // ---------------- I. Kegiatan ----------------
    Route::controller(EventController::class)->prefix('kegiatan')->name('events.')->group(function () {
        Route::get('/', 'index')->middleware('permission:events.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:events.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:events.manage')->name('store');
        Route::get('{event}', 'show')->middleware('permission:events.view')->name('show');
        Route::get('{event}/edit', 'edit')->middleware('permission:events.manage')->name('edit');
        Route::put('{event}', 'update')->middleware('permission:events.manage')->name('update');
        Route::delete('{event}', 'destroy')->middleware('permission:events.manage')->name('destroy');
        Route::get('{event}/peserta', 'participants')->middleware('permission:events.attendance')->name('participants');
        Route::patch('{event}/peserta/{registration}', 'updateRegistration')->middleware('permission:events.attendance')->name('participants.update');
        Route::get('{event}/absensi', 'attendance')->middleware('permission:events.attendance')->name('attendance');
        Route::post('{event}/absensi/qr', 'scanQr')->middleware('permission:events.attendance')->name('attendance.scan');
        Route::post('{event}/absensi/manual', 'manualAttendance')->middleware('permission:events.attendance')->name('attendance.manual');
        Route::get('{event}/qr', 'qrPoster')->middleware('permission:events.attendance')->name('qr');
        Route::get('{event}/rekap', 'rekap')->middleware('permission:events.attendance')->name('rekap');
    });

    // ---------------- J. Rapat ----------------
    Route::controller(MeetingController::class)->prefix('rapat')->name('meetings.')->group(function () {
        Route::get('/', 'index')->middleware('permission:meetings.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:meetings.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:meetings.manage')->name('store');
        Route::get('{meeting}', 'show')->middleware('permission:meetings.view')->name('show');
        Route::get('{meeting}/edit', 'edit')->middleware('permission:meetings.manage')->name('edit');
        Route::put('{meeting}', 'update')->middleware('permission:meetings.manage')->name('update');
        Route::delete('{meeting}', 'destroy')->middleware('permission:meetings.manage')->name('destroy');
        Route::post('{meeting}/hadir', 'attend')->middleware('permission:meetings.manage')->name('attend');
        Route::post('{meeting}/notulen', 'storeMinutes')->middleware('permission:meetings.manage')->name('minutes.store');
        Route::post('{meeting}/lampiran', 'storeAttachment')->middleware('permission:meetings.manage')->name('attachments.store');
    });

    // ---------------- K. Inventaris ----------------
    Route::controller(InventoryController::class)->prefix('inventaris')->name('inventory.')->group(function () {
        Route::get('/', 'items')->middleware('permission:inventory.view')->name('items');
        Route::get('/barang/create', 'createItem')->middleware('permission:inventory.manage')->name('items.create');
        Route::post('/barang', 'storeItem')->middleware('permission:inventory.manage')->name('items.store');
        Route::get('/barang/{item}', 'showItem')->middleware('permission:inventory.view')->name('items.show');
        Route::get('/barang/{item}/edit', 'editItem')->middleware('permission:inventory.manage')->name('items.edit');
        Route::put('/barang/{item}', 'updateItem')->middleware('permission:inventory.manage')->name('items.update');
        Route::delete('/barang/{item}', 'destroyItem')->middleware('permission:inventory.manage')->name('items.destroy');
        Route::get('/peminjaman', 'loans')->middleware('permission:inventory.view')->name('loans');
        Route::post('/peminjaman', 'storeLoan')->middleware('permission:inventory.manage')->name('loans.store');
        Route::patch('/peminjaman/{loan}/kembali', 'returnLoan')->middleware('permission:inventory.manage')->name('loans.return');
    });

    // ---------------- L. Aspirasi ----------------
    Route::controller(AspirationController::class)->prefix('aspirasi')->name('aspirations.')->group(function () {
        Route::get('/', 'index')->middleware('permission:aspirations.view')->name('index');
        Route::get('{aspiration}', 'show')->middleware('permission:aspirations.view')->name('show');
        Route::patch('{aspiration}/status', 'updateStatus')->middleware('permission:aspirations.respond')->name('status');
        Route::post('{aspiration}/tanggapan', 'respond')->middleware('permission:aspirations.respond')->name('respond');
        Route::delete('{aspiration}', 'destroy')->middleware('permission:aspirations.respond')->name('destroy');
    });

    // ---------------- M. Pengumuman internal ----------------
    Route::controller(AnnouncementController::class)->prefix('pengumuman')->name('announcements.')->group(function () {
        Route::get('/', 'index')->middleware('permission:announcements.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:announcements.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:announcements.manage')->name('store');
        Route::get('{announcement}', 'show')->middleware('permission:announcements.view')->name('show');
        Route::get('{announcement}/edit', 'edit')->middleware('permission:announcements.manage')->name('edit');
        Route::put('{announcement}', 'update')->middleware('permission:announcements.manage')->name('update');
        Route::delete('{announcement}', 'destroy')->middleware('permission:announcements.manage')->name('destroy');
    });

    // ---------------- Konten publik ----------------
    Route::controller(ArticleController::class)->prefix('konten/berita')->name('articles.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:content.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:content.manage')->name('store');
        Route::get('{article}/edit', 'edit')->middleware('permission:content.manage')->name('edit');
        Route::put('{article}', 'update')->middleware('permission:content.manage')->name('update');
        Route::delete('{article}', 'destroy')->middleware('permission:content.manage')->name('destroy');
        Route::post('/kategori', 'storeCategory')->middleware('permission:content.manage')->name('categories.store');
    });

    Route::controller(GalleryController::class)->prefix('konten/galeri')->name('gallery.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:content.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:content.manage')->name('store');
        Route::get('{album}/edit', 'edit')->middleware('permission:content.manage')->name('edit');
        Route::put('{album}', 'update')->middleware('permission:content.manage')->name('update');
        Route::delete('{album}', 'destroy')->middleware('permission:content.manage')->name('destroy');
        Route::post('{album}/photos', 'storePhotos')->middleware('permission:content.manage')->name('photos.store');
        Route::delete('/photos/{photo}', 'destroyPhoto')->middleware('permission:content.manage')->name('photos.destroy');
    });

    Route::controller(AchievementController::class)->prefix('konten/prestasi')->name('achievements.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:content.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:content.manage')->name('store');
        Route::get('{achievement}/edit', 'edit')->middleware('permission:content.manage')->name('edit');
        Route::put('{achievement}', 'update')->middleware('permission:content.manage')->name('update');
        Route::delete('{achievement}', 'destroy')->middleware('permission:content.manage')->name('destroy');

        Route::controller(AchievementCategoryController::class)->prefix('kategori')->name('categories.')->group(function () {
            Route::post('/', 'store')->middleware('permission:content.manage')->name('store');
            Route::put('{achievementCategory}', 'update')->middleware('permission:content.manage')->name('update');
            Route::delete('{achievementCategory}', 'destroy')->middleware('permission:content.manage')->name('destroy');
        });
    });

    Route::controller(PartnershipController::class)->prefix('konten/kerja-sama')->name('partnerships.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:content.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:content.manage')->name('store');
        Route::get('{partnership}/edit', 'edit')->middleware('permission:content.manage')->name('edit');
        Route::put('{partnership}', 'update')->middleware('permission:content.manage')->name('update');
        Route::delete('{partnership}', 'destroy')->middleware('permission:content.manage')->name('destroy');
    });

    Route::controller(OrganizationContentController::class)->prefix('konten/organisasi')->name('organization.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.manage')->name('index');
        Route::post('statements', 'storeStatement')->middleware('permission:content.manage')->name('statements.store');
        Route::delete('statements/{statement}', 'destroyStatement')->middleware('permission:content.manage')->name('statements.destroy');
        Route::post('milestones', 'storeMilestone')->middleware('permission:content.manage')->name('milestones.store');
        Route::delete('milestones/{milestone}', 'destroyMilestone')->middleware('permission:content.manage')->name('milestones.destroy');
    });

    Route::controller(ContactMessageController::class)->prefix('pesan-masuk')->name('contacts.')->group(function () {
        Route::get('/', 'index')->middleware('permission:content.contact')->name('index');
        Route::get('{message}', 'show')->middleware('permission:content.contact')->name('show');
        Route::patch('{message}/balas', 'reply')->middleware('permission:content.contact')->name('reply');
        Route::delete('{message}', 'destroy')->middleware('permission:content.contact')->name('destroy');
    });

    // ---------------- N. Laporan ----------------
    Route::controller(ReportController::class)->prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', 'index')->middleware('permission:reports.view')->name('index');
        Route::get('/anggota', 'members')->middleware('permission:reports.view')->name('members');
        Route::get('/pengurus', 'management')->middleware('permission:reports.view')->name('management');
        Route::get('/program-kerja', 'programs')->middleware('permission:reports.view')->name('programs');
        Route::get('/kegiatan', 'events')->middleware('permission:reports.view')->name('events');
        Route::get('/absensi', 'attendance')->middleware('permission:reports.view')->name('attendance');
        Route::get('/keuangan', 'finance')->middleware('permission:finance.view')->name('finance');
        Route::get('/surat', 'letters')->middleware('permission:reports.view')->name('letters');
        Route::get('/inventaris', 'inventory')->middleware('permission:reports.view')->name('inventory');
        Route::get('/{type}/pdf', 'pdf')->middleware('permission:reports.export')->name('pdf');
        Route::get('/{type}/excel', 'excel')->middleware('permission:reports.export')->name('excel');
    });

    // ---------------- Sistem (Super Admin) ----------------
    Route::controller(SettingController::class)->prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/', 'index')->middleware('permission:settings.manage')->name('index');
        Route::put('/', 'update')->middleware('permission:settings.manage')->name('update');
        Route::post('logo', 'uploadLogo')->middleware('permission:settings.manage')->name('logo');
    });

    Route::controller(UserController::class)->prefix('pengguna')->name('users.')->group(function () {
        Route::get('/', 'index')->middleware('permission:users.manage')->name('index');
        Route::get('/create', 'create')->middleware('permission:users.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:users.manage')->name('store');
        Route::get('{user}/edit', 'edit')->middleware('permission:users.manage')->name('edit');
        Route::put('{user}', 'update')->middleware('permission:users.manage')->name('update');
        Route::patch('{user}/aktif', 'toggleActive')->middleware('permission:users.manage')->name('toggle');
        Route::delete('{user}', 'destroy')->middleware('permission:users.manage')->name('destroy');
    });

    Route::controller(RolePermissionController::class)->prefix('role')->name('roles.')->group(function () {
        Route::get('/', 'index')->middleware('permission:users.manage')->name('index');
        Route::get('/create', 'create')->middleware('permission:users.manage')->name('create');
        Route::post('/', 'store')->middleware('permission:users.manage')->name('store');
        Route::get('{role}/edit', 'edit')->middleware('permission:users.manage')->name('edit');
        Route::put('{role}', 'update')->middleware('permission:users.manage')->name('update');
        Route::put('{role}/permissions', 'syncPermissions')->middleware('permission:users.manage')->name('permissions');
        Route::delete('{role}', 'destroy')->middleware('permission:users.manage')->name('destroy');
    });

    Route::get('log-aktivitas', [App\Http\Controllers\Admin\ActivityLogController::class, 'index'])
        ->middleware('permission:logs.view')
        ->name('logs.index');
});
