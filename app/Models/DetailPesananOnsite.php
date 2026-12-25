<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesananOnsite extends Model
{
    protected $table = 'DETAIL_PESANAN_ONSITE';

    protected $primaryKey = 'id_detail_pesanan_onsite';

    public $timestamps = false;

    protected $fillable = ['id_pesanan_onsite', 'id_menu', 'jumlah', 'harga_satuan', 'catatan_pesanan'];

    protected function casts(): array
    {
        return ['harga_satuan' => 'decimal:2'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
