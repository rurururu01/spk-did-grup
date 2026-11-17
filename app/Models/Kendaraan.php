<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kendaraan extends Model
{
    use HasFactory;

    protected $table = 'kendaraans';

    protected $fillable = [
        'unit_clean',
        'kelas_armada',
        'skor_unit',
        'status',
    ];

    protected $casts = [
        'skor_unit' => 'integer',
    ];

    /**
     * Relasi ke Transaksi (1 Kendaraan memiliki banyak Transaksi)
     */
    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'kendaraan_id');
    }
}
