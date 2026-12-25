<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'PENGGUNA';

    protected $primaryKey = 'id_pengguna';

    public $timestamps = false;

    protected $fillable = ['nama_pengguna', 'username', 'password_hash', 'role', 'status_akun'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'status_akun' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function transaksiKasir(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_kasir', 'id_pengguna');
    }

    public function transaksiKoreksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_admin_koreksi', 'id_pengguna');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_pengguna', 'id_pengguna');
    }
}
