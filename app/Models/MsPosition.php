<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class MsPosition extends BaseMasterModel
{
    protected $table = 'ms_position';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'basic_salary' => 'decimal:6',
            'position_allowance' => 'decimal:6',
            'absence_deduction_per_day' => 'decimal:6',
        ]);
    }

    /**
     * @return HasMany<MsEmployee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(MsEmployee::class, 'position_id');
    }
}
