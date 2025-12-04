<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanColumnAtribut extends Model
{
    use HasFactory;
    
    protected $guarded = [];
    
    protected $fillable = [
        'laporan_column_id',
        'key',
        'value',
    ];
    
    // Relations
    public function laporan_column()
    {
        return $this->belongsTo(LaporanColumn::class);
    }
}

