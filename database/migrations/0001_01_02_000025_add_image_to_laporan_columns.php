<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modify enum untuk menambahkan 'image'
        DB::statement("ALTER TABLE laporan_columns MODIFY COLUMN tipe_column ENUM('text', 'number', 'decimal', 'date', 'file', 'image', 'textarea') DEFAULT 'text'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan ke enum sebelumnya
        DB::statement("ALTER TABLE laporan_columns MODIFY COLUMN tipe_column ENUM('text', 'number', 'decimal', 'date', 'file', 'textarea') DEFAULT 'text'");
    }
};

