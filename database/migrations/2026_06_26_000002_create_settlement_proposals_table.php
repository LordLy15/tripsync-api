<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->onDelete('cascade');
            $table->foreignId('from_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('to_user_id')->constrained('users')->onDelete('cascade');
            $table->decimal('proposed_amount', 15, 2);
            $table->decimal('actual_amount', 15, 2)->nullable();
            $table->enum('status', ['proposed', 'confirmed', 'rejected'])->default('proposed');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->index(['trip_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_proposals');
    }
};
