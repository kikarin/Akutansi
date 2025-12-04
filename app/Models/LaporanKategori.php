<?php

namespace App\Models;

use App\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanKategori extends Model
{
    use HasFactory, Blameable, LogsActivity;
    
    protected $guarded = [];
    
    protected $fillable = [
        'laporan_template_id',
        'nama_kategori',
        'urutan',
        'deskripsi',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $eventName) => 'Laporan Kategori');
    }
    
    // Relations
    public function laporan_template()
    {
        return $this->belongsTo(LaporanTemplate::class);
    }
    
    public function laporan_datas()
    {
        return $this->hasMany(LaporanData::class);
    }
}

