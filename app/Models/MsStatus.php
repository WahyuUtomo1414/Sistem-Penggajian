<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MsStatus extends BaseMasterModel
{
    protected $table = 'ms_status';

    /**
     * @return HasMany<TransPayrollHd, $this>
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(TransPayrollHd::class, 'status_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePayroll(Builder $query): Builder
    {
        return $query->where('type', PayrollStatus::TYPE);
    }

    public static function findPayrollStatus(PayrollStatus $status): self
    {
        return static::query()
            ->where('type', PayrollStatus::TYPE)
            ->where('code', $status->value)
            ->firstOrFail();
    }
}
