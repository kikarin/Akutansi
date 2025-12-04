<?php

namespace App\Models;

use App\Blameable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LaporanColumn extends Model
{
    use HasFactory, Blameable, LogsActivity;
    
    protected $guarded = [];
    
    protected $fillable = [
        'laporan_template_id',
        'nama_column',
        'label_column',
        'tipe_column',
        'format_number',
        'urutan',
        'is_required',
        'is_visible',
        'deskripsi',
    ];
    
    protected $casts = [
        'is_required' => 'boolean',
        'is_visible' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $eventName) => 'Laporan Column');
    }
    
    // Relations
    public function laporan_template()
    {
        return $this->belongsTo(LaporanTemplate::class);
    }
    
    public function atributs()
    {
        return $this->hasMany(LaporanColumnAtribut::class);
    }
    
    // Helper untuk mendapatkan atribut
    public function getAtribut($key)
    {
        return $this->atributs()->where('key', $key)->first()?->value;
    }
    
    // Helper untuk check apakah currency
    public function isCurrency(): bool
    {
        return in_array($this->tipe_column, ['number', 'decimal']) && $this->format_number === 'currency';
    }
    
    // Helper untuk format nilai
    public function formatValue($value)
    {
        if ($this->isCurrency() && $value !== null) {
            return 'Rp ' . number_format($value, 0, ',', '.');
        }
        return $value;
    }
}

