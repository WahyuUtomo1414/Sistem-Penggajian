<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransAttendance extends BaseTransactionModel
{
    protected $table = 'trans_attendance';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'working_days' => 'integer',
            'present_days' => 'integer',
            'permission_days' => 'integer',
            'sick_days' => 'integer',
            'absent_days' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<MsEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'employee_id');
    }

    /**
     * @return HasOne<TransPayrollDt, $this>
     */
    public function payrollDetail(): HasOne
    {
        return $this->hasOne(TransPayrollDt::class, 'attendance_id');
    }
}
