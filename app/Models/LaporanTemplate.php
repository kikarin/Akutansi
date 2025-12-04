<?php

namespace App\Models;

use App\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanTemplate extends Model
{
    use HasFactory, Blameable, SoftDeletes, LogsActivity;
    
    protected $guarded = [];
    
    protected $fillable = [
        'title',
        'tanggal_mulai',
        'tanggal_selesai',
        'deskripsi',
        'is_active',
    ];
    
    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $eventName) => 'Laporan Template');
    }
    
    // Relations
    public function kategoris()
    {
        return $this->hasMany(LaporanKategori::class)->orderBy('urutan');
    }
    
    public function columns()
    {
        return $this->hasMany(LaporanColumn::class)->orderBy('urutan');
    }
    
    public function laporan_datas()
    {
        return $this->hasMany(LaporanData::class);
    }
    
    public function uang_masuks()
    {
        return $this->hasMany(LaporanUangMasuk::class)->orderBy('tanggal_transaksi');
    }
    
    public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    public function updated_by_user()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

