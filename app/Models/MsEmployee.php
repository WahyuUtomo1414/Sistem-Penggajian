<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MsEmployee extends BaseMasterModel
{
    protected $table = 'ms_employee';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'joined_at' => 'date',
            'resigned_at' => 'date',
        ]);
    }

    /**
     * @return BelongsTo<MsPosition, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(MsPosition::class, 'position_id');
    }

    /**
     * @return HasOne<User, $this>
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id');
    }

    /**
     * @return HasMany<TransAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(TransAttendance::class, 'employee_id');
    }

    /**
     * @return HasMany<TransPayrollDt, $this>
     */
    public function payrollDetails(): HasMany
    {
        return $this->hasMany(TransPayrollDt::class, 'employee_id');
    }
}
