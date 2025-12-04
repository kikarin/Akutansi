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
        Schema::create('laporan_column_atributs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_column_id')->constrained('laporan_columns')->onDelete('cascade');
            $table->string('key'); // max_length, min_value, max_value, file_types, placeholder, dll
            $table->text('value')->nullable();
            $table->timestamps();
            
            $table->index('laporan_column_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_column_atributs');
    }
};

