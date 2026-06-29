<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->onDelete('cascade');
            $table->string('currency_code', 3);
            $table->decimal('custom_rate', 15, 6);
            $table->timestamps();

            $table->unique(['trip_id', 'currency_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_currencies');
    }
};
