<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penyewa extends Model
{
    use HasFactory;

    protected $table = 'penyewas';

    protected $fillable = [
        'kode_alternatif',
        'nama_penyewa',
        'kategori_penyewa',
    ];

    /**
     * Relasi ke Transaksi (1 Penyewa memiliki banyak Transaksi)
     */
    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'penyewa_id');
    }
}
