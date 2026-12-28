<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $fillable = [
        'nama',
        'kategori',
        'satuan',
        'stok_fisik',
        'stok_ditahan',
        'stok_minimum',
        'harga_beli',
    ];

    protected function casts(): array
    {
        return [
            'stok_fisik' => 'float',
            'stok_ditahan' => 'float',
            'stok_minimum' => 'float',
            'harga_beli' => 'integer',
        ];
    }

    public function getStokTersediaAttribute(): float
    {
        return max(0.0, round((float) $this->stok_fisik - (float) $this->stok_ditahan, 2));
    }

    public function getStatusStokAttribute(): string
    {
        $tersedia = $this->stok_tersedia;

        if ($tersedia <= 0) {
            return 'habis';
        }

        if ($tersedia <= $this->stok_minimum) {
            return 'menipis';
        }

        return 'aman';
    }

    public function menuBahans(): HasMany
    {
        return $this->hasMany(MenuBahan::class, 'bahan_id');
    }

    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'menu_bahans')
            ->withPivot('takaran')
            ->withTimestamps();
    }

    public function riwayatStoks(): HasMany
    {
        return $this->hasMany(RiwayatStok::class, 'bahan_id');
    }
}
