<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_code_sequence', function (Blueprint $table): void {
            $table->id();
            $table->string('prefix', 20);
            $table->unsignedSmallInteger('year')->default(0);
            $table->unsignedTinyInteger('month')->default(0);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['prefix', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_code_sequence');
    }
};
