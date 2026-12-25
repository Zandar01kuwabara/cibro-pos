<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'MENU';

    protected $primaryKey = 'id_menu';

    public $timestamps = false;

    protected $fillable = ['id_kategori', 'nama_menu', 'harga', 'status_ketersediaan'];

    protected function casts(): array
    {
        return ['harga' => 'decimal:2'];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'id_kategori', 'id_kategori');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }

    public function detailPesananOnsite(): HasMany
    {
        return $this->hasMany(DetailPesananOnsite::class, 'id_menu', 'id_menu');
    }
}
