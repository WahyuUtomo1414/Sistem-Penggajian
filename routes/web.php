<?php

use App\Http\Controllers\PayrollPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/dashboard/payslips/{detail}/pdf', [PayrollPdfController::class, 'downloadPayslip'])
        ->name('payroll.payslip.pdf');
    Route::get('/dashboard/payroll-report/pdf', [PayrollPdfController::class, 'downloadReport'])
        ->name('payroll.report.pdf');
});
