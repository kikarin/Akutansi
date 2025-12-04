<?php

namespace App\Models;

use App\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanUangMasuk extends Model
{
    use HasFactory, Blameable, SoftDeletes, LogsActivity;
    
    protected $table = 'laporan_uang_masuks';
    
    protected $fillable = [
        'laporan_template_id',
        'tanggal_transaksi',
        'keterangan',
        'jumlah',
        'foto',
    ];
    
    protected $casts = [
        'tanggal_transaksi' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $eventName) => 'Laporan Uang Masuk');
    }
    
    // Relations
    public function laporan_template()
    {
        return $this->belongsTo(LaporanTemplate::class);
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

