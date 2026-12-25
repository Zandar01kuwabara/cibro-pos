<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    protected $table = 'DETAIL_TRANSAKSI';

    protected $primaryKey = 'id_detail_transaksi';

    public $timestamps = false;

    protected $fillable = ['id_transaksi', 'id_menu', 'jumlah', 'harga_satuan', 'catatan_pesanan'];

    protected function casts(): array
    {
        return ['harga_satuan' => 'decimal:2'];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
