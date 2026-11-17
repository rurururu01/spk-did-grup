<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksis';

    protected $fillable = [
        'periode_bulan',
        'no_invoice',
        'penyewa_id',
        'kendaraan_id',
        'tanggal_start',
        'tanggal_finish',
        'durasi_hari',
        'total_harga',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_start' => 'date:Y-m-d',
        'tanggal_finish' => 'date:Y-m-d',
        'durasi_hari' => 'integer',
        'total_harga' => 'integer',
    ];

    /**
     * Relasi ke Penyewa
     */
    public function penyewa(): BelongsTo
    {
        return $this->belongsTo(Penyewa::class, 'penyewa_id');
    }

    /**
     * Relasi ke Kendaraan
     */
    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class, 'kendaraan_id');
    }
}
