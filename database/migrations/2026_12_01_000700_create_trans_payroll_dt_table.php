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
        Schema::create('trans_payroll_dt', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_hd_id')->constrained('trans_payroll_hd')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('ms_employee')->restrictOnDelete();
            $table->foreignId('attendance_id')->unique()->constrained('trans_attendance')->restrictOnDelete();
            $table->string('employee_code', 50);
            $table->string('employee_name', 128);
            $table->string('position_name', 128);
            $table->unsignedTinyInteger('working_days');
            $table->unsignedTinyInteger('present_days');
            $table->unsignedTinyInteger('permission_days');
            $table->unsignedTinyInteger('sick_days');
            $table->unsignedTinyInteger('absent_days');
            $table->decimal('basic_salary', 20, 6);
            $table->decimal('position_allowance', 20, 6);
            $table->decimal('bonus', 20, 6)->default(0);
            $table->decimal('absence_deduction_per_day', 20, 6);
            $table->decimal('absence_deduction', 20, 6);
            $table->decimal('other_deduction', 20, 6)->default(0);
            $table->text('other_deduction_notes')->nullable();
            $table->decimal('gross_salary', 20, 6);
            $table->decimal('total_deduction', 20, 6);
            $table->decimal('net_salary', 20, 6);
            $table->text('notes')->nullable();
            $this->addAuditColumns($table, withStatus: false);

            $table->unique(['payroll_hd_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_payroll_dt');
    }
};
