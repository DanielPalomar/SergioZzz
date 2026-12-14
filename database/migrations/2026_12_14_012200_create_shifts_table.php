<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('shift_type', 32);
            $table->decimal('hours', 4, 1)->default(0);
            $table->boolean('is_swap')->default(false);
            $table->string('swap_partner_name', 120)->nullable();
            $table->date('swap_original_date')->nullable();
            $table->date('swap_return_date')->nullable();
            $table->string('swap_direction', 24)->nullable(); // owed_to_me | i_owe | settled
            $table->boolean('swap_settled')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['user_id', 'date', 'shift_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
