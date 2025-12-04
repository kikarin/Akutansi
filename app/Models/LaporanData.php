<?php

namespace App\Models;

use App\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanData extends Model
{
    use HasFactory, Blameable, SoftDeletes, LogsActivity;
    
    protected $table = 'laporan_datas';
    
    protected $guarded = [];
    
    protected $fillable = [
        'laporan_template_id',
        'laporan_kategori_id',
        'tanggal_transaksi',
        'data_json',
        'keterangan',
    ];
    
    protected $casts = [
        'tanggal_transaksi' => 'date',
        'data_json' => 'array', // Auto cast JSON
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $eventName) => 'Laporan Data');
    }
    
    // Relations
    public function laporan_template()
    {
        return $this->belongsTo(LaporanTemplate::class);
    }
    
    public function laporan_kategori()
    {
        return $this->belongsTo(LaporanKategori::class);
    }
    
    public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    // Helper untuk mendapatkan nilai kolom tertentu
    public function getColumnValue($columnName)
    {
        return $this->data_json[$columnName] ?? null;
    }
    
    // Scopes
    public function scopeFilter($query, $data)
    {
        if (@$data['laporan_template_id']) {
            $query->where('laporan_template_id', $data['laporan_template_id']);
        }
        
        if (@$data['laporan_kategori_id']) {
            $query->where('laporan_kategori_id', $data['laporan_kategori_id']);
        }
        
        if (@$data['tanggal_mulai'] && @$data['tanggal_selesai']) {
            $query->whereBetween('tanggal_transaksi', [$data['tanggal_mulai'], $data['tanggal_selesai']]);
        }
    }
}

