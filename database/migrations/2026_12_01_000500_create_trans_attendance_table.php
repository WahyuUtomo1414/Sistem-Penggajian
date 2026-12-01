<?php

use App\Traits\TransactionTableColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use TransactionTableColumns;

    public function up(): void
    {
        Schema::create('trans_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('ms_employee')->restrictOnDelete();
            $table->date('period');
            $table->unsignedTinyInteger('working_days');
            $table->unsignedTinyInteger('present_days')->default(0);
            $table->unsignedTinyInteger('permission_days')->default(0);
            $table->unsignedTinyInteger('sick_days')->default(0);
            $table->unsignedTinyInteger('absent_days')->default(0);
            $table->text('notes')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->unique(['employee_id', 'period']);
            $table->index('period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_attendance');
    }
};
