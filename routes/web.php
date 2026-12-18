<?php

use App\Http\Controllers\CardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PreferenceController;
use App\Livewire\Admin\DeviceRequests;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\PendingDevice;
use App\Livewire\Calendar;
use App\Livewire\EventForm;
use App\Livewire\EventShow;
use App\Livewire\PaymentForm;
use App\Livewire\VoucherShow;
use App\Livewire\Admin\Expenses;
use App\Livewire\Admin\Finance;
use App\Livewire\Admin\Reports;
use App\Livewire\InvoiceForm;
use App\Livewire\InvoiceShow;
use App\Livewire\Settings;
use Illuminate\Support\Facades\Route;

Route::get('/prefs/locale/{locale}', [PreferenceController::class, 'locale'])->name('prefs.locale');
Route::get('/prefs/theme/{theme}', [PreferenceController::class, 'theme'])->name('prefs.theme');

Route::middleware('guest.only')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::get('/device-pending', PendingDevice::class)->name('device.pending');

Route::middleware('signed.in')->group(function () {
    Route::get('/', Calendar::class)->name('calendar');
    Route::get('/events/create', EventForm::class)->name('events.create');
    Route::get('/events/{event}', EventShow::class)->name('events.show');
    Route::get('/events/{event}/edit', EventForm::class)->name('events.edit');
    // Payments = receipt vouchers (staff and admins record them; only admins cancel)
    Route::get('/events/{event}/payments/create', PaymentForm::class)->name('payments.create');
    Route::get('/payments/{payment}', VoucherShow::class)->name('payments.show');
    // Invoices: admins issue/cancel, everyone signed in can view
    Route::get('/invoices/{invoice}', InvoiceShow::class)->name('invoices.show');
    Route::post('/events/{event}/card', [CardController::class, 'store'])->name('events.card');
    // No file extension on purpose: the phone's web view serves any URL ending in .css/.js/.json…
    // from the app bundle instead of asking PHP, so "/card/fonts.css" never reached Laravel there.
    Route::get('/card/font-faces', [CardController::class, 'fonts'])->name('card.fonts');
    // PDF / Excel exports (vouchers, invoices, reports)
    Route::post('/exports/pdf', [ExportController::class, 'pdf'])->name('exports.pdf');
    Route::get('/exports/download/{file}', [ExportController::class, 'download'])->middleware('signed')->name('exports.download');
    // Lets the web view report front-end errors into laravel.log (php artisan native:tail)
    Route::post('/client-log', function (\Illuminate\Http\Request $request) {
        \Illuminate\Support\Facades\Log::warning('[client] '.$request->input('stage').': '.mb_substr((string) $request->input('message'), 0, 500), [
            'ua' => mb_substr((string) $request->input('ua'), 0, 200),
        ]);

        return response()->noContent();
    })->name('client-log');
    Route::get('/settings', Settings::class)->name('settings');

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', Users::class)->name('admin.users');
        Route::get('/devices', DeviceRequests::class)->name('admin.devices');
        Route::get('/finance', Finance::class)->name('admin.finance');
        Route::get('/reports', Reports::class)->name('admin.reports');
        Route::get('/expenses', Expenses::class)->name('admin.expenses');
        Route::get('/events/{event}/invoices/create', InvoiceForm::class)->name('invoices.create');
        Route::post('/reports/xlsx', [ExportController::class, 'reportXlsx'])->name('exports.report-xlsx');
    });
});
