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
        Schema::create('laporan_uang_masuks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_template_id')->constrained('laporan_templates')->onDelete('cascade');
            $table->date('tanggal_transaksi');
            $table->string('keterangan')->nullable();
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->text('foto')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index(['laporan_template_id', 'tanggal_transaksi']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_uang_masuks');
    }
};
