<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SmtpSettingsController;
use App\Http\Controllers\SystemResetController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('calendar.index')
        : redirect()->route('login');
})->name('home');

Route::view('/privacidad', 'legal.privacy')->name('privacy');

Route::middleware('auth')->group(function (): void {
    // Calendario personal (cada usuario ve únicamente sus propios turnos)
    Route::get('/calendario', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendario/turnos', [CalendarController::class, 'upsert'])
        ->middleware('throttle:60,1')
        ->name('calendar.shifts.upsert');
    Route::post('/calendario/turnos/{shift}/saldar', [CalendarController::class, 'settleSwap'])
        ->middleware('throttle:60,1')
        ->name('calendar.shifts.settle');
    Route::delete('/calendario/turnos/{shift}', [CalendarController::class, 'destroy'])
        ->middleware('throttle:60,1')
        ->name('calendar.shifts.destroy');

    // Informes personales (mensual, anual y turnos cambiados + PDF/Excel)
    Route::get('/informes', [ReportController::class, 'index'])->name('reports.index');
    Route::middleware('throttle:20,1')->group(function (): void {
        Route::get('/informes/mensual/pdf', [ReportController::class, 'monthlyPdf'])->name('reports.monthly.pdf');
        Route::get('/informes/mensual/excel', [ReportController::class, 'monthlyExcel'])->name('reports.monthly.excel');
        Route::get('/informes/anual/pdf', [ReportController::class, 'annualPdf'])->name('reports.annual.pdf');
        Route::get('/informes/anual/excel', [ReportController::class, 'annualExcel'])->name('reports.annual.excel');
        Route::get('/informes/cambios/pdf', [ReportController::class, 'swapsPdf'])->name('reports.swaps.pdf');
        Route::get('/informes/cambios/excel', [ReportController::class, 'swapsExcel'])->name('reports.swaps.excel');
    });

    // Alias /dashboard -> /calendario
    Route::get('/dashboard', fn () => redirect()->route('calendar.index'))->name('dashboard');

    // Perfil, 2FA (correo y app autenticadora) y derechos RGPD
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/perfil/2fa-email', [ProfileController::class, 'toggleEmailTwoFactor'])
        ->middleware(['password.confirm', 'throttle:6,1'])
        ->name('profile.two-factor-email.toggle');
    Route::post('/perfil/2fa-app/iniciar', [ProfileController::class, 'twoFactorStart'])
        ->middleware(['password.confirm', 'throttle:6,1'])
        ->name('profile.two-factor-start');
    Route::get('/perfil/2fa-app/configurar', [ProfileController::class, 'twoFactorSetup'])
        ->middleware('password.confirm')
        ->name('profile.two-factor-setup');
    Route::post('/perfil/rgpd/aceptar', [ProfileController::class, 'acceptRgpd'])->name('profile.rgpd.accept');
    Route::get('/perfil/exportar-datos', [ProfileController::class, 'exportPersonalData'])
        ->middleware('throttle:10,1')
        ->name('profile.export-data');
    Route::post('/perfil/calendario/resetear', [ProfileController::class, 'resetOwnCalendar'])
        ->middleware('throttle:5,1')
        ->name('profile.calendar.reset');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])
        ->middleware('throttle:5,1')
        ->name('profile.destroy');

    // Administración (solo rol admin)
    Route::middleware('role:admin')->group(function (): void {
        Route::resource('usuarios', UserManagementController::class)
            ->parameters(['usuarios' => 'user'])
            ->names('users')
            ->except('show');
        Route::post('/usuarios/{user}/anonimizar', [UserManagementController::class, 'anonymize'])
            ->middleware('throttle:10,1')
            ->name('users.anonymize');

        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'create'])
            ->middleware('throttle:5,1')
            ->name('backups.create');
        Route::get('/backups/exportar-total', [BackupController::class, 'exportFullJson'])
            ->middleware('throttle:10,1')
            ->name('backups.export-full');
        Route::get('/backups/exportar-usuario/{user}', [BackupController::class, 'exportUserJson'])
            ->middleware('throttle:15,1')
            ->name('backups.export-user');
        Route::post('/backups/restaurar', [BackupController::class, 'restoreJson'])
            ->middleware('throttle:5,1')
            ->name('backups.restore');
        Route::get('/backups/{backup}/descargar', [BackupController::class, 'download'])
            ->middleware('throttle:10,1')
            ->name('backups.download');

        Route::get('/auditoria', [AuditController::class, 'index'])->name('audit.index');

        Route::get('/sistema', fn () => redirect()->route('system.general.index'))->name('system.index');
        Route::get('/sistema/configuracion', [SystemSettingsController::class, 'index'])->name('system.general.index');
        Route::post('/sistema/configuracion/general', [SystemSettingsController::class, 'updateGeneral'])
            ->middleware('throttle:10,1')
            ->name('system.general.update');
        Route::post('/sistema/configuracion/probar-bd', [SystemSettingsController::class, 'testDatabase'])
            ->middleware('throttle:15,1')
            ->name('system.database.test');
        Route::post('/sistema/configuracion/base-datos', [SystemSettingsController::class, 'updateDatabase'])
            ->middleware('throttle:5,1')
            ->name('system.database.update');

        Route::get('/sistema/correo', [SmtpSettingsController::class, 'index'])->name('system.smtp.index');
        Route::post('/sistema/correo', [SmtpSettingsController::class, 'update'])
            ->middleware('throttle:10,1')
            ->name('system.smtp.update');
        Route::post('/sistema/correo/prueba', [SmtpSettingsController::class, 'sendTest'])
            ->middleware('throttle:5,1')
            ->name('system.smtp.test');

        Route::get('/sistema/reseteo', [SystemResetController::class, 'index'])->name('system.reset.index');
        Route::post('/sistema/reseteo', [SystemResetController::class, 'reset'])
            ->middleware('throttle:5,1')
            ->name('system.reset.execute');
    });
});

require __DIR__.'/auth.php';
