<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ProfileController;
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
    Route::post('/calendario/turnos', [CalendarController::class, 'upsert'])->name('calendar.shifts.upsert');
    Route::delete('/calendario/turnos/{shift}', [CalendarController::class, 'destroy'])->name('calendar.shifts.destroy');

    // Alias /dashboard -> /calendario
    Route::get('/dashboard', fn () => redirect()->route('calendar.index'))->name('dashboard');

    // Perfil, 2FA (correo y app autenticadora) y derechos RGPD
    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/perfil/2fa-email', [ProfileController::class, 'toggleEmailTwoFactor'])->name('profile.two-factor-email.toggle');
    Route::post('/perfil/2fa-app/iniciar', [ProfileController::class, 'twoFactorStart'])
        ->middleware('password.confirm')
        ->name('profile.two-factor-start');
    Route::get('/perfil/2fa-app/configurar', [ProfileController::class, 'twoFactorSetup'])
        ->middleware('password.confirm')
        ->name('profile.two-factor-setup');
    Route::post('/perfil/rgpd/aceptar', [ProfileController::class, 'acceptRgpd'])->name('profile.rgpd.accept');
    Route::get('/perfil/exportar-datos', [ProfileController::class, 'exportPersonalData'])->name('profile.export-data');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Administración (solo rol admin)
    Route::middleware('role:admin')->group(function (): void {
        Route::resource('usuarios', UserManagementController::class)
            ->parameters(['usuarios' => 'user'])
            ->names('users')
            ->except('show');
        Route::post('/usuarios/{user}/anonimizar', [UserManagementController::class, 'anonymize'])
            ->name('users.anonymize');

        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'create'])->name('backups.create');
        Route::get('/backups/exportar-total', [BackupController::class, 'exportFullJson'])->name('backups.export-full');
        Route::get('/backups/exportar-usuario/{user}', [BackupController::class, 'exportUserJson'])->name('backups.export-user');
        Route::post('/backups/restaurar', [BackupController::class, 'restoreJson'])->name('backups.restore');
        Route::get('/backups/{backup}/descargar', [BackupController::class, 'download'])->name('backups.download');

        Route::get('/auditoria', [AuditController::class, 'index'])->name('audit.index');
    });
});

require __DIR__.'/auth.php';
