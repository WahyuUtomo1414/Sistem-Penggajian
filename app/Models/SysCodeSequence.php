<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SysCodeSequence extends Model
{
    protected $table = 'sys_code_sequence';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'prefix',
        'year',
        'month',
        'last_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'last_number' => 'integer',
        ];
    }
}
