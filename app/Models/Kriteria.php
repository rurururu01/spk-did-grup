<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    use HasFactory;

    protected $table = 'kriterias';

    protected $fillable = [
        'kode',
        'nama_kriteria',
        'atribut',
        'bobot_ahp',
        'is_active',
    ];

    protected $casts = [
        'bobot_ahp' => 'float',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke perbandingan berpasangan sebagai Kriteria 1 (baris)
     */
    public function comparisonsAsFirst(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'kriteria_1_id');
    }

    /**
     * Relasi ke perbandingan berpasangan sebagai Kriteria 2 (kolom)
     */
    public function comparisonsAsSecond(): HasMany
    {
        return $this->hasMany(AhpComparison::class, 'kriteria_2_id');
    }
}
