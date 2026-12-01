<?php

namespace App\Traits;

use Illuminate\Database\Schema\Blueprint;

trait TransactionTableColumns
{
    protected function addAuditColumns(Blueprint $table, bool $withStatus = true): void
    {
        if ($withStatus) {
            $table->foreignId('status_id')->constrained('ms_status')->restrictOnDelete();
        }

        $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
        $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
        $table->foreignId('deleted_by')->nullable()->constrained('users')->restrictOnDelete();
        $table->timestamps();
        $table->softDeletes();
    }
}
