<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'TRANSAKSI';

    protected $primaryKey = 'id_transaksi';

    public $timestamps = false;

    protected $fillable = [
        'id_kasir', 'id_admin_koreksi', 'nomor_transaksi', 'waktu_transaksi',
        'total_pembayaran', 'uang_diterima', 'kembalian', 'metode_pembayaran',
        'status_transaksi', 'alasan_koreksi', 'waktu_koreksi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_transaksi' => 'datetime',
            'waktu_koreksi' => 'datetime',
            'total_pembayaran' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
            'kembalian' => 'decimal:2',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_kasir', 'id_pengguna');
    }

    public function adminKoreksi(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin_koreksi', 'id_pengguna');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }
}
