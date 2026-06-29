<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->onDelete('cascade');
            $table->string('name', 255);
            $table->time('planned_start');
            $table->time('planned_end');
            $table->time('actual_start')->nullable();
            $table->time('actual_end')->nullable();
            $table->enum('status', ['pending', 'done', 'not_done'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['schedule_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
