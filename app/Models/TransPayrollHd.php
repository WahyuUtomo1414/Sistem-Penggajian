<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransPayrollHd extends BaseTransactionModel
{
    protected $table = 'trans_payroll_hd';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'employee_count' => 'integer',
            'total_gross' => 'decimal:6',
            'total_deduction' => 'decimal:6',
            'total_net' => 'decimal:6',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'payment_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<MsStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    /**
     * @return HasMany<TransPayrollDt, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransPayrollDt::class, 'payroll_hd_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function statusEnum(): ?PayrollStatus
    {
        $code = $this->status?->code;

        return $code !== null ? PayrollStatus::tryFrom($code) : null;
    }

    public function isDraft(): bool
    {
        return $this->statusEnum() === PayrollStatus::Draft;
    }

    public function isApproved(): bool
    {
        return $this->statusEnum() === PayrollStatus::Approved;
    }

    public function isPaid(): bool
    {
        return $this->statusEnum() === PayrollStatus::Paid;
    }
}
