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
        Schema::create('laporan_datas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_template_id')->constrained('laporan_templates')->onDelete('cascade');
            $table->foreignId('laporan_kategori_id')->constrained('laporan_kategoris')->onDelete('cascade');
            $table->date('tanggal_transaksi'); // Tanggal wajib ada
            $table->json('data_json'); // Menyimpan data kolom-kolom dalam format JSON
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('laporan_template_id');
            $table->index('laporan_kategori_id');
            $table->index('tanggal_transaksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_datas');
    }
};

