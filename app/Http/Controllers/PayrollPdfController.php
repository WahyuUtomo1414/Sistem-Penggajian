<?php

namespace App\Http\Controllers;

use App\Models\TransPayrollDt;
use App\Services\Payroll\PayrollPdfDataService;
use App\Services\Payroll\PayrollReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PayrollPdfController extends Controller
{
    public function __construct(
        protected PayrollPdfDataService $pdfDataService,
        protected PayrollReportService $reportService,
    ) {}

    public function downloadPayslip(TransPayrollDt $detail): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->active) {
            abort(403);
        }

        $detail->loadMissing(['header.status']);

        Gate::authorize('download', $detail);

        $data = $this->pdfDataService->buildPayslipData($detail);

        return Pdf::loadView('pdf.payslip', $data)
            ->setPaper('a4', 'portrait')
            ->download($data['filename']);
    }

    public function downloadReport(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->active || ! $user->can('Access:PayrollReport')) {
            abort(403);
        }

        $period = $request->query('period');
        $status = $request->query('status');

        if ($period !== null && (! is_string($period) || ! Carbon::canBeCreatedFromFormat($period, 'Y-m-d'))) {
            abort(404);
        }

        $data = $this->reportService->buildReport(
            is_string($period) ? $period : null,
            is_string($status) ? $status : null,
        );

        $safePeriod = preg_replace('/[^0-9\-]/', '', $data['period']) ?: 'periode';
        $filename = "laporan-penggajian-{$safePeriod}.pdf";

        return Pdf::loadView('pdf.payroll-report', $data)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }
}
