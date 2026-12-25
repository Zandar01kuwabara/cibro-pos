<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model
{
    protected $table = 'BAHAN_BAKU';

    protected $primaryKey = 'id_bahan';

    public $timestamps = false;

    protected $fillable = ['nama_bahan', 'satuan', 'stok_saat_ini', 'batas_minimum'];

    protected function casts(): array
    {
        return [
            'stok_saat_ini' => 'decimal:3',
            'batas_minimum' => 'decimal:3',
        ];
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_bahan', 'id_bahan');
    }
}
