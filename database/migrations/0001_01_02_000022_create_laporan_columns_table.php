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
        Schema::create('laporan_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_template_id')->constrained('laporan_templates')->onDelete('cascade');
            $table->string('nama_column'); // keterangan, volume, harga_satuan, total, foto
            $table->string('label_column'); // Keterangan, Volume, Harga Satuan, Total, Foto
            $table->enum('tipe_column', ['text', 'number', 'decimal', 'date', 'file', 'textarea'])->default('text');
            $table->enum('format_number', ['number', 'currency'])->default('number'); // untuk bedakan number biasa atau IDR/RP
            $table->integer('urutan')->default(0);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            
            $table->index(['laporan_template_id', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_columns');
    }
};

