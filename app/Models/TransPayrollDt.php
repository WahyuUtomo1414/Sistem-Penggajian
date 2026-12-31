<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransPayrollDt extends BaseTransactionModel
{
    protected $table = 'trans_payroll_dt';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'working_days' => 'integer',
            'present_days' => 'integer',
            'permission_days' => 'integer',
            'sick_days' => 'integer',
            'absent_days' => 'integer',
            'basic_salary' => 'decimal:6',
            'position_allowance' => 'decimal:6',
            'bonus' => 'decimal:6',
            'absence_deduction_per_day' => 'decimal:6',
            'absence_deduction' => 'decimal:6',
            'other_deduction' => 'decimal:6',
            'gross_salary' => 'decimal:6',
            'total_deduction' => 'decimal:6',
            'net_salary' => 'decimal:6',
        ];
    }

    /**
     * Newest payroll period first, regardless of when the batch was created.
     *
     * @param  Builder<TransPayrollDt>  $query
     * @return Builder<TransPayrollDt>
     */
    public function scopeLatestPeriod(Builder $query): Builder
    {
        return $query->orderByDesc(
            TransPayrollHd::query()
                ->withTrashed()
                ->select('period')
                ->whereColumn('trans_payroll_hd.id', 'trans_payroll_dt.payroll_hd_id')
        );
    }

    /**
     * @return BelongsTo<TransPayrollHd, $this>
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(TransPayrollHd::class, 'payroll_hd_id');
    }

    /**
     * @return BelongsTo<MsEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'employee_id');
    }

    /**
     * @return BelongsTo<TransAttendance, $this>
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(TransAttendance::class, 'attendance_id');
    }

    public function getSlipNumberAttribute(): string
    {
        $headerCode = $this->header?->code ?? 'PAY';

        return "{$headerCode}-{$this->employee_code}";
    }
}
