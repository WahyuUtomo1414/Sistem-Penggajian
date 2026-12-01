<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BaseDomainModel extends Model
{
    use AuditedBySoftDelete;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $guarded = ['id', 'created_by', 'updated_by', 'deleted_by'];
}
