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
        Schema::create('trans_payroll_hd', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->date('period')->unique();
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('total_gross', 20, 6)->default(0);
            $table->decimal('total_deduction', 20, 6)->default(0);
            $table->decimal('total_net', 20, 6)->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->date('payment_date')->nullable();
            $table->text('notes')->nullable();
            $this->addAuditColumns($table, withStatus: true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trans_payroll_hd');
    }
};
