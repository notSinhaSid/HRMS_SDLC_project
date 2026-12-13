<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees', 'id')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types', 'id')->restrictOnDelete();
            $table->unsignedSmallInteger('financial_year');
            $table->unique(['employee_id', 'leave_type_id', 'financial_year']);
            $table->unsignedSmallInteger('allocated');
            $table->unsignedSmallInteger('used')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
