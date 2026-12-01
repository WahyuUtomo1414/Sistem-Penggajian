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
        Schema::create('ms_employee', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 128);
            $table->foreignId('position_id')->constrained('ms_position')->restrictOnDelete();
            $table->date('joined_at');
            $table->date('resigned_at')->nullable();
            $table->string('email', 128)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_name', 128)->nullable();
            $this->addMasterColumns($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_employee');
    }
};
