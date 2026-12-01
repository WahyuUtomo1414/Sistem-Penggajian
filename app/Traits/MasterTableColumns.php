<?php

namespace App\Traits;

use Illuminate\Database\Schema\Blueprint;

trait MasterTableColumns
{
    protected function addMasterColumns(Blueprint $table): void
    {
        $table->boolean('active')->default(true);
        $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
        $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
        $table->foreignId('deleted_by')->nullable()->constrained('users')->restrictOnDelete();
        $table->timestamps();
        $table->softDeletes();
    }
}
