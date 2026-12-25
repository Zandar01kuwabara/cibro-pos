<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'MUTASI_STOK';

    protected $primaryKey = 'id_mutasi';

    public $timestamps = false;

    protected $fillable = ['id_bahan', 'id_pengguna', 'tanggal_mutasi', 'jenis_mutasi', 'jumlah', 'catatan'];

    protected function casts(): array
    {
        return [
            'tanggal_mutasi' => 'datetime',
            'jumlah' => 'decimal:3',
        ];
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan', 'id_bahan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
