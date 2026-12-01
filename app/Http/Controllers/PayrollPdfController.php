<?php

namespace App\Http\Controllers;

use App\Models\TransPayrollDt;
use App\Services\Payroll\PayrollPdfDataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PayrollPdfController extends Controller
{
    public function __construct(
        protected PayrollPdfDataService $pdfDataService,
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
}
