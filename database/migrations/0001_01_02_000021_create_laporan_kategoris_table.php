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
        Schema::create('laporan_kategoris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_template_id')->constrained('laporan_templates')->onDelete('cascade');
            $table->string('nama_kategori'); // Material, Borongan, Bop Pimpro, Makan, dll
            $table->integer('urutan')->default(0);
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
        Schema::dropIfExists('laporan_kategoris');
    }
};

