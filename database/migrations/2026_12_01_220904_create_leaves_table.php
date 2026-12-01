<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('leave_type', ['sick', 'casual']);
            $table->enum('duration', ['single', 'multiple']);

            $table->date('from_date');
            $table->date('to_date');

            $table->text('reason');

            $table->enum('status', [
                'pending',
                'cancelled',
                'approved',
                'rejected',
            ])->default('pending');

            $table->text('reject_reason')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['from_date', 'to_date']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leaves');
    }
};
