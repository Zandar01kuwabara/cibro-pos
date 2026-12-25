<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PesananOnsite extends Model
{
    protected $table = 'PESANAN_ONSITE';

    protected $primaryKey = 'id_pesanan_onsite';

    public $timestamps = false;

    protected $fillable = ['referensi', 'nama_pelanggan', 'status_pesanan', 'total_pesanan', 'waktu_pesanan'];

    protected function casts(): array
    {
        return ['total_pesanan' => 'decimal:2', 'waktu_pesanan' => 'datetime'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesananOnsite::class, 'id_pesanan_onsite', 'id_pesanan_onsite');
    }
}
