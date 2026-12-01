<?php

use App\Traits\MasterTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MasterTableColumns;

    public function up(): void
    {
        Schema::create('ms_status', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 50);
            $table->string('code', 50);
            $table->string('name', 128);
            $this->addMasterColumns($table);

            $table->unique(['type', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_status');
    }
};
