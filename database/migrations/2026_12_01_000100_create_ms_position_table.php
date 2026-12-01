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
        Schema::create('ms_position', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 128);
            $table->decimal('basic_salary', 20, 6);
            $table->decimal('position_allowance', 20, 6)->default(0);
            $table->decimal('absence_deduction_per_day', 20, 6)->default(0);
            $table->text('description')->nullable();
            $this->addMasterColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_position');
    }
};
